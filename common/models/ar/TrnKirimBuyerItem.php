<?php

namespace common\models\ar;

use Yii;

/**
 * This is the model class for table "trn_kirim_buyer_item".
 *
 * @property int $id
 * @property int $kirim_buyer_id
 * @property int $stock_id
 * @property int $qty
 * @property string|null $note
 * @property string|null $no_bal
 *
 * @property TrnGudangJadi $stock
 * @property TrnKirimBuyer $kirimBuyer
 */
class TrnKirimBuyerItem extends \yii\db\ActiveRecord
{
    use \common\models\ar\ShipmentStockGuard;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'trn_kirim_buyer_item';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['kirim_buyer_id', 'stock_id', 'qty'], 'required'],
            [['kirim_buyer_id', 'stock_id', 'qty'], 'default', 'value' => null],
            [['kirim_buyer_id', 'stock_id', 'qty'], 'integer'],
            [['note'], 'string'],
            [['no_bal'], 'string', 'max' => 45],
            [['stock_id'], 'exist', 'skipOnError' => true, 'targetClass' => TrnGudangJadi::className(), 'targetAttribute' => ['stock_id' => 'id']],
            [['kirim_buyer_id'], 'exist', 'skipOnError' => true, 'targetClass' => TrnKirimBuyer::className(), 'targetAttribute' => ['kirim_buyer_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'kirim_buyer_id' => 'Kirim Buyer ID',
            'stock_id' => 'Stock ID',
            'qty' => 'Qty',
            'note' => 'Note',
            'no_bal' => 'No. Bal',
        ];
    }

    /**
     * Gets query for [[Stock]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getStock()
    {
        return $this->hasOne(TrnGudangJadi::className(), ['id' => 'stock_id']);
    }

    /**
     * Gets query for [[KirimBuyer]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getKirimBuyer()
    {
        return $this->hasOne(TrnKirimBuyer::className(), ['id' => 'kirim_buyer_id']);
    }

    public function getStockGrade()
    {
        return $this->stock ? $this->stock->grade : null;
    }

    public function getCardNumber()
    {
        $stock = $this->stock;
        if (!$stock || !in_array($stock->trans_from, ['INS', null], true)) {
            return '';
        }
        $inspection = $stock->inspecting->inspecting ?? null;
        return trim((string)($inspection->kartuProcessDyeing->nomor_kartu
            ?? $inspection->kartuProcessPrinting->nomor_kartu ?? ''));
    }

    public function getBatchNo()
    {
        return $this->stock ? $this->stock->getBatchNo() : '-';
    }

    public function getLotNo()
    {
        return $this->stock ? $this->stock->getLotNo() : '-';
    }
}
