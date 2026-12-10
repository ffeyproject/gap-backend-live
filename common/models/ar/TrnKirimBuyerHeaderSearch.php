<?php

namespace common\models\ar;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\ar\TrnKirimBuyerHeader;

/**
 * TrnKirimBuyerHeaderSearch represents the model behind the search form of `common\models\ar\TrnKirimBuyerHeader`.
 */
class TrnKirimBuyerHeaderSearch extends TrnKirimBuyerHeader
{
    public $from_date;
    public $to_date;
    public $dateRange;
    public $custName;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'customer_id', 'status', 'created_at', 'created_by', 'updated_at', 'updated_by'], 'integer'],
            [['pengirim', 'penerima', 'note', 'dateRange', 'custName', 'nama_buyer', 'no'], 'safe'],
            [['is_export', 'is_resmi', 'is_bebas'], 'boolean'],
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
        $query = TrnKirimBuyerHeader::find();
        $query->joinWith('customer');
        $query->with(['trnKirimBuyers.trnKirimBuyerItems']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'dateRange' => SORT_DESC,
                    'id' => SORT_DESC,
                ]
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
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        if(!empty($this->dateRange)){
            $this->from_date = substr($this->dateRange, 0, 10);
            $this->to_date = substr($this->dateRange, 14);

            if($this->from_date == $this->to_date){
                $query->andFilterWhere(['trn_kirim_buyer_header.date' => $this->from_date]);
            }else{
                $query->andFilterWhere(['between', 'trn_kirim_buyer_header.date', $this->from_date, $this->to_date]);
            }
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'trn_kirim_buyer_header.id' => $this->id,
            'trn_kirim_buyer_header.customer_id' => $this->customer_id,
            'trn_kirim_buyer_header.status' => $this->status,
            'trn_kirim_buyer_header.created_at' => $this->created_at,
            'trn_kirim_buyer_header.created_by' => $this->created_by,
            'trn_kirim_buyer_header.updated_at' => $this->updated_at,
            'trn_kirim_buyer_header.updated_by' => $this->updated_by,
        ]);

        $query->andFilterWhere(['ilike', 'trn_kirim_buyer_header.pengirim', $this->pengirim])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.penerima', $this->penerima])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.note', $this->note])
            ->andFilterWhere(['ilike', 'mst_customer.name', $this->custName])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.nama_buyer', $this->nama_buyer])
            ->andFilterWhere(['ilike', 'trn_kirim_buyer_header.no', $this->no])
        ;

        if ($this->is_resmi !== null && $this->is_resmi !== '') {
            $query->andFilterWhere(['trn_kirim_buyer_header.is_resmi' => (bool)$this->is_resmi]);
        }

        if ($this->is_export !== null && $this->is_export !== '') {
            if ($this->is_export) {
                $query->andWhere(['trn_kirim_buyer_header.is_export' => true]);
            } else {
                $query->andWhere(['or', ['trn_kirim_buyer_header.is_export' => false], ['trn_kirim_buyer_header.is_export' => null]]);
            }
        }

        if ($this->is_bebas !== null && $this->is_bebas !== '') {
            if ($this->is_bebas) {
                $query->andWhere(['trn_kirim_buyer_header.is_bebas' => true]);
            } else {
                $query->andWhere(['or', ['trn_kirim_buyer_header.is_bebas' => false], ['trn_kirim_buyer_header.is_bebas' => null]]);
            }
        }

        return $dataProvider;
    }
}
