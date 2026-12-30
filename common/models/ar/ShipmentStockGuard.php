<?php

namespace common\models\ar;

use yii\web\ConflictHttpException;

/**
 * Both shipment forms and the raw-data editor write the same table.
 * Run even for save(false). The outer transaction retains the row locks.
 */
trait ShipmentStockGuard
{
    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_INSERT | self::OP_UPDATE];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if (!$insert && !$this->isAttributeChanged('stock_id', false)
            && !$this->isAttributeChanged('kirim_buyer_id', false)) {
            return true;
        }

        $db = static::getDb();
        // Serialise new items against posting, including an initially empty draft.
        $status = $db->createCommand('
            SELECT h.status FROM trn_kirim_buyer_header h
            JOIN trn_kirim_buyer b ON b.header_id=h.id
            WHERE b.id=:buyer FOR UPDATE OF h
        ', [':buyer'=>$this->kirim_buyer_id])->queryScalar();
        if ((int)$status !== TrnKirimBuyerHeader::STATUS_DRAFT) {
            throw new ConflictHttpException('Stok hanya bisa ditambahkan ke surat jalan draft.');
        }

        // A separate statement gives a fresh snapshot after a concurrent writer commits.
        $stock = $db->createCommand('SELECT id FROM trn_gudang_jadi WHERE id=:id FOR UPDATE',
            [':id'=>$this->stock_id])->queryScalar();
        if (!$stock) {
            throw new ConflictHttpException('ID stok tidak ditemukan.');
        }
        $used = $db->createCommand("
            SELECT h.id, h.no, h.status FROM trn_kirim_buyer_item i
            JOIN trn_kirim_buyer b ON b.id=i.kirim_buyer_id
            JOIN trn_kirim_buyer_header h ON h.id=b.header_id
            WHERE i.stock_id=:stock AND i.id<>:skip AND h.status IN (1,2)
            ORDER BY h.status DESC,h.id LIMIT 1
        ", [':stock'=>$stock, ':skip'=>$insert ? 0 : $this->getOldPrimaryKey()])->queryOne();
        if ($used) {
            $doc = $used['no'] ?: '#'.$used['id'];
            $status = TrnKirimBuyerHeader::statusOptions()[$used['status']];
            throw new ConflictHttpException("ID stok #{$stock} sudah digunakan di surat jalan {$doc} ({$status}).");
        }
        return true;
    }
}
