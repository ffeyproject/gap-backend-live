<?php

namespace common\models\rekap;

use common\models\ar\InspectingMklBj;
use common\models\ar\MstCustomer;
use common\models\ar\MstGreige;
use common\models\ar\TrnInspecting;
use common\models\ar\TrnMo;
use common\models\ar\TrnMoColor;
use common\models\ar\TrnSc;
use common\models\ar\TrnScGreige;
use common\models\ar\TrnWo;
use common\models\ar\TrnWoColor;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;

/**
 * RekapWoLabelSearch mencari data WO Color beserta info label WO (tanpa roll/pcs)
 * dengan syarat wajib mengisi Bulan WO atau Tanggal WO.
 */
class RekapWoLabelSearch extends Model
{
    public $month;
    public $dateRange;
    public $from_date;
    public $to_date;
    public $wo_no;
    public $wo_status;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['month', 'dateRange', 'wo_no'], 'safe'],
            [['wo_status'], 'integer'],
            [['month', 'dateRange'], 'validateDateOrMonth', 'skipOnEmpty' => false],
        ];
    }

    /**
     * Minimal salah satu antara Bulan WO atau Tanggal WO harus diisi.
     */
    public function validateDateOrMonth($attribute, $params)
    {
        if (empty($this->month) && empty($this->dateRange)) {
            $this->addError($attribute, 'Bulan WO atau Tanggal WO harus diisi terlebih dahulu.');
        }
    }

    /**
     * @param array $params
     * @param string|null $npwpFilter 'has_npwp' | 'no_npwp' | null
     * @return ActiveDataProvider
     */
    public function search($params, $npwpFilter = null)
    {
        $insSub = (new Query())
            ->select([
                'wo_id',
                'k3l_code' => new Expression('MAX(k3l_code)'),
                'no_lot' => new Expression('MAX(no_lot)'),
            ])
            ->from(TrnInspecting::tableName())
            ->groupBy('wo_id');

        $mklSub = (new Query())
            ->select([
                'wo_color_id',
                'k3l_code' => new Expression('MAX(k3l_code)'),
                'no_lot' => new Expression('MAX(no_lot)'),
            ])
            ->from(InspectingMklBj::tableName())
            ->groupBy('wo_color_id');

        $query = (new Query())
            ->select([
                'id' => 'wc.id',
                'wo_id' => 'w.id',
                'wo_date' => 'w.date',
                'wo_no' => 'w.no',
                'wo_status' => 'w.status',
                'qty' => 'wc.qty',
                'color' => 'mc.color',
                'article' => 'm.article',
                'design' => 'm.design',
                'mo_process' => 'm.process',
                'piece_length' => 'm.piece_length',
                'lebar_kain' => 'sg.lebar_kain',
                'nama_kain' => 'g.nama_kain',
                'cust_name' => 'c.name',
                'cust_npwp' => 'c.npwp',
                'k3l_code' => new Expression('COALESCE(ins.k3l_code, mkl.k3l_code)'),
                'no_lot' => new Expression('COALESCE(ins.no_lot, mkl.no_lot)'),
            ])
            ->from(['wc' => TrnWoColor::tableName()])
            ->innerJoin(['w' => TrnWo::tableName()], 'w.id = wc.wo_id')
            ->leftJoin(['mc' => TrnMoColor::tableName()], 'mc.id = wc.mo_color_id')
            ->leftJoin(['m' => TrnMo::tableName()], 'm.id = w.mo_id')
            ->leftJoin(['sg' => TrnScGreige::tableName()], 'sg.id = w.sc_greige_id')
            ->leftJoin(['sc' => TrnSc::tableName()], 'sc.id = w.sc_id')
            ->leftJoin(['c' => MstCustomer::tableName()], 'c.id = sc.cust_id')
            ->leftJoin(['g' => MstGreige::tableName()], 'g.id = w.greige_id')
            ->leftJoin(['ins' => $insSub], 'ins.wo_id = w.id')
            ->leftJoin(['mkl' => $mklSub], 'mkl.wo_color_id = wc.id');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
            'key' => 'id',
        ]);

        $this->load($params);

        if ((empty($this->month) && empty($this->dateRange)) || !$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        if (!empty($this->dateRange)) {
            $this->from_date = substr($this->dateRange, 0, 10);
            $this->to_date = substr($this->dateRange, 14, 10);

            if (!empty($this->from_date) && !empty($this->to_date)) {
                if ($this->from_date === $this->to_date) {
                    $query->andWhere(['w.date' => $this->from_date]);
                } else {
                    $query->andWhere(['between', 'w.date', $this->from_date, $this->to_date]);
                }
            }
        } elseif (!empty($this->month)) {
            $startOfMonth = $this->month . '-01';
            $endOfMonth = date('Y-m-t', strtotime($startOfMonth));
            $query->andWhere(['between', 'w.date', $startOfMonth, $endOfMonth]);
        }

        $query->andFilterWhere(['ilike', 'w.no', $this->wo_no]);
        $query->andFilterWhere(['w.status' => $this->wo_status]);

        if ($npwpFilter === 'has_npwp') {
            $query->andWhere(['and', ['not', ['c.npwp' => null]], ['not in', new Expression("TRIM(COALESCE(c.npwp, ''))"), ['', '-', '--']]]);
        } elseif ($npwpFilter === 'no_npwp') {
            $query->andWhere(['or', ['c.npwp' => null], ['in', new Expression("TRIM(COALESCE(c.npwp, ''))"), ['', '-', '--']]]);
        }

        $query->orderBy(['w.date' => SORT_DESC, 'w.id' => SORT_DESC, 'wc.id' => SORT_ASC]);

        return $dataProvider;
    }

    /**
     * Daftar opsi Bulan WO (YYYY-MM) yang tersedia di trn_wo untuk Select2.
     * @return array
     */
    public static function getMonthOptions()
    {
        $rows = (new Query())
            ->select(new Expression("DISTINCT TO_CHAR(date, 'YYYY-MM') AS ym"))
            ->from(TrnWo::tableName())
            ->where(['not', ['date' => null]])
            ->orderBy(['ym' => SORT_DESC])
            ->column();

        $bulanIndo = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $options = [];
        foreach ($rows as $ym) {
            if (strlen($ym) === 7) {
                [$y, $m] = explode('-', $ym);
                $namaBulan = $bulanIndo[$m] ?? $m;
                $options[$ym] = "{$namaBulan} {$y} ({$ym})";
            }
        }
        return $options;
    }
}
