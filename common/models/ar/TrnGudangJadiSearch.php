<?php

namespace common\models\ar;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\ar\TrnGudangJadi;
use yii\db\Expression;

/**
 * TrnGudangJadiSearch represents the model behind the search form of `common\models\ar\TrnGudangJadi`.
 */
class TrnGudangJadiSearch extends TrnGudangJadi
{
    public $marketingName;
    public $customerName;
    public $scNo;
    public $woNo;
    public $greige_id;
    public $dateRange;
    private $from_date;
    private $to_date;
    public $no_lot;
    public $lot_no;
    public $id_asal;
    public $qr_status;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'jenis_gudang', 'wo_id', 'source', 'unit', 'no_urut', 'status', 'created_at', 'created_by', 'updated_at', 'updated_by', 'greige_id'], 'integer'],
            ['qty', 'number'],
            [['article'], 'string'],
            [['source_ref', 'no', 'date', 'note', 'dipotong', 'hasil_pemotongan', 'woNo', 'dateRange', 'scNo', 'marketingName', 'customerName', 'color', 'grade','locs_code','no_lot', 'lot_no', 'id_asal', 'qr_status'], 'safe'],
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
        $query = TrnGudangJadi::find();
        
        // $query->select([
        //     'trn_gudang_jadi.*',
            // 'id_asal' => new Expression("(SELECT COALESCE(
            //     (SELECT x.inspecting_id FROM inspecting_item x WHERE x.id = trn_gudang_jadi.id_from AND trn_gudang_jadi.trans_from = 'INS'),
            //     (SELECT y.inspecting_id FROM inspecting_mkl_bj_items y WHERE y.id = trn_gudang_jadi.id_from AND trn_gudang_jadi.trans_from = 'MKL'),
            //     NULL
            // ))")
        // ]);
        $query->joinWith(['wo.mo.scGreige.sc.cust', 'wo.mo.scGreige.sc.marketing', 'inspecting', 'inspectingMklbj', 'opnamePcs']);
        // Only look up the receipt MO when the stored article is blank.
        $article = new Expression("CASE
            WHEN NULLIF(TRIM(trn_gudang_jadi.article), '') IS NOT NULL THEN trn_gudang_jadi.article
            WHEN trn_gudang_jadi.trans_from IN ('MKL', 'INS2') THEN trn_mo.article
            WHEN trn_gudang_jadi.trans_from = 'INS' OR trn_gudang_jadi.trans_from IS NULL THEN (
                SELECT receipt_mo.article
                FROM trn_inspecting receipt
                JOIN trn_mo receipt_mo ON receipt_mo.id = receipt.mo_id
                WHERE receipt.id = inspecting_item.inspecting_id
                  AND (trn_gudang_jadi.trans_from = 'INS' OR receipt.no = trn_gudang_jadi.source_ref)
            )
        END");
        $query->select(['trn_gudang_jadi.*', 'displayArticle' => $article]);
            // ->leftJoin('inspecting_item', 'trn_gudang_jadi.id_from = inspecting_item.id')
            // ->leftJoin('inspecting_mkl_bj_items', 'trn_gudang_jadi.id_from = inspecting_mkl_bj_items.id');
        // var_dump($query);
        // die;

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $dataProvider->sort->attributes['article'] = [
            'asc' => ['displayArticle' => SORT_ASC],
            'desc' => ['displayArticle' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['dateRange'] = [
            'asc' => ['trn_gudang_jadi.date' => SORT_ASC],
            'desc' => ['trn_gudang_jadi.date' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['scNo'] = [
            'asc' => ['trn_sc.no' => SORT_ASC],
            'desc' => ['trn_sc.no' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['marketingName'] = [
            'asc' => ['user.full_name' => SORT_ASC],
            'desc' => ['user.full_name' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['customerName'] = [
            'asc' => ['mst_customer.name' => SORT_ASC],
            'desc' => ['mst_customer.name' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['woNo'] = [
            'asc' => ['trn_wo.no' => SORT_ASC],
            'desc' => ['trn_wo.no' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['greige_id'] = [
            'asc' => ['trn_wo.greige_id' => SORT_ASC],
            'desc' => ['trn_wo.greige_id' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['id_asal'] = [
            'asc' => ['trn_gudang_jadi.qr_code' => SORT_ASC],
            'desc' => ['trn_gudang_jadi.qr_code' => SORT_DESC],
        ];

        $dataProvider->sort->attributes['lot_no'] = [
            'asc' => [new Expression("COALESCE(CASE WHEN trn_gudang_jadi.trans_from IN ('MKL', 'INS2') THEN inspecting_mkl_bj_items.lot_no ELSE inspecting_item.lot_no END, '') ASC")],
            'desc' => [new Expression("COALESCE(CASE WHEN trn_gudang_jadi.trans_from IN ('MKL', 'INS2') THEN inspecting_mkl_bj_items.lot_no ELSE inspecting_item.lot_no END, '') DESC")],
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
                $query->andFilterWhere(['trn_gudang_jadi.date' => $this->from_date]);
            }else{
                $query->andFilterWhere(['between', 'trn_gudang_jadi.date', $this->from_date, $this->to_date]);
            }
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'trn_gudang_jadi.id' => $this->id,
            'trn_gudang_jadi.jenis_gudang' => $this->jenis_gudang,
            'trn_gudang_jadi.wo_id' => $this->wo_id,
            'trn_gudang_jadi.source' => $this->source,
            'trn_gudang_jadi.unit' => $this->unit,
            'trn_gudang_jadi.qty' => $this->qty,
            'trn_gudang_jadi.no_urut' => $this->no_urut,
            'trn_gudang_jadi.date' => $this->date,
            'trn_gudang_jadi.status' => $this->status,
            'trn_gudang_jadi.created_at' => $this->created_at,
            'trn_gudang_jadi.created_by' => $this->created_by,
            'trn_gudang_jadi.updated_at' => $this->updated_at,
            'trn_gudang_jadi.updated_by' => $this->updated_by,
            'trn_gudang_jadi.grade' => $this->grade,
            'dipotong' => $this->dipotong,
            'hasil_pemotongan' => $this->hasil_pemotongan,
            'greige_id' => $this->greige_id
        ]);

        $query->andFilterWhere(['ilike', 'trn_gudang_jadi.source_ref', $this->source_ref])
            ->andFilterWhere(['ilike', 'trn_gudang_jadi.no', $this->no])
            ->andFilterWhere(['ilike', 'trn_gudang_jadi.note', $this->note])
            ->andFilterWhere(['ilike', 'trn_wo.no', $this->woNo])
            ->andFilterWhere(['ilike', $article, $this->article])
            ->andFilterWhere(['ilike', 'user.full_name', $this->marketingName])
            ->andFilterWhere(['ilike', 'mst_customer.name', $this->customerName])
            ->andFilterWhere(['ilike', 'trn_sc.no', $this->scNo])
            ->andFilterWhere(['ilike', 'trn_gudang_jadi.locs_code', $this->locs_code])
        ;

        $query->andFilterWhere(['ilike', 'trn_gudang_jadi.color', $this->color]);

        if (!empty($this->id_asal)) {
            $term = trim($this->id_asal);
            $query->andWhere([
                'or',
                ['ilike', 'trn_gudang_jadi.qr_code', $term],
                ['ilike', new Expression('CAST(trn_gudang_jadi.id_from AS TEXT)'), $term],
                ['ilike', 'trn_gudang_jadi_opname_pcs.qr_code', $term],
            ]);
        }

        if ($this->qr_status === '1' || $this->qr_status === '0') {
            $operator = $this->qr_status === '1' ? 'IS NOT NULL' : 'IS NULL';
            $query->andWhere(new Expression(
                "COALESCE(
                    NULLIF(TRIM(trn_gudang_jadi.qr_code), ''),
                    CASE
                        WHEN trn_gudang_jadi.trans_from IN ('MKL', 'INS2') THEN NULLIF(TRIM(inspecting_mkl_bj_items.qr_code), '')
                        WHEN trn_gudang_jadi.trans_from = 'INS' OR trn_gudang_jadi.trans_from IS NULL THEN NULLIF(TRIM(inspecting_item.qr_code), '')
                        ELSE NULL
                    END
                ) {$operator}"
            ));
        }

        if ($this->no_lot) {
            $query->andWhere([
                'or',
                ['in', 'source_ref', (new \yii\db\Query())->from(\common\models\ar\TrnInspecting::tableName())
                    ->select('no')
                    ->where(['like', 'no_lot', $this->no_lot])],
                ['in', 'source_ref', (new \yii\db\Query())->from(\common\models\ar\InspectingMklBj::tableName())
                    ->select('no')
                    ->where(['like', 'no_lot', $this->no_lot])]
            ]);
        }

        if (!empty($this->lot_no)) {
            $lotTerm = trim($this->lot_no);
            $query->andWhere([
                'or',
                ['and', ['or', ['trn_gudang_jadi.trans_from' => 'INS'], ['trn_gudang_jadi.trans_from' => null]], ['ilike', 'inspecting_item.lot_no', $lotTerm]],
                ['and', ['in', 'trn_gudang_jadi.trans_from', ['MKL', 'INS2']], ['ilike', 'inspecting_mkl_bj_items.lot_no', $lotTerm]],
            ]);
        }

        return $dataProvider;
    }
}

