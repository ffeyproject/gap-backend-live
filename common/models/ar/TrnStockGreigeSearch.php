<?php

namespace common\models\ar;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\ar\TrnStockGreige;

/**
 * TrnStockGreigeSearch represents the model behind the search form of `common\models\ar\TrnStockGreige`.
 */
class TrnStockGreigeSearch extends TrnStockGreige
{
    public $greigeNamaKain;
    public $dateRange;
    public $jenis_pfp;
    private $from_date;
    private $to_date;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'greige_group_id', 'greige_id', 'asal_greige', 'grade', 'status_tsd', 'status', 'created_at', 'created_by', 'updated_at', 'updated_by', 'jenis_gudang', 'keputusan_qc', 'pfp_jenis_gudang', 'lokasi_setting', 'jenis_printing', 'jenis_pfp', 'kategori'], 'integer'],
            [['is_hasil_mix', 'is_pemotongan', 'is_hasil_setting'], 'boolean'],
            ['panjang_m', 'number'],
            [['no_lapak', 'lot_lusi', 'lot_pakan', 'no_set_lusi', 'no_document', 'pengirim', 'mengetahui', 'note', 'date', 'nomor_wo', 'color', 'greigeNamaKain', 'dateRange'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = TrnStockGreige::find()->joinWith(['greige']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'created_at' => SORT_DESC,
                ]
            ],
        ]);

        $dataProvider->sort->attributes['greigeNamaKain'] = [
            'asc' => ['mst_greige.nama_kain' => SORT_ASC],
            'desc' => ['mst_greige.nama_kain' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['dateRange'] = [
            'asc' => ['trn_stock_greige.date' => SORT_ASC],
            'desc' => ['trn_stock_greige.date' => SORT_DESC],
        ];

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        if(!empty($this->dateRange)){
            $this->from_date = substr($this->dateRange, 0, 10);
            $this->to_date = substr($this->dateRange, 14);

            if($this->from_date == $this->to_date){
                $query->andFilterWhere(['trn_stock_greige.date' => $this->from_date]);
            }else{
                $query->andFilterWhere(['between', 'trn_stock_greige.date', $this->from_date, $this->to_date]);
            }
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'trn_stock_greige.id' => $this->id,
            'trn_stock_greige.greige_group_id' => $this->greige_group_id,
            'trn_stock_greige.greige_id' => $this->greige_id,
            'trn_stock_greige.asal_greige' => $this->asal_greige,
            'trn_stock_greige.grade' => $this->grade,
            'trn_stock_greige.panjang_m' => $this->panjang_m,
            'trn_stock_greige.status_tsd' => $this->status_tsd,
            'trn_stock_greige.status' => $this->status,
            'trn_stock_greige.date' => $this->date,
            'trn_stock_greige.created_at' => $this->created_at,
            'trn_stock_greige.created_by' => $this->created_by,
            'trn_stock_greige.updated_at' => $this->updated_at,
            'trn_stock_greige.updated_by' => $this->updated_by,
            'jenis_gudang' => $this->jenis_gudang,
            'pfp_jenis_gudang' => $this->pfp_jenis_gudang,
            'trn_stock_greige.jenis_printing' => $this->jenis_printing,
            'keputusan_qc' => $this->keputusan_qc,
            'is_pemotongan' => $this->is_pemotongan,
            'is_hasil_mix' => $this->is_hasil_mix,
            'is_hasil_setting' => $this->is_hasil_setting,
            'trn_stock_greige.lokasi_setting' => $this->lokasi_setting,
            'trn_stock_greige.kategori' => $this->kategori,
        ]);

        if ($this->jenis_pfp !== null && $this->jenis_pfp !== '') {
            $mapJenisPfp = [
                TrnBuyPfp::JENIS_BELI => TrnStockGreige::ASAL_GREIGE_BELI,
                TrnBuyPfp::JENIS_MAKLOON => TrnStockGreige::ASAL_GREIGE_MAKLOON,
                TrnBuyPfp::JENIS_LAIN_LAIN => TrnStockGreige::ASAL_GREIGE_LAIN_LAIN,
            ];
            if (isset($mapJenisPfp[(int)$this->jenis_pfp])) {
                $query->andWhere(['trn_stock_greige.asal_greige' => $mapJenisPfp[(int)$this->jenis_pfp]]);
            }
        }

        $query->andFilterWhere(['ilike', 'trn_stock_greige.no_lapak', $this->no_lapak])
            ->andFilterWhere(['ilike', 'trn_stock_greige.lot_lusi', $this->lot_lusi])
            ->andFilterWhere(['ilike', 'trn_stock_greige.lot_pakan', $this->lot_pakan])
            ->andFilterWhere(['ilike', 'trn_stock_greige.no_set_lusi', $this->no_set_lusi])
            ->andFilterWhere(['ilike', 'trn_stock_greige.no_document', $this->no_document])
            ->andFilterWhere(['ilike', 'trn_stock_greige.pengirim', $this->pengirim])
            ->andFilterWhere(['ilike', 'trn_stock_greige.nomor_wo', $this->nomor_wo])
            ->andFilterWhere(['ilike', 'trn_stock_greige.mengetahui', $this->mengetahui])
            ->andFilterWhere(['ilike', 'trn_stock_greige.note', $this->note])
            ->andFilterWhere(['ilike', 'trn_stock_greige.color', $this->color])
            ->andFilterWhere(['ilike', 'mst_greige.nama_kain', $this->greigeNamaKain])
        ;

        return $dataProvider;
    }
}
