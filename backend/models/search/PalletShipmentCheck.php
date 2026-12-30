<?php

namespace backend\models\search;

use Yii;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnGudangJadiOpnamePcs;

class PalletShipmentCheck
{
    public static function inspect($location)
    {
        // Keep all documents for review, but count each physical stock ID only once.
        $sql = <<<'SQL'
WITH active AS (
    SELECT id, wo_id, qty, unit, date, source_ref, article, color
    FROM trn_gudang_jadi WHERE locs_code=:location AND status=:stock
), docs AS (
    SELECT i.stock_id, h.id AS sj_id, h.no, h.date AS sent, h.nama_buyer,
           sum(i.qty) AS shipped
    FROM active a JOIN trn_kirim_buyer_item i ON i.stock_id=a.id
    JOIN trn_kirim_buyer b ON b.id=i.kirim_buyer_id
    JOIN trn_kirim_buyer_header h ON h.id=b.header_id
    WHERE h.status=:posted
    GROUP BY i.stock_id,h.id,h.no,h.date,h.nama_buyer
)
SELECT a.*,w.no AS wo,coalesce(nullif(a.article, ''), m.article, m.design) AS motif,d.sj_id,d.no,d.sent,d.nama_buyer,d.shipped,
       (SELECT count(*) FROM trn_kirim_buyer_item x WHERE x.stock_id=a.id) AS links,
       (SELECT count(*) FROM trn_gudang_jadi_opname_pcs o
        WHERE o.id_trn_gudang_jadi=a.id AND o.status<>:out
          AND (o.locs_code IS DISTINCT FROM :location OR o.qty IS DISTINCT FROM a.qty
               OR o.unit::text IS DISTINCT FROM a.unit::text)) AS mismatch,
       (SELECT count(*) FROM active) AS active_count,
       (SELECT count(*) FROM trn_gudang_jadi r WHERE r.retur_from_id=a.id) AS returns,
       (SELECT string_agg(concat(o.opname_code,' · ',o.locs_code,
           CASE WHEN o.status=:out THEN ' (OUT)' ELSE ' (aktif)' END),', ' ORDER BY o.id)
        FROM trn_gudang_jadi_opname_pcs o WHERE o.id_trn_gudang_jadi=a.id) AS opname
FROM docs d JOIN active a ON a.id=d.stock_id
LEFT JOIN trn_wo w ON w.id=a.wo_id
LEFT JOIN trn_mo m ON m.id=w.mo_id
ORDER BY d.sent DESC,d.sj_id,a.id
SQL;
        $rows = Yii::$app->db->createCommand($sql, [
            ':location'=>$location, ':stock'=>TrnGudangJadi::STATUS_STOCK,
            ':posted'=>TrnKirimBuyerHeader::STATUS_POSTED, ':out'=>TrnGudangJadiOpnamePcs::STATUS_OUT,
        ])->queryAll();
        $byId = [];
        foreach ($rows as $row) {
            $byId[$row['id']][] = $row;
        }
        $eligible = [];
        $qty = [];
        foreach ($byId as $docs) {
            $roll = $docs[0];
            if (count($docs) === 1 && $roll['links'] == 1 && !$roll['mismatch'] && !$roll['returns'] && $roll['shipped'] > 0
                && (float)$roll['qty'] === (float)$roll['shipped'] && $roll['sent'] >= $roll['date']) {
                $eligible[$roll['id']] = $roll;
                $unit = $roll['unit'];
                $qty[$unit] = ($qty[$unit] ?? 0) + $roll['qty'];
            }
        }
        return ['rows'=>$rows, 'count'=>count($byId), 'total'=>$rows[0]['active_count'] ?? null,
            'exclude'=>count($eligible), 'eligible'=>$eligible, 'qty'=>$qty];
    }

    public static function snapshot($check)
    {
        return hash('sha256', serialize([$check['total'], $check['eligible']]));
    }

    public static function synchronize($location, $snapshot, $userId)
    {
        return Yii::$app->db->transaction(function ($db) use ($location, $snapshot, $userId) {
            $check = self::inspect($location);
            if (!$check['eligible'] || self::snapshot($check) !== $snapshot) {
                throw new \DomainException('Data palet berubah. Periksa ulang daftar sebelum sinkronisasi.');
            }
            $ids = implode(',', array_map('intval', array_keys($check['eligible'])));
            // Match posting lock order and re-read the preview after waiting for concurrent writes.
            $db->createCommand("SELECT h.id FROM trn_kirim_buyer_header h
                JOIN trn_kirim_buyer b ON b.header_id=h.id
                JOIN trn_kirim_buyer_item i ON i.kirim_buyer_id=b.id
                WHERE i.stock_id IN ($ids) ORDER BY h.id,i.id FOR UPDATE OF h,b,i")->queryAll();
            $db->createCommand("SELECT id FROM trn_gudang_jadi WHERE id IN ($ids) ORDER BY id FOR UPDATE")->queryAll();
            $db->createCommand("SELECT id FROM trn_gudang_jadi_opname_pcs
                WHERE id_trn_gudang_jadi IN ($ids) ORDER BY id FOR UPDATE")->queryAll();
            $fresh = self::inspect($location);
            if (self::snapshot($fresh) !== $snapshot) {
                throw new \DomainException('Data berubah saat diproses. Muat ulang palet.');
            }
            $now = time();
            foreach ($fresh['eligible'] as $id=>$roll) {
                $audit = 'Sinkronisasi Print Stock '.date('Y-m-d H:i:s', $now)
                    .' · User #'.$userId.' · SJ #'.$roll['sj_id'].' · STOCK ke OUT';
                $changed = $db->createCommand("UPDATE trn_gudang_jadi
                    SET status=:out, updated_at=:ts, updated_by=:uid,
                        note=concat_ws(' | ',nullif(note,''),CAST(:audit AS text))
                    WHERE id=:id AND locs_code=:loc AND status=:stock", [
                    ':out'=>TrnGudangJadi::STATUS_OUT, ':ts'=>$now, ':uid'=>$userId, ':audit'=>$audit,
                    ':id'=>$id, ':loc'=>$location, ':stock'=>TrnGudangJadi::STATUS_STOCK,
                ])->execute();
                if ($changed !== 1) {
                    throw new \DomainException('Status stok berubah. Sinkronisasi dibatalkan.');
                }
            }
            $db->createCommand("UPDATE trn_gudang_jadi_opname_pcs
                SET status=:out, updated_at=:ts, updated_by=:uid
                WHERE id_trn_gudang_jadi IN ($ids) AND status<>:out AND locs_code=:loc", [
                ':out'=>TrnGudangJadiOpnamePcs::STATUS_OUT, ':ts'=>$now, ':uid'=>$userId, ':loc'=>$location,
            ])->execute();
            $remaining = (int)$db->createCommand('SELECT count(*) FROM trn_gudang_jadi
                WHERE locs_code=:loc AND status=:stock', [':loc'=>$location, ':stock'=>TrnGudangJadi::STATUS_STOCK])->queryScalar();
            if ($remaining !== $fresh['total'] - $fresh['exclude']) {
                throw new \DomainException('Jumlah stok berubah. Sinkronisasi dibatalkan.');
            }
            return $remaining;
        });
    }
}