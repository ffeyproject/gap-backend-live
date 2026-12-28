<?php

namespace common\models\ar;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "trn_gudang_jadi".
 *
 * @property int $id
 * @property int|null $jenis_gudang 1=Lokal, 2=Export, 3=Grade B, 4=Verpacking
 * @property int $wo_id
 * @property int $source Asal kain, 1=Packing/Inspecting 2=Makloon Proses 3=Makloon Finish 4=Retur Buyer
 * @property string|null $article
 * @property string|null $source_ref Nomor referensi source, misalnya nomor inspecting, no surat terima dari makloon, dll.
 * @property int $unit Mengacu pada MstGreigeGroup::unitOptions()
 * @property int $qty Unit menyesuaikan pada kuantiti penerimaan, tidak lagi harus sama dengan greige group
 * @property int|null $no_urut
 * @property string|null $no
 * @property string $date
 * @property int $status 1=stock, 2=out, 3=Siap Kirim, 4=Pembuatan Surat Jalan / Pengantar, 5=Mutasi Ex Finish, 6=Pindah Gudang
 * @property string|null $note
 * @property int $created_at
 * @property int $created_by
 * @property int|null $updated_at
 * @property int|null $updated_by
 * @property string|null $color
 * @property string|null $no_memo_repair
 * @property string|null $no_memo_ganti_greige
 * @property int $grade mengacu kepada TrnStockGreige::gradeOptions()
 * @property bool $hasil_pemotongan
 * @property bool $dipotong
 * @property string|null $locs_code
 * @property int|null $retur_from_id ID stok asal yang dikirim ke buyer (khusus stok hasil retur buyer)
 *
 * @property TrnWo $wo
 * @property TrnGudangJadi|null $returFrom
 * @property string $gradeName
 */
class TrnGudangJadi extends \yii\db\ActiveRecord
{
    public $displayArticle;

    const JENIS_GUDANG_LOKAL = 1; const JENIS_GUDANG_EXPORT = 2; const JENIS_GUDANG_GRADE_B = 3; const JENIS_GUDANG_VERPACKING = 4;
    /**
     * @return array
     */
    public static function jenisGudangOptions(){
        return [self::JENIS_GUDANG_LOKAL => 'Lokal', self::JENIS_GUDANG_EXPORT => 'Export', self::JENIS_GUDANG_GRADE_B => 'Grade B', self::JENIS_GUDANG_VERPACKING => 'Verpacking'];
    }

    const SOURCE_PACKING = 1; const SOURCE_MAKLOON_PROSES = 2; const SOURCE_MAKLOON_FINISH = 3; const SOURCE_RETUR = 4; const SOURCE_BELI_JADI = 5;
    /**
     * @return array
     */
    public static function sourceOptions(){
        return [self::SOURCE_PACKING => 'Packing/Inspecting', self::SOURCE_MAKLOON_PROSES => 'Makloon Proses', self::SOURCE_MAKLOON_FINISH => 'Makloon Finish', self::SOURCE_RETUR => 'Retur', self::SOURCE_BELI_JADI => 'Beli Jadi'];
    }

    const STATUS_STOCK = 1; const STATUS_OUT = 2; const STATUS_SIAP_KIRIM = 3; const STATUS_SURAT_JALAN = 4; const STATUS_MUTASI_EF = 5; const STATUS_PINDAH_GUDANG = 6; const STATUS_MUTASI_PROCESSING = 7;
    const SIAP_KIRIM_TYPE_1 = 1;
    const SIAP_KIRIM_TYPE_2 = 2;

    /**
     * @return array
     */
    public static function siapKirimTypeOptions()
    {
        return [
            self::SIAP_KIRIM_TYPE_1 => 'Pengiriman 1',
            self::SIAP_KIRIM_TYPE_2 => 'Pengiriman 2',
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSiapKirimByUser()
    {
        return $this->hasOne(\common\models\User::className(), ['id' => 'siap_kirim_by']);
    }

    /**
     * @return string
     */
    public function getSiapKirimByName()
    {
        return $this->siapKirimByUser ? $this->siapKirimByUser->full_name : '-';
    }
    /**
     * @return array
     */
    public static function statusOptions(){
        return [self::STATUS_STOCK => 'Stock', self::STATUS_OUT => 'Out', self::STATUS_SIAP_KIRIM => 'Siap Kirim', self::STATUS_SURAT_JALAN => 'Proses Surat Jalan', self::STATUS_MUTASI_EF => 'Mutasi Ex Finish', self::STATUS_PINDAH_GUDANG=>'Pindah Gudang', self::STATUS_MUTASI_PROCESSING => 'Mutasi Ke Processing'];
    }

    /**
     * @return string
     */
    public function getStatusName()
    {
        $options = self::statusOptions();
        return isset($options[$this->status]) ? $options[$this->status] : 'Unknown';
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
     {
         return 'trn_gudang_jadi';
     }

     public function behaviors()
     {
         return [
             TimestampBehavior::class,
             BlameableBehavior::class
         ];
     }

     /**
      * {@inheritdoc}
      */
     public function beforeSave($insert)
     {
         if (!parent::beforeSave($insert)) {
             return false;
         }

         if (!empty($this->id_from) && empty($this->qr_code)) {
             if ($this->trans_from === 'MKL') {
                 $item = InspectingMklBjItems::findOne($this->id_from);
                 if ($item) {
                     $this->qr_code = $item->qr_code ?: ('MKL-' . $item->inspecting_id . '-' . $item->id);
                     if (empty($this->qr_code_desc) && !empty($item->qr_code_desc)) {
                         $this->qr_code_desc = $item->qr_code_desc;
                     }
                 }
             } else {
                 $item = InspectingItem::findOne($this->id_from);
                 if ($item) {
                     $this->qr_code = $item->qr_code ?: ('INS-' . $item->inspecting_id . '-' . $item->id);
                     if (empty($this->qr_code_desc) && !empty($item->qr_code_desc)) {
                         $this->qr_code_desc = $item->qr_code_desc;
                     }
                 }
             }
         }

         if ($this->status !== null) {
            $this->status = (int)$this->status;
        }

        return true;
     }

     /**
      * {@inheritdoc}
      */
     public function afterSave($insert, $changedAttributes)
     {
         parent::afterSave($insert, $changedAttributes);

        if (array_key_exists('status', $changedAttributes) && (int)$changedAttributes['status'] !== (int)$this->status) {
            if ((int)$this->status === self::STATUS_OUT) {
                TrnGudangJadiOpnamePcs::updateAll(
                    [
                        'status' => TrnGudangJadiOpnamePcs::STATUS_OUT,
                        'updated_at' => time(),
                    ],
                    ['id_trn_gudang_jadi' => $this->id]
                );
            } elseif ((int)$this->status === self::STATUS_STOCK) {
                TrnGudangJadiOpnamePcs::updateAll(
                    [
                        'status' => TrnGudangJadiOpnamePcs::STATUS_STOCK,
                        'updated_at' => time(),
                    ],
                    [
                        'and',
                        ['id_trn_gudang_jadi' => $this->id],
                        ['status' => TrnGudangJadiOpnamePcs::STATUS_OUT]
                    ]
                );
            }
        }

        if (array_key_exists('qty', $changedAttributes)) {
            $userId = (Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) ? Yii::$app->user->id : null;
            $updateData = [
                'qty' => $this->qty,
                'updated_at' => time(),
            ];
            if ($userId !== null) {
                $updateData['updated_by'] = $userId;
            }
            TrnGudangJadiOpnamePcs::updateAll(
                $updateData,
                ['id_trn_gudang_jadi' => $this->id]
            );
        }
    }

     /**
      * {@inheritdoc}
      */
     public function rules()
     {
         return [
             [['wo_id', 'source', 'qty', 'date', 'created_at', 'created_by'], 'required'],

             [['wo_id', 'unit', 'qty', 'no_urut', 'created_at', 'created_by', 'updated_at', 'updated_by', 'no_memo_ganti_greige', 'no_memo_repair', 'id_from', 'trans_from', 'qr_code', 'qr_code_desc', 'retur_from_id', 'siap_kirim_type', 'siap_kirim_by'], 'default', 'value' => null],
             [['wo_id', 'no_urut', 'status', 'created_at', 'created_by', 'updated_at', 'updated_by', 'id_from', 'retur_from_id', 'siap_kirim_type', 'siap_kirim_by'], 'integer'],

             ['qty', 'number'],

             ['unit', 'in', 'range' => [MstGreigeGroup::UNIT_YARD, MstGreigeGroup::UNIT_METER, MstGreigeGroup::UNIT_PCS, MstGreigeGroup::UNIT_KILOGRAM]],

             ['status', 'default', 'value'=>self::STATUS_STOCK],
             ['status', 'in', 'range' => [self::STATUS_STOCK, self::STATUS_OUT, self::STATUS_SIAP_KIRIM, self::STATUS_SURAT_JALAN, self::STATUS_MUTASI_EF, self::STATUS_PINDAH_GUDANG, self::STATUS_MUTASI_PROCESSING]],

            ['source', 'default', 'value'=>self::SOURCE_PACKING],
            ['source', 'in', 'range' => [self::SOURCE_PACKING, self::SOURCE_MAKLOON_PROSES, self::SOURCE_MAKLOON_FINISH, self::SOURCE_RETUR, self::SOURCE_BELI_JADI]],

            [['date'], 'date', 'format'=>'php:Y-m-d'],

            ['jenis_gudang', 'default', 'value'=>self::JENIS_GUDANG_LOKAL],
            ['jenis_gudang', 'in', 'range' => [self::JENIS_GUDANG_LOKAL, self::JENIS_GUDANG_EXPORT, self::JENIS_GUDANG_GRADE_B]],

            [['note'], 'string'],
            [['source_ref', 'article', 'no', 'color', 'no_memo_repair', 'no_memo_ganti_greige', 'locs_code', 'trans_from', 'qr_code', 'qr_code_desc'], 'string', 'max' => 255],
            [['wo_id'], 'exist', 'skipOnError' => true, 'targetClass' => TrnWo::className(), 'targetAttribute' => ['wo_id' => 'id']],

            [['hasil_pemotongan', 'dipotong'], 'boolean'],
            [['hasil_pemotongan', 'dipotong'], 'default', 'value'=>false],

            ['grade', 'default', 'value'=>TrnStockGreige::GRADE_NG],
            ['grade', 'in', 'range' => [TrnStockGreige::GRADE_A, TrnStockGreige::GRADE_B, TrnStockGreige::GRADE_C, TrnStockGreige::GRADE_D, TrnStockGreige::GRADE_E, TrnStockGreige::GRADE_NG, TrnStockGreige::GRADE_A_PLUS, TrnStockGreige::GRADE_A_ASTERISK, TrnStockGreige::GRADE_PUTIH]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'jenis_gudang' => 'Jenis Gudang',
            'wo_id' => 'Wo ID',
            'source' => 'Source',
            'source_ref' => 'Source Ref',
            'article' => 'Nama Article',
            'unit' => 'Unit',
            'qty' => 'Qty',
            'no_urut' => 'No Urut',
            'no' => 'No',
            'date' => 'Date',
            'status' => 'Status',
            'note' => 'Note',
            'created_at' => 'Created At',
            'created_by' => 'Created By',
            'updated_at' => 'Updated At',
            'updated_by' => 'Updated By',
            'no_memo_repair' => 'Nomor Memo Repair',
            'no_memo_ganti_greige' => 'Nomor Memo Ganti Greige',
            'hasil_pemotongan' => 'Hasil Pemotongan',
            'dipotong' => 'Dipotong',
            'gradeName' => 'Grade',
            'locs_code' => 'Location',
            'id_from' => 'ID Inspecting Item (id_from)',
            'trans_from' => 'Tipe Inspecting (trans_from)',
            'qr_code' => 'QR Code',
            'qr_code_desc' => 'QR Code Desc',
            'retur_from_id' => 'Stok Asal Retur',
        ];
    }

    /**
     * Gets query for [[Wo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getWo()
    {
        return $this->hasOne(TrnWo::className(), ['id' => 'wo_id']);
    }

    /**
     * Roll asal yang dikirim ke buyer (hanya untuk stok hasil retur buyer)
     * @return \yii\db\ActiveQuery
     */
    public function getReturFrom()
    {
        return $this->hasOne(self::className(), ['id' => 'retur_from_id']);
    }

    public function getInspecting()
    {
        return $this->hasOne(InspectingItem::className(), ['id' => 'id_from']);
        // return $this->hasOne(InspectingItem::className(), ['id' => 'id_from'])->andWhere(['trans_from' => 'INS']);
    }

    public function getInspectingMklbj()
    {
        // return $this->hasOne(InspectingMklBjItems::className(), ['id' => 'id_from'])->andWhere(['trans_from' => 'MKL']);
        return $this->hasOne(InspectingMklBjItems::className(), ['id' => 'id_from']);
    }

    /**
     * Relasi ke TrnGudangJadiOpnamePcs
     * @return \yii\db\ActiveQuery
     */
    public function getOpnamePcs()
    {
        return $this->hasOne(TrnGudangJadiOpnamePcs::className(), ['id_trn_gudang_jadi' => 'id']);
    }

    /**
     * @return string
     */
    public function getGradeName()
    {
        return TrnStockGreige::gradeOptions()[$this->grade];
    }

    public static function getLocationAreas() {
        $locations = self::find()->select(['locs_code'])->distinct()->all();
        $options = [];
        foreach ($locations as $location) {
            $options[$location->locs_code] = $location->locs_code;
        }
        
        return $options;
    }

    /**
     * @return string
     */
    /* Returns no_lot of related inspecting or inspecting_mkl_bj, or '-' if no related record found */
    public function getNoLot()
    {
        if ($this->source_ref !== null) {
            $noLot = (new \yii\db\Query())->from(\common\models\ar\TrnInspecting::tableName())
                ->select('no_lot')
                ->where(['no' => $this->source_ref])
                ->one();
            if ($noLot) {
                return $noLot['no_lot'];
            } else {
                $noLot = (new \yii\db\Query())->from(\common\models\ar\InspectingMklBj::tableName())
                    ->select('no_lot')
                    ->where(['no' => $this->source_ref])
                    ->one();
                if ($noLot) {
                    return $noLot['no_lot'];
                }
            }
        }
        return '-';
    }

    /**
     * Returns lot_no of related inspecting_item or inspecting_mkl_bj_items, or '-' if not set.
     * @return string
     */
    public function getItemLotNo()
    {
        if ($this->trans_from === 'MKL' || $this->trans_from === 'INS2') {
            return ($this->inspectingMklbj && !empty($this->inspectingMklbj->lot_no)) ? $this->inspectingMklbj->lot_no : '-';
        }
        if ($this->inspecting && !empty($this->inspecting->lot_no)) {
            return $this->inspecting->lot_no;
        }
        return '-';
    }

    /**
     * Returns batch number (e.g. 'B1') from related inspecting or inspecting_mkl_bj
     * @return string
     */
    public function getBatchNo()
    {
        $noLot = $this->getNoLot();
        if ($noLot !== '-' && strpos($noLot, '/') !== false) {
            $parts = explode('/', $noLot, 2);
            return trim($parts[0]) ?: '-';
        }
        return $noLot;
    }

    /**
     * Returns lot number from inspecting item, or from header if format is B1/L1
     * @return string
     */
    public function getLotNo()
    {
        $itemLot = $this->getItemLotNo();
        if (!empty($itemLot) && $itemLot !== '-') {
            return $itemLot;
        }
        $noLot = $this->getNoLot();
        if ($noLot !== '-' && strpos($noLot, '/') !== false) {
            $parts = explode('/', $noLot, 2);
            return trim($parts[1]) ?: '-';
        }
        return '-';
    }

    /**
     * Mendapatkan URL link untuk referensi source (Inspecting, Makloon, Retur, Beli Jadi, dll)
     * @return string|null
     */
    public function getSourceUrl()
    {
        if (empty($this->source_ref)) {
            return null;
        }

        switch ($this->source) {
            case self::SOURCE_PACKING:
                $ins = TrnInspecting::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($ins) {
                    return \yii\helpers\Url::to(['/trn-inspecting/view', 'id' => $ins['id']]);
                }
                $insMkl = InspectingMklBj::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($insMkl) {
                    return \yii\helpers\Url::to(['/inspecting-mkl-bj/view', 'id' => $insMkl['id']]);
                }
                break;
            case self::SOURCE_MAKLOON_PROSES:
                $insMkl = InspectingMklBj::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($insMkl) {
                    return \yii\helpers\Url::to(['/inspecting-mkl-bj/view', 'id' => $insMkl['id']]);
                }
                $mkl = TrnTerimaMakloonProcess::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($mkl) {
                    return \yii\helpers\Url::to(['/trn-terima-makloon-process/view', 'id' => $mkl['id']]);
                }
                break;
            case self::SOURCE_MAKLOON_FINISH:
                $insMkl = InspectingMklBj::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($insMkl) {
                    return \yii\helpers\Url::to(['/inspecting-mkl-bj/view', 'id' => $insMkl['id']]);
                }
                $mkl = TrnTerimaMakloonFinish::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($mkl) {
                    return \yii\helpers\Url::to(['/trn-terima-makloon-finish/view', 'id' => $mkl['id']]);
                }
                break;
            case self::SOURCE_RETUR:
                $retur = TrnReturBuyer::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($retur) {
                    return \yii\helpers\Url::to(['/trn-retur-buyer/view', 'id' => $retur['id']]);
                }
                break;
            case self::SOURCE_BELI_JADI:
                $beli = TrnBeliKainJadi::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
                if ($beli) {
                    return \yii\helpers\Url::to(['/trn-beli-kain-jadi/view', 'id' => $beli['id']]);
                }
                break;
        }

        // Fallback jika tidak terpetakan di switch case
        $ins = TrnInspecting::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
        if ($ins) {
            return \yii\helpers\Url::to(['/trn-inspecting/view', 'id' => $ins['id']]);
        }
        $insMkl = InspectingMklBj::find()->select(['id'])->where(['no' => $this->source_ref])->asArray()->one();
        if ($insMkl) {
            return \yii\helpers\Url::to(['/inspecting-mkl-bj/view', 'id' => $insMkl['id']]);
        }

        return null;
    }

    /**
     * Mendapatkan nama warna yang telah diselesaikan (mengambil dari source_ref atau inspecting jika color kosong/placeholder)
     * @return string
     */
    public function getColorResolved()
    {
        if (!empty($this->color) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($this->color)) {
            return $this->color;
        }

        if (!empty($this->source_ref)) {
            $srcColor = TrnGudangJadiOpnamePcs::getColorFromSourceRef($this->source_ref);
            if (!empty($srcColor) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($srcColor)) {
                return $srcColor;
            }
        }

        if (!empty($this->id_from)) {
            if ($this->trans_from === 'MKL' || $this->trans_from === 'INS2') {
                $item = InspectingMklBjItems::findOne($this->id_from);
                if ($item && $item->inspecting && !empty($item->inspecting->colorName) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($item->inspecting->colorName)) {
                    return $item->inspecting->colorName;
                }
            } else {
                $item = InspectingItem::findOne($this->id_from);
                if ($item && $item->inspecting && !empty($item->inspecting->kombinasi) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($item->inspecting->kombinasi)) {
                    return $item->inspecting->kombinasi;
                }
            }
        }

        $noLot = $this->getNoLot();
        if (!empty($noLot) && $noLot !== '-') {
            $lotColor = TrnGudangJadiOpnamePcs::extractColorFromLot($noLot);
            if (!empty($lotColor) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($lotColor)) {
                return $lotColor;
            }
        }

        if ($this->wo && !empty($this->wo->trnWoColors)) {
            foreach ($this->wo->trnWoColors as $wc) {
                if ($wc->moColor && !empty($wc->moColor->color) && !TrnGudangJadiOpnamePcs::isPlaceholderColor($wc->moColor->color)) {
                    return $wc->moColor->color;
                }
            }
        }

        return !empty($this->color) ? $this->color : '-';
    }
}
