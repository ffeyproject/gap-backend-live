<?php

namespace common\models\rekap;

use common\models\ar\JualExFinish;
use common\models\ar\JualExFinishItem;
use common\models\ar\MstGreigeGroup;
use common\models\ar\SuratJalanExFinish;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKirimBuyer;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnKirimBuyerHeaderSearch;
use common\models\ar\TrnKirimBuyerItem;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;

/**
 * Search model untuk menu Rekap Pengiriman Gudang Jadi (khusus status POSTED).
 */
class RekapPengirimanGudangJadiSearch extends TrnKirimBuyerHeaderSearch
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'customer_id', 'created_at', 'created_by', 'updated_at', 'updated_by'], 'integer'],
            [['pengirim', 'penerima', 'note', 'dateRange', 'custName', 'nama_buyer', 'no', 'is_export', 'is_resmi'], 'safe'],
            ['dateRange', 'required', 'message' => 'Tanggal Pengiriman wajib diisi (maksimal 1 bulan).'],
            ['dateRange', 'validateMaxOneMonth'],
        ];
    }

    /**
     * Validasi agar rentang tanggal pencarian maksimal 1 bulan.
     * @param string $attribute
     * @param array $params
     */
    public function validateMaxOneMonth($attribute, $params)
    {
        if (empty($this->dateRange)) {
            return;
        }
        $from = substr($this->dateRange, 0, 10);
        $to = substr($this->dateRange, 14, 10);
        $dFrom = \DateTime::createFromFormat('Y-m-d', $from);
        $dTo = \DateTime::createFromFormat('Y-m-d', $to);

        if (!$dFrom || !$dTo || $dFrom->format('Y-m-d') !== $from || $dTo->format('Y-m-d') !== $to) {
            $this->addError($attribute, 'Format Tanggal Pengiriman tidak valid.');
            return;
        }

        if ($dTo < $dFrom) {
            $this->addError($attribute, 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.');
            return;
        }

        $maxTo = (clone $dFrom)->modify('+1 month');
        if ($dTo > $maxTo) {
            $this->addError($attribute, 'Rentang Tanggal Pengiriman tidak boleh lebih dari 1 bulan.');
        }
    }

    /**
     * @param array $params
     * @param bool $usePagination
     * @param string|null $exportFilter 'lokal' | 'export' | null
     * @return ActiveDataProvider
     */
    public function search($params, $usePagination = true, $exportFilter = null)
    {
        $query = TrnKirimBuyerHeader::find();
        $query->joinWith('customer');
        $query->with(['trnKirimBuyers.trnKirimBuyerItems', 'trnKirimBuyers.wo']);

        // Wajib hanya status POSTED
        $query->andWhere(['trn_kirim_buyer_header.status' => TrnKirimBuyerHeader::STATUS_POSTED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => $usePagination ? ['pageSize' => 20] : false,
            'sort' => [
                'defaultOrder' => [
                    'dateRange' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        $dataProvider->sort->attributes['custName'] = [
            'asc' => ['mst_customer.name' => SORT_ASC],
            'desc' => ['mst_customer.name' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['no'] = [
            'asc' => ['trn_kirim_buyer_header.no' => SORT_ASC],
            'desc' => ['trn_kirim_buyer_header.no' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['dateRange'] = [
            'asc' => ['trn_kirim_buyer_header.date' => SORT_ASC],
            'desc' => ['trn_kirim_buyer_header.date' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['nama_buyer'] = [
            'asc' => ['trn_kirim_buyer_header.nama_buyer' => SORT_ASC],
            'desc' => ['trn_kirim_buyer_header.nama_buyer' => SORT_DESC],
        ];

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        if (!empty($this->dateRange)) {
            $this->from_date = substr($this->dateRange, 0, 10);
            $this->to_date = substr($this->dateRange, 14, 10);

            if (!empty($this->from_date) && !empty($this->to_date)) {
                if ($this->from_date === $this->to_date) {
                    $query->andFilterWhere(['trn_kirim_buyer_header.date' => $this->from_date]);
                } else {
                    $query->andFilterWhere(['between', 'trn_kirim_buyer_header.date', $this->from_date, $this->to_date]);
                }
            }
        }

        $query->andFilterWhere([
            'trn_kirim_buyer_header.id' => $this->id,
            'trn_kirim_buyer_header.customer_id' => $this->customer_id,
        ]);

        $query->andFilterWhere(['ilike', 'trn_kirim_buyer_header.pengirim', $this->pengirim])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.penerima', $this->penerima])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.note', $this->note])
            ->andFilterWhere(['ilike', 'mst_customer.name', $this->custName])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.nama_buyer', $this->nama_buyer])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.no', $this->no]);

        if ($this->is_resmi !== null && $this->is_resmi !== '') {
            $query->andFilterWhere(['trn_kirim_buyer_header.is_resmi' => (bool)$this->is_resmi]);
        }

        if ($exportFilter === 'export') {
            $query->andWhere(['trn_kirim_buyer_header.is_export' => true]);
        } elseif ($exportFilter === 'lokal') {
            $query->andWhere(['or', ['trn_kirim_buyer_header.is_export' => false], ['trn_kirim_buyer_header.is_export' => null]]);
        } elseif ($this->is_export !== null && $this->is_export !== '') {
            if ((int)$this->is_export === 1) {
                $query->andWhere(['trn_kirim_buyer_header.is_export' => true]);
            } else {
                $query->andWhere(['or', ['trn_kirim_buyer_header.is_export' => false], ['trn_kirim_buyer_header.is_export' => null]]);
            }
        }

        return $dataProvider;
    }

    /**
     * Hitung ringkasan total SJ, Roll, dan Qty per unit sesuai filter aktif.
     * @param ActiveDataProvider $dataProvider
     * @return array
     */
    public function calculateSummary(ActiveDataProvider $dataProvider)
    {
        $summary = [
            'total_sj' => 0,
            'total_roll' => 0,
            'qty_yard' => 0.0,
            'qty_meter' => 0.0,
            'qty_pcs' => 0.0,
            'qty_kg' => 0.0,
        ];

        $baseQuery = clone $dataProvider->query;
        $baseQuery->orderBy([]);
        $headerIdsQuery = $baseQuery->select('trn_kirim_buyer_header.id');

        $summary['total_sj'] = (int)(clone $baseQuery)->count('DISTINCT trn_kirim_buyer_header.id');

        $itemStats = (new Query())
            ->select([
                'unit' => new Expression('COALESCE(s.unit, b.unit)'),
                'total_roll' => 'COUNT(i.id)',
                'total_qty' => new Expression('COALESCE(SUM(i.qty), 0)'),
            ])
            ->from(['b' => TrnKirimBuyer::tableName()])
            ->innerJoin(['i' => TrnKirimBuyerItem::tableName()], 'i.kirim_buyer_id = b.id')
            ->leftJoin(['s' => TrnGudangJadi::tableName()], 's.id = i.stock_id')
            ->where(['b.header_id' => $headerIdsQuery])
            ->groupBy([new Expression('COALESCE(s.unit, b.unit)')])
            ->all();

        foreach ($itemStats as $row) {
            $roll = (int)$row['total_roll'];
            $qty = (float)$row['total_qty'];
            $unit = (int)$row['unit'];

            $summary['total_roll'] += $roll;
            switch ($unit) {
                case MstGreigeGroup::UNIT_YARD:
                    $summary['qty_yard'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_METER:
                    $summary['qty_meter'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_PCS:
                    $summary['qty_pcs'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_KILOGRAM:
                    $summary['qty_kg'] += $qty;
                    break;
            }
        }

        return $summary;
    }

    /**
     * Search Pengiriman Gudang Ex Finish (JualExFinish + relasi SuratJalanExFinish jika ada).
     * @param array $params
     * @param bool $usePagination
     * @return ActiveDataProvider
     */
    public function searchExFinish($params, $usePagination = true)
    {
        $query = JualExFinish::find()
            ->joinWith(['customer', 'pengiriman'])
            ->with(['jualExFinishItems']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => $usePagination ? ['pageSize' => 20, 'pageParam' => 'page-ef'] : false,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        if (!empty($this->dateRange)) {
            $this->from_date = substr($this->dateRange, 0, 10);
            $this->to_date = substr($this->dateRange, 14, 10);

            if (!empty($this->from_date) && !empty($this->to_date)) {
                if ($this->from_date === $this->to_date) {
                    $query->andWhere(['jual_ex_finish.tanggal_pengiriman' => $this->from_date]);
                } else {
                    $query->andWhere(['between', 'jual_ex_finish.tanggal_pengiriman', $this->from_date, $this->to_date]);
                }
            }
        }

        if (!empty($this->no)) {
            $query->andWhere([
                'or',
                ['ilike', 'jual_ex_finish.no', $this->no],
                ['ilike', 'surat_jalan_ex_finish.no', $this->no],
            ]);
        }

        $query->andFilterWhere(['ilike', 'mst_customer.name', $this->custName]);

        if ($this->is_resmi !== null && $this->is_resmi !== '') {
            $query->andWhere(['jual_ex_finish.is_resmi' => (bool)$this->is_resmi]);
        }

        return $dataProvider;
    }

    /**
     * Hitung ringkasan total SJ, Roll, dan Qty per unit untuk JualExFinish.
     * @param ActiveDataProvider $dataProvider
     * @return array
     */
    public function calculateSummaryExFinish(ActiveDataProvider $dataProvider)
    {
        $summary = [
            'total_sj' => 0,
            'total_roll' => 0,
            'qty_yard' => 0.0,
            'qty_meter' => 0.0,
            'qty_pcs' => 0.0,
            'qty_kg' => 0.0,
        ];

        $baseQuery = clone $dataProvider->query;
        $baseQuery->orderBy([]);
        $jualIdsQuery = $baseQuery->select('jual_ex_finish.id');

        $summary['total_sj'] = (int)(clone $baseQuery)->count('DISTINCT jual_ex_finish.id');

        $itemStats = (new Query())
            ->select([
                'unit' => 'jfi.unit',
                'total_roll' => 'COUNT(jfi.id)',
                'total_qty' => new Expression('COALESCE(SUM(jfi.qty), 0)'),
            ])
            ->from(['jfi' => JualExFinishItem::tableName()])
            ->where(['jfi.jual_id' => $jualIdsQuery])
            ->groupBy(['jfi.unit'])
            ->all();

        foreach ($itemStats as $row) {
            $roll = (int)$row['total_roll'];
            $qty = (float)$row['total_qty'];
            $unit = (int)$row['unit'];

            $summary['total_roll'] += $roll;
            switch ($unit) {
                case MstGreigeGroup::UNIT_YARD:
                    $summary['qty_yard'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_METER:
                    $summary['qty_meter'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_PCS:
                    $summary['qty_pcs'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_KILOGRAM:
                    $summary['qty_kg'] += $qty;
                    break;
            }
        }

        return $summary;
    }
}
