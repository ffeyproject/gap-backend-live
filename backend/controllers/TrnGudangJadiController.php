<?php

namespace backend\controllers;

use common\models\ar\{ MstGreigeGroup, MutasiExFinishAlt, MutasiExFinishAltItem };
use common\models\ar\{ TrnGudangJadi, TrnGudangJadiSearch, TrnWo, TrnMo, TrnScGreige, TrnSc, TrnStockGreige };
use common\models\ar\{ TrnInspecting, InspectingMklBj, TrnBeliKainJadi, TrnTerimaMakloonProcess, TrnTerimaMakloonFinish, TrnReturBuyer }; //header_source
use common\models\ar\{ WmsMoveLocationMstr, WmsMoveLocationDtl, TrnGudangJadiOpnamePcs, MstSubLocation };
use common\models\User;
use kartik\mpdf\Pdf;
use Yii;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\BaseVarDumper;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotAcceptableHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use backend\components\GudangJadiActionHistory;

/**
 * TrnGudangJadiController implements the CRUD actions for TrnGudangJadi model.
 */
class TrnGudangJadiController extends Controller
{
    public function actionRekapLokasi()
    {
        $request = Yii::$app->request;
        $db = Yii::$app->db;
        $locations = $db->createCommand("
            SELECT locs_code AS code FROM trn_gudang_jadi
            UNION SELECT move_locs_code_from FROM wms_move_location_mstr
            UNION SELECT move_locs_code_to FROM wms_move_location_mstr
            ORDER BY code
        ")->queryColumn();
        $locations = array_filter($locations, 'strlen');
        $locations = ['' => 'Pilih lokasi', '__empty' => 'Tanpa lokasi'] + array_combine($locations, $locations);
        $kinds = ['Stok masuk', 'Packing/Inspecting', 'Makloon proses', 'Makloon finish', 'Beli jadi', 'Retur masuk', 'Stok keluar', 'Pengiriman', 'Potong stok',
            'Hasil potong', 'Pindah masuk', 'Pindah keluar', 'Pindah gudang', 'Mutasi ex finish', 'Mutasi processing'];
        $kinds = ['' => 'Semua transaksi'] + array_combine($kinds, $kinds);
        $filters = ['loc'=>'', 'start'=>date('Y-m-01'), 'end'=>date('Y-m-d'), 'wo'=>'', 'roll'=>'', 'kind'=>''];
        foreach ($filters as $key => $default) {
            $value = $request->get($key, $default);
            $filters[$key] = is_string($value) ? trim($value) : $default;
        }
        $daily = $rows = [];
        $detail = $request->get('detail', '');
        $pages = null;
        $error = null;
        foreach (['start','end'] as $key) {
            $date = \DateTime::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) {
                $error = 'Tanggal tidak valid.';
            }
        }
        if ($filters['start'] > $filters['end']) {
            $error = 'Tanggal awal harus sebelum atau sama dengan tanggal akhir.';
        }
        if (!isset($locations[$filters['loc']], $kinds[$filters['kind']])) {
            $error = 'Lokasi atau jenis transaksi tidak valid.';
        }
        if (!$error && $filters['loc'] !== '') {
            $params = $filters;
            $params['loc'] = $filters['loc'] === '__empty' ? '' : $filters['loc'];
            $params['pattern'] = '%' . addcslashes($filters['wo'], '\\%_') . '%';
            $sql = file_get_contents(Yii::getAlias('@backend/models/search/rekapLokasi.sql'));
            unset($params['kind']);
            // Collapse prior movements into one opening balance per unit.
            $daily = $db->createCommand("
                WITH history AS ($sql), by_kind AS (
                    SELECT unit, day, kind, count(*) AS transactions,
                        sum(greatest(delta,0)) AS masuk, sum(greatest(-delta,0)) AS keluar,
                        sum(greatest(pcs,0)) AS masuk_pcs, sum(greatest(-pcs,0)) AS keluar_pcs,
                        json_agg(json_build_object('id',id,'qty',-delta,'pcs',-pcs)
                            ORDER BY id,delta) FILTER (WHERE delta < 0 OR pcs < 0) AS out_rolls
                    FROM history WHERE day >= :start GROUP BY unit,day,kind
                ), totals AS (
                    SELECT unit, day, sum(transactions) AS transactions,
                        sum(masuk) AS masuk, sum(keluar) AS keluar,
                        sum(masuk_pcs) AS masuk_pcs, sum(keluar_pcs) AS keluar_pcs,
                        json_agg(k ORDER BY masuk DESC, kind) AS breakdown
                    FROM by_kind k GROUP BY unit,day
                ), opening AS (
                    SELECT unit, sum(CASE WHEN day < :start THEN delta ELSE 0 END) AS initial,
                        sum(CASE WHEN day < :start THEN pcs ELSE 0 END) AS initial_pcs
                    FROM history GROUP BY unit
                ), calendar AS (
                    SELECT o.unit, d::date AS day, initial, t.breakdown, coalesce(t.transactions,0) AS transactions,
                        coalesce(t.masuk,0) AS masuk, coalesce(t.keluar,0) AS keluar,
                        initial_pcs, coalesce(t.masuk_pcs,0) AS masuk_pcs, coalesce(t.keluar_pcs,0) AS keluar_pcs
                    FROM opening o CROSS JOIN generate_series(
                        CAST(:start AS timestamp), CAST(:end AS timestamp), interval '1 day') d
                    LEFT JOIN totals t ON t.unit=o.unit AND t.day=d::date
                ), balances AS (
                    SELECT *, initial + sum(masuk-keluar) OVER (PARTITION BY unit ORDER BY day) AS closing,
                        initial_pcs + sum(masuk_pcs-keluar_pcs) OVER (PARTITION BY unit ORDER BY day) AS closing_pcs
                    FROM calendar
                )
                SELECT *, closing-masuk+keluar AS opening, closing_pcs-masuk_pcs+keluar_pcs AS opening_pcs FROM balances
                ORDER BY unit,day", $params)->queryAll();

            if ($daily && (in_array($detail, array_column($daily, 'day'), true) || $filters['kind'] !== '')) {
                if (!in_array($detail, array_column($daily, 'day'), true)) {
                    $detail = '';
                }
                $params['kind'] = $filters['kind'];
                $sql .= " AND day >= :start AND (:kind='' OR kind=:kind)";
                if ($detail !== '') {
                    $params['start'] = $params['end'] = $detail;
                    $unit = $request->get('detailUnit');
                    if (is_string($unit) && ctype_digit($unit)) {
                        $sql .= " AND r.unit = :detailUnit";
                        $params['detailUnit'] = $unit;
                    }
                }
                $count = $db->createCommand("SELECT count(*) FROM ($sql) report", $params)->queryScalar();
                $pages = new \yii\data\Pagination(['totalCount'=>(int)$count, 'pageSize'=>50, 'route'=>'trn-gudang-jadi/rekap-lokasi']);
                $rows = $db->createCommand($sql . " ORDER BY day DESC, id DESC, kind, ref, delta
                    LIMIT {$pages->limit} OFFSET {$pages->offset}", $params)->queryAll();
            }
        }
        return $this->render('rekap-lokasi', compact('locations','kinds','filters','daily','detail','pages','rows','error'));
    }

    /** {@inheritdoc} */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                    'set-stock-keluar' => ['POST'],
                    'set-out-empty-inspecting' => ['POST'],
                    'save-location' => ['POST'],
                    'move-location' => ['POST'],
                    'sync-rak-opname' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all TrnGudangJadi models.
     * @return mixed
     */
    public function actionRekap()
    {
        $searchModel = new \backend\models\TrnGudangJadiSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('rekap', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Rekap Penerimaan (Masuk) dan Pengeluaran (Kirim) Gudang Jadi berdasarkan rentang tanggal.
     * @return mixed
     */
    public function actionRekapMasukKeluar()
    {
        $request = Yii::$app->request;
        $dateRange = trim((string)$request->get('dateRange', ''));
        if ($dateRange === '') {
            $fromDate = date('Y-m-01');
            $toDate = date('Y-m-d');
            $dateRange = $fromDate . ' to ' . $toDate;
        } else {
            $parts = explode(' to ', $dateRange);
            $fromDate = trim($parts[0] ?? date('Y-m-01'));
            $toDate = trim($parts[1] ?? $fromDate);
            $fromTs = strtotime($fromDate);
            $toTs = strtotime($toDate);
            if ($fromTs === false || $toTs === false) {
                $fromDate = date('Y-m-01');
                $toDate = date('Y-m-d');
            } else {
                if ($toTs < $fromTs) {
                    $tmp = $fromDate;
                    $fromDate = $toDate;
                    $toDate = $tmp;
                    $fromTs = strtotime($fromDate);
                    $toTs = strtotime($toDate);
                }
                if (($toTs - $fromTs) > (31 * 86400)) {
                    $toDate = date('Y-m-d', strtotime($fromDate . ' +31 days'));
                    Yii::$app->session->setFlash('warning', 'Rentang tanggal maksimal 1 bulan (31 hari).');
                }
            }
            $dateRange = $fromDate . ' to ' . $toDate;
        }

        $woFilter = trim((string)$request->get('wo_no', ''));
        $motifFilter = trim((string)$request->get('motif', ''));
        $buyerFilter = trim((string)$request->get('buyer', ''));

        // 1. PENERIMAAN (MASUK) - trn_gudang_jadi
        $masukQuery = (new \yii\db\Query())
            ->from(['gj' => TrnGudangJadi::tableName()])
            ->leftJoin(['wo' => 'trn_wo'], 'gj.wo_id = wo.id')
            ->leftJoin(['g' => 'mst_greige'], 'wo.greige_id = g.id')
            ->leftJoin(['mo' => 'trn_mo'], 'wo.mo_id = mo.id')
            ->leftJoin(['sc_g' => 'trn_sc_greige'], 'mo.sc_greige_id = sc_g.id')
            ->leftJoin(['sc' => 'trn_sc'], 'sc_g.sc_id = sc.id')
            ->leftJoin(['cust' => 'mst_customer'], 'sc.cust_id = cust.id')
            ->where(['between', 'gj.date', $fromDate, $toDate]);

        if ($woFilter !== '') {
            $masukQuery->andWhere(['ilike', 'wo.no', $woFilter]);
        }
        if ($motifFilter !== '') {
            $masukQuery->andWhere(['ilike', 'g.nama_kain', $motifFilter]);
        }
        if ($buyerFilter !== '') {
            $masukQuery->andWhere(['ilike', 'cust.name', $buyerFilter]);
        }

        $masukUnitRows = (clone $masukQuery)
            ->select([
                'unit' => 'gj.unit',
                'total_roll' => 'COUNT(gj.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(gj.qty), 0)'),
            ])
            ->groupBy(['gj.unit'])
            ->all();

        $masukSourceRows = (clone $masukQuery)
            ->select([
                'source' => 'gj.source',
                'trans_from' => 'gj.trans_from',
                'total_roll' => 'COUNT(gj.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(gj.qty), 0)'),
            ])
            ->groupBy(['gj.source', 'gj.trans_from'])
            ->orderBy(['gj.source' => SORT_ASC, 'gj.trans_from' => SORT_ASC])
            ->all();

        $masukDetails = (clone $masukQuery)
            ->select([
                'date' => 'gj.date',
                'source' => 'gj.source',
                'trans_from' => 'gj.trans_from',
                'wo_no' => 'wo.no',
                'motif' => 'g.nama_kain',
                'buyer' => 'cust.name',
                'color' => 'gj.color',
                'unit' => 'gj.unit',
                'total_roll' => 'COUNT(gj.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(gj.qty), 0)'),
            ])
            ->groupBy(['gj.date', 'gj.source', 'gj.trans_from', 'wo.no', 'g.nama_kain', 'cust.name', 'gj.color', 'gj.unit'])
            ->orderBy(['gj.date' => SORT_DESC, 'wo.no' => SORT_ASC])
            ->all();

        // 2. PENGELUARAN (KIRIM) - TrnKirimBuyerHeader (Posted) + JualExFinish
        $kirimQuery = (new \yii\db\Query())
            ->from(['h' => 'trn_kirim_buyer_header'])
            ->innerJoin(['b' => 'trn_kirim_buyer'], 'b.header_id = h.id')
            ->innerJoin(['i' => 'trn_kirim_buyer_item'], 'i.kirim_buyer_id = b.id')
            ->leftJoin(['s' => TrnGudangJadi::tableName()], 's.id = i.stock_id')
            ->leftJoin(['wo' => 'trn_wo'], 'b.wo_id = wo.id')
            ->leftJoin(['g' => 'mst_greige'], 'wo.greige_id = g.id')
            ->leftJoin(['cust' => 'mst_customer'], 'h.customer_id = cust.id')
            ->where(['h.status' => 2]) // STATUS_POSTED
            ->andWhere(['between', 'h.date', $fromDate, $toDate]);

        if ($woFilter !== '') {
            $kirimQuery->andWhere(['ilike', 'wo.no', $woFilter]);
        }
        if ($motifFilter !== '') {
            $kirimQuery->andWhere(['ilike', new \yii\db\Expression("COALESCE(g.nama_kain, b.nama_kain_alias, '')"), $motifFilter]);
        }
        if ($buyerFilter !== '') {
            $kirimQuery->andWhere([
                'or',
                ['ilike', "COALESCE(h.nama_buyer, '')", $buyerFilter],
                ['ilike', "COALESCE(cust.name, '')", $buyerFilter],
            ]);
        }

        $kirimSjCount = (int)(clone $kirimQuery)->count('DISTINCT h.id');

        $kirimUnitRows = (clone $kirimQuery)
            ->select([
                'unit' => new \yii\db\Expression('COALESCE(s.unit, b.unit)'),
                'total_roll' => 'COUNT(i.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(i.qty), 0)'),
            ])
            ->groupBy([new \yii\db\Expression('COALESCE(s.unit, b.unit)')])
            ->all();

        $kirimDetails = (clone $kirimQuery)
            ->select([
                'header_id' => 'h.id',
                'date' => 'h.date',
                'no_sj' => 'h.no',
                'buyer' => new \yii\db\Expression("COALESCE(NULLIF(h.nama_buyer, ''), cust.name, '-')"),
                'is_export' => new \yii\db\Expression('COALESCE(h.is_export, false)'),
                'is_bebas' => new \yii\db\Expression('COALESCE(h.is_bebas, false)'),
                'wo_nos' => new \yii\db\Expression("STRING_AGG(DISTINCT wo.no, ', ')"),
                'unit' => new \yii\db\Expression('COALESCE(s.unit, b.unit)'),
                'total_roll' => 'COUNT(i.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(i.qty), 0)'),
            ])
            ->groupBy(['h.id', 'h.date', 'h.no', 'h.nama_buyer', 'cust.name', 'h.is_export', 'h.is_bebas', new \yii\db\Expression('COALESCE(s.unit, b.unit)')])
            ->orderBy(['h.date' => SORT_DESC, 'h.id' => SORT_DESC])
            ->all();

        // Jual Ex Finish (jika tidak filter motif karena item ex finish bisa dari retur/gd jadi)
        $efQuery = (new \yii\db\Query())
            ->from(['jef' => 'jual_ex_finish'])
            ->innerJoin(['jfi' => 'jual_ex_finish_item'], 'jfi.jual_id = jef.id')
            ->leftJoin(['cust' => 'mst_customer'], 'jef.customer_id = cust.id')
            ->where(['between', 'jef.tanggal_pengiriman', $fromDate, $toDate]);

        if ($woFilter !== '') {
            $efQuery->andWhere(['ilike', "COALESCE(jfi.no_wo, '')", $woFilter]);
        }
        if ($buyerFilter !== '') {
            $efQuery->andWhere(['ilike', "COALESCE(cust.name, '')", $buyerFilter]);
        }
        if ($motifFilter !== '') {
            $efQuery->andWhere('0=1');
        }

        $efDocCount = (int)(clone $efQuery)->count('DISTINCT jef.id');
        $efUnitRows = (clone $efQuery)
            ->select([
                'unit' => 'jfi.unit',
                'total_roll' => 'COUNT(jfi.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(jfi.qty), 0)'),
            ])
            ->groupBy(['jfi.unit'])
            ->all();

        $efDetails = (clone $efQuery)
            ->select([
                'ef_id' => 'jef.id',
                'date' => 'jef.tanggal_pengiriman',
                'no_sj' => 'jef.no',
                'buyer' => new \yii\db\Expression("COALESCE(cust.name, '-')"),
                'wo_nos' => new \yii\db\Expression("STRING_AGG(DISTINCT jfi.no_wo, ', ')"),
                'unit' => 'jfi.unit',
                'total_roll' => 'COUNT(jfi.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(SUM(jfi.qty), 0)'),
            ])
            ->groupBy(['jef.id', 'jef.tanggal_pengiriman', 'jef.no', 'cust.name', 'jfi.unit'])
            ->orderBy(['jef.tanggal_pengiriman' => SORT_DESC, 'jef.id' => SORT_DESC])
            ->all();

        $initUnitSummary = function () {
            return ['total_roll' => 0, 'qty_yard' => 0.0, 'qty_meter' => 0.0, 'qty_pcs' => 0.0, 'qty_kg' => 0.0];
        };
        $accumulateUnits = function (&$target, $rows) {
            foreach ($rows as $r) {
                $roll = (int)$r['total_roll'];
                $qty = (float)$r['total_qty'];
                $unit = (int)$r['unit'];
                $target['total_roll'] += $roll;
                switch ($unit) {
                    case \common\models\ar\MstGreigeGroup::UNIT_YARD:
                        $target['qty_yard'] += $qty;
                        break;
                    case \common\models\ar\MstGreigeGroup::UNIT_METER:
                        $target['qty_meter'] += $qty;
                        break;
                    case \common\models\ar\MstGreigeGroup::UNIT_PCS:
                        $target['qty_pcs'] += $qty;
                        break;
                    case \common\models\ar\MstGreigeGroup::UNIT_KILOGRAM:
                        $target['qty_kg'] += $qty;
                        break;
                }
            }
        };

        $summaryMasuk = $initUnitSummary();
        $accumulateUnits($summaryMasuk, $masukUnitRows);

        $summaryKeluar = $initUnitSummary();
        $summaryKeluar['total_sj'] = $kirimSjCount + $efDocCount;
        $accumulateUnits($summaryKeluar, $kirimUnitRows);
        $accumulateUnits($summaryKeluar, $efUnitRows);

        // Gabungkan rincian pengiriman ke buyer + jual ex finish urut tanggal terbaru
        $keluarDetails = [];
        foreach ($kirimDetails as $kd) {
            $tipe = $kd['is_bebas'] ? 'Pengiriman 2' : ($kd['is_export'] ? 'Pengiriman 1 (Export)' : 'Pengiriman 1 (Lokal)');
            $kd['sumber'] = $tipe;
            $kd['url'] = $kd['is_bebas']
                ? ['/trn-kirim-buyer2/view', 'id' => $kd['header_id']]
                : ['/trn-kirim-buyer-header/view', 'id' => $kd['header_id']];
            $keluarDetails[] = $kd;
        }
        foreach ($efDetails as $ed) {
            $ed['sumber'] = 'Jual Ex Finish';
            $ed['url'] = ['/jual-ex-finish/view', 'id' => $ed['ef_id']];
            $keluarDetails[] = $ed;
        }
        usort($keluarDetails, function ($a, $b) {
            return strcmp((string)$b['date'], (string)$a['date']);
        });

        return $this->render('rekap-masuk-keluar', [
            'dateRange' => $dateRange,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'woFilter' => $woFilter,
            'motifFilter' => $motifFilter,
            'buyerFilter' => $buyerFilter,
            'summaryMasuk' => $summaryMasuk,
            'summaryKeluar' => $summaryKeluar,
            'masukSourceRows' => $masukSourceRows,
            'masukDetails' => $masukDetails,
            'keluarDetails' => $keluarDetails,
        ]);
    }

    /**
     * Lists all TrnGudangJadi models with status OUT/Keluar.
     * @return mixed
     */
    public function actionStockKeluar()
    {
        $searchModel = new TrnGudangJadiSearch();
        $queryParams = Yii::$app->request->queryParams;
        
        // Filter default untuk stok keluar (status selain STATUS_STOCK / status IN (STATUS_OUT, STATUS_SIAP_KIRIM, dll))
        if (!isset($queryParams['TrnGudangJadiSearch']['status'])) {
            $queryParams['TrnGudangJadiSearch']['status'] = TrnGudangJadi::STATUS_OUT;
        }

        $dataProvider = $searchModel->search($queryParams);
        $dataProvider->sort->defaultOrder = ['updated_at' => SORT_DESC, 'id' => SORT_DESC];

        return $this->render('stock-keluar', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    private function emptyInspectingStockQuery($year, $marketingId = null)
    {
        $start = strtotime($year . '-01-01');
        $end = strtotime(((int)$year + 1) . '-01-01');
        $opnameQr = (new Query())
            ->from(['op' => TrnGudangJadiOpnamePcs::tableName()])
            ->where('op.id_trn_gudang_jadi = gj.id')
            ->andWhere(['is not', 'op.qr_code', null])
            ->andWhere(['<>', 'op.qr_code', '']);

        $query = (new Query())
            ->from(['gj' => TrnGudangJadi::tableName()])
            ->where(['gj.status' => TrnGudangJadi::STATUS_STOCK])
            ->andWhere(['gj.id_from' => [null, 0]])
            ->andWhere("COALESCE(TRIM(gj.qr_code), '') = ''")
            ->andWhere(['>=', 'gj.created_at', $start])
            ->andWhere(['<', 'gj.created_at', $end])
            ->andWhere(['not exists', $opnameQr]);

        if ($marketingId !== null) {
            $marketingWo = (new Query())
                ->select('wo.id')
                ->from(['wo' => TrnWo::tableName()])
                ->innerJoin(['mo' => TrnMo::tableName()], 'mo.id = wo.mo_id')
                ->innerJoin(['sg' => TrnScGreige::tableName()], 'sg.id = mo.sc_greige_id')
                ->innerJoin(['sc' => TrnSc::tableName()], 'sc.id = sg.sc_id')
                ->where(['sc.marketing_id' => $marketingId]);
            $query->andWhere(['gj.wo_id' => $marketingWo]);
        }

        return $query;
    }

    /**
     * Set status stok menjadi OUT dengan note keterangan baru (bisa single id atau batch array ids).
     * @return mixed
     */
    public function actionSetStockKeluar()
    {
        return $this->processStockKeluar(false);
    }

    public function actionSetOutEmptyInspecting()
    {
        return $this->processStockKeluar(true);
    }

    private function processStockKeluar($byYear)
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $request = Yii::$app->request;
            $progressToken = $request->post('progress_token');
            $progressKey = null;
            if ($progressToken !== null) {
                if (!is_string($progressToken) || !preg_match('/^[a-f0-9]{32}$/D', $progressToken)) {
                    return ['success' => false, 'message' => 'Token progress tidak valid.'];
                }
                $progressKey = ['stock-keluar-progress', Yii::$app->user->id, $byYear, $progressToken];
            }

            if ($request->post('check_progress')) {
                $progress = $progressKey !== null ? Yii::$app->cache->get($progressKey) : false;
                return ['progress' => $progress ?: null];
            }

            $ids = $request->post('ids');
            $id = $request->post('id');
            $year = $request->post('empty_inspecting_year');

            if (!$byYear && ($year !== null || $request->post('preview_empty_inspecting'))) {
                throw new \yii\web\ForbiddenHttpException('Gunakan akses Set Out ID Inspecting Kosong.');
            }
            if ($byYear && $year === null) {
                return ['success' => false, 'message' => 'Pilih tahun Created At terlebih dahulu.'];
            }

            if ($year !== null && (!is_scalar($year) || !preg_match('/^\d{4}$/D', (string)$year)
                || (int)$year < 1970 || (int)$year > (int)date('Y'))) {
                return ['success' => false, 'message' => 'Tahun Created At tidak valid.'];
            }

            $marketingId = null;
            if ($byYear) {
                $marketing = $request->post('marketing_id');
                if ($marketing !== null && $marketing !== '') {
                    $marketingId = filter_var($marketing, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($marketingId === false) {
                        return ['success' => false, 'message' => 'Marketing tidak valid.'];
                    }
                }
            }

            if ($request->post('preview_empty_inspecting')) {
                // Izinkan tab lain memakai sesi yang sama selama penghitungan stok.
                Yii::$app->session->close();
                return ['success' => true, 'total' => (int)$this->emptyInspectingStockQuery($year, $marketingId)->count()];
            }

            $limit = null;
            if ($year !== null) {
                $limit = filter_var($request->post('process_limit'), FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1, 'max_range' => 1000],
                ]);
                if ($limit === false) {
                    return ['success' => false, 'message' => 'Jumlah data yang diproses harus antara 1 dan 1000.'];
                }
            }

            $note = trim((string)$request->post('note'));
            if (empty($ids) && !empty($id)) {
                $ids = [$id];
            }

            if ($year === null && (empty($ids) || !is_array($ids))) {
                return ['success' => false, 'message' => 'Tidak ada item stok yang dipilih.'];
            }

            if (empty($note)) {
                return ['success' => false, 'message' => 'Keterangan stok keluar wajib diisi!'];
            }

            $successCount = 0;
            $progress = ['total' => null, 'processed' => 0, 'updated' => 0, 'state' => 'running'];
            $publishProgress = function () use ($progressKey, &$progress) {
                if ($progressKey !== null) {
                    Yii::$app->cache->set($progressKey, $progress, 3600);
                }
            };

            if ($progressKey !== null) {
                // Lepaskan lock session agar request polling dapat berjalan bersamaan.
                Yii::$app->session->close();
                $publishProgress();
            }

            $history = new GudangJadiActionHistory();
            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($year !== null) {
                    $query = $this->emptyInspectingStockQuery($year, $marketingId)
                        ->select('gj.id')
                        ->orderBy('gj.id')
                        ->limit($limit);
                    $command = $query->createCommand();
                    $ids = Yii::$app->db->createCommand($command->getSql() . ' FOR UPDATE', $command->params)->queryColumn();
                }

                $progress['total'] = count($ids);
                $publishProgress();
                $lastPublishedAt = microtime(true);

                foreach ($ids as $stockId) {
                    $model = $history->lockStock($stockId);
                    if ($model !== null && ($model->status === TrnGudangJadi::STATUS_STOCK || $model->status === TrnGudangJadi::STATUS_SIAP_KIRIM)) {
                        $qtyYard = (float)$model->qty;
                        $unitOpts = \common\models\ar\MstGreigeGroup::unitOptions();
                        $unitName = (!empty($model->unit) && isset($unitOpts[$model->unit])) ? strtoupper($unitOpts[$model->unit]) : 'YARD';
                        $formattedNote = 'BARANG KELUAR ' . $qtyYard . ' ' . $unitName . ': ' . $note . ' (TGL ' . date('d/m/Y') . ')';

                        if (!empty($model->note)) {
                            $model->note = $model->note . ' | ' . $formattedNote;
                        } else {
                            $model->note = $formattedNote;
                        }
                        $before = $model->status;
                        $model->status = TrnGudangJadi::STATUS_OUT;
                        $model->updated_at = time();
                        $model->updated_by = Yii::$app->user->id;

                        if ($model->save(false, ['status', 'note', 'updated_at', 'updated_by'])) {
                            $history->record($model, $before);
                            $successCount++;
                        } elseif ($year !== null) {
                            throw new \RuntimeException('Gagal mengubah status stok ID ' . $stockId);
                        }
                    }

                    $progress['processed']++;
                    if ($progressKey !== null && microtime(true) - $lastPublishedAt >= 0.5) {
                        $publishProgress();
                        $lastPublishedAt = microtime(true);
                    }
                }

                if ($successCount > 0) {
                    $history->save($byYear ? 'set-out-empty-inspecting' : 'set-stock-keluar', $note);
                    $transaction->commit();
                    $progress['updated'] = $successCount;
                    $progress['state'] = 'done';
                    $publishProgress();
                    return ['success' => true, 'message' => $successCount . ' item stok berhasil diubah menjadi Stok Keluar (OUT).', 'progress' => $progress];
                } else {
                    $transaction->rollBack();
                    $progress['state'] = 'failed';
                    $publishProgress();
                    return ['success' => false, 'message' => $year !== null
                        ? 'Tidak ada stok dengan ID Inspecting kosong pada tahun tersebut.'
                        : 'Tidak ada item stok aktif yang diproses.', 'progress' => $progress];
                }
            } catch (\Throwable $e) {
                $transaction->rollBack();
                $progress['state'] = 'failed';
                $publishProgress();
                return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage(), 'progress' => $progress];
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    /**
     * Lists all TrnGudangJadi models.
     * @return mixed
     */
    public function actionIndex()
    {
        if (Yii::$app->request->get('history') === '1') {
            $filters = ['stock'=>'', 'username'=>'', 'action'=>''];
            foreach ($filters as $key=>$default) {
                $value = Yii::$app->request->get($key);
                $filters[$key] = is_string($value) ? trim($value) : '';
            }
            $query = GudangJadiActionHistory::search($filters);
            $pages = new \yii\data\Pagination(['totalCount'=>$query->count(), 'pageSize'=>20]);
            $rows = $query->limit($pages->limit)->offset($pages->offset)->all();
            return $this->render('action-history', compact('rows', 'pages', 'filters'));
        }

        $searchModel = new TrnGudangJadiSearch(['status'=>TrnGudangJadi::STATUS_STOCK]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->sort->defaultOrder = ['id' => SORT_DESC];

        // $dataProvider->pagination->pageSize = 10;
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionMutasiExFinish(){
        if(Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $data = Yii::$app->request->post('data');
            $modelMutasi = new MutasiExFinishAlt([
                'no_referensi' => $data['ref'],
                'pemohon' => $data['pemohon'],
                'created_at' => time(),
                'created_by' => Yii::$app->user->id,
                'updated_at' => time(),
                'updated_by' => Yii::$app->user->id,
            ]);

            $history = new GudangJadiActionHistory();
            $transaction = Yii::$app->db->beginTransaction();
            try {
                if(!$flag = $modelMutasi->save(false)){
                    throw new HttpException(500, 'Gagal, coba lagi. (1)');
                }

                foreach ($data['ids'] as $id) {
                    $gdJadi = $history->lockStock($id);
                    if (!$gdJadi || $gdJadi->status !== TrnGudangJadi::STATUS_STOCK) {
                        throw new HttpException(409, 'Hanya item berstatus Stock yang bisa dimutasi.');
                    }
                    $gdJadi->status = TrnGudangJadi::STATUS_MUTASI_EF;
                    if (!$gdJadi->save(false, ['status'])) {
                        throw new HttpException(500, 'Gagal menyimpan mutasi.');
                    }
                    $history->record($gdJadi, TrnGudangJadi::STATUS_STOCK);

                    $modelItem = new MutasiExFinishAltItem([
                        'mutasi_id' => $modelMutasi->id,
                        'gudang_jadi_id' => $id,
                        'grade' => $gdJadi->grade,
                        'qty' => $gdJadi->qty,
                    ]);
                    if(!$flag = $modelItem->save(false)){
                        throw new HttpException(500, 'Gagal, coba lagi. (3)');
                    }
                }

                if($flag){
                    $history->save('mutasi-ex-finish', implode(' · ', array_filter([$data['ref'] ?? '', $data['pemohon'] ?? '', $data['note'] ?? ''])));
                    $transaction->commit();
                    return true;
                }
            }catch (\Throwable $t){
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                throw $t;
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    public function actionMutasiProcessing(){
        $request = Yii::$app->request;
        if($request->isPost) {
            $ids = $request->post('ids');
            $data = $request->post('data');

            if (empty($ids) && empty($data['ids'])) {
                Yii::$app->session->setFlash('error', 'Pilih item yang ingin dimutasi.');
                return $this->redirect(['index']);
            }

            if (!empty($ids) && empty($data)) {
                // Initial POST from index page, show the form
                $models = TrnGudangJadi::find()->where(['id' => $ids])->all();
                return $this->render('mutasi-processing', [
                    'models' => $models,
                    'ids' => $ids
                ]);
            }

            // Form submitted
            if (empty($data['ref']) || empty($data['pemohon'])) {
                Yii::$app->session->setFlash('error', 'No. Referensi dan Pemohon wajib diisi.');
                // Re-render form with models
                $models = TrnGudangJadi::find()->where(['id' => $data['ids']])->all();
                return $this->render('mutasi-processing', [
                    'models' => $models,
                    'ids' => $data['ids']
                ]);
            }

            $history = new GudangJadiActionHistory();
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = true;
                foreach ($data['ids'] as $id) {
                    $gdJadi = $history->lockStock($id);
                    if($gdJadi !== null){
                        if($gdJadi->status !== TrnGudangJadi::STATUS_STOCK){
                            Yii::$app->session->setFlash('error', 'Hanya item dengan status Stock yang bisa dimutasi.');
                            $transaction->rollBack();
                            return $this->redirect(['index']);
                        }
                        
                        $gdJadi->status = TrnGudangJadi::STATUS_MUTASI_PROCESSING;
                        if(!$gdJadi->save(false, ['status'])){
                            $flag = false;
                            break;
                        }

                        $history->record($gdJadi, TrnGudangJadi::STATUS_STOCK);
                        $stockGreige = new TrnStockGreige([
                            'greige_id' => $gdJadi->wo->greige_id,
                            'greige_group_id' => $gdJadi->wo->greige->group_id,
                            'asal_greige' => TrnStockGreige::ASAL_GREIGE_MUTASI,
                            'no_lapak' => '-',
                            'grade' => $gdJadi->grade,
                            'lot_lusi' => $gdJadi->getNoLot(),
                            'lot_pakan' => '-',
                            'no_set_lusi' => '-',
                            'panjang_m' => $gdJadi->qty,
                            'status_tsd' => TrnStockGreige::STATUS_TSD_NORMAL,
                            'no_document' => $data['ref'],
                            'pengirim' => $data['pemohon'],
                            'mengetahui' => '-',
                            'note' => $data['note'],
                            'status' => TrnStockGreige::STATUS_VALID,
                            'date' => date('Y-m-d'),
                            'jenis_gudang' => TrnStockGreige::JG_MUTASI_GD_JADI,
                            'nomor_wo' => $gdJadi->wo->no,
                            'color' => $gdJadi->color
                        ]);

                        if(!$stockGreige->save()){
                            $flag = false;
                            $errors = implode(', ', \yii\helpers\ArrayHelper::getColumn($stockGreige->getErrors(), 0));
                            Yii::$app->session->setFlash('error', 'Gagal membuat Stock Greige: ' . $errors);
                            $transaction->rollBack();
                            return $this->redirect(['index']);
                        }
                    }
                }

                if($flag){
                    $history->save('mutasi-processing', implode(' · ', array_filter([$data['ref'] ?? '', $data['pemohon'] ?? '', $data['note'] ?? ''])));
                    $transaction->commit();
                    Yii::$app->session->setFlash('success', 'Mutasi Ke Processing Berhasil.');
                    
                    $models = TrnGudangJadi::find()->where(['id' => $data['ids']])->all();
                    return $this->render('mutasi-processing', [
                        'models' => $models,
                        'ids' => $data['ids'],
                        'isSuccess' => true,
                        'postedData' => $data
                    ]);
                } else {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', 'Gagal memproses mutasi, coba lagi.');
                    return $this->redirect(['index']);
                }
            } catch (\Throwable $t){
                $transaction->rollBack();
                throw $t;
            }
        }

        // If GET request, redirect back to index
        Yii::$app->session->setFlash('warning', 'Akses tidak valid. Harap pilih item dari Stock terlebih dahulu.');
        return $this->redirect(['index']);
    }

    public function actionSetSiapKirim($type = 1){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $datas = Yii::$app->request->post('formData');
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = false;
                $siapKirimType = ((int)$type === TrnGudangJadi::SIAP_KIRIM_TYPE_2)
                    ? TrnGudangJadi::SIAP_KIRIM_TYPE_2
                    : TrnGudangJadi::SIAP_KIRIM_TYPE_1;
                $siapKirimBy = Yii::$app->user->id;
                $getCust = [];
                foreach ($datas as $data) {
                    $stock = TrnGudangJadi::findOne($data);
                    if($stock->status != TrnGudangJadi::STATUS_STOCK){
                        $transaction->rollBack();
                        throw new NotAcceptableHttpException('salah satu stock statusnya tidak valid.');
                    }

                    $stock->status = TrnGudangJadi::STATUS_SIAP_KIRIM;
                    $stock->siap_kirim_type = $siapKirimType;
                    $stock->siap_kirim_by = $siapKirimBy;
                    if(!$flag = $stock->save(false, ['status', 'siap_kirim_type', 'siap_kirim_by'])){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi.');
                    }

                    $getCust[$stock->wo->sc->cust->id] = [
                        'cust_id' => $stock->wo->sc->cust->id,
                        'cust_name' => $stock->wo->sc->cust->name
                    ];
                }

                if($flag){
                    $header = [
                        "Content-Type:application/json",
                        "Authorization: key=AAAA7rHxAxw:APA91bEX6eI2Oj-oWsOGCRqmshQip-FT2TOr9n2L0X0U-ExYRalg_ZgtVcw1sEotmZkapjJ4dkeumVNGMGCiCfElhIPrntoAMTdt_ypn2HOXQPaciaP10nPNqVDlzqL-HbfsUVUvOJFA"
                    ];

                    foreach ($getCust as $gC) {
                        $arr = [
                            "to" => "/topics/all",
                            "notification"    => [
                                "title"         => "Pemberitahuan",
                                "message"       => "Picking List",
                                "body"          => "Picking List",
                                "id"            => $gC['cust_id'],
                                "name_customer"  => $gC['cust_name'],
                                'vibrate'       => 1,
                                'sound'         => 1,
                                "click_action"  => "OPEN_ACTIVITY"
                            ],
                            "data"  => [
                                "title"     => "Pemberitahuan",
                                "message"   => "Picking List",
                                "id"        => $gC['cust_id'],
                                "name_customer"  => $gC['cust_name'],
                                'vibrate'   => 1,
                                'sound'     => 1
                            ]
                        ];

                        $fcm = json_encode($arr);

                        $curl = curl_init();

                        curl_setopt_array($curl, array(
                            CURLOPT_URL => "https://fcm.googleapis.com/fcm/send",
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_SSL_VERIFYPEER => false,
                            CURLOPT_ENCODING => "",
                            CURLOPT_MAXREDIRS => 10,
                            CURLOPT_TIMEOUT => 30,
                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            CURLOPT_CUSTOMREQUEST => "POST",
                            CURLOPT_POSTFIELDS => $fcm,
                            CURLOPT_HTTPHEADER =>$header,
                        ));

                        $response = curl_exec($curl);
                        if ($response === false) {
                            throw new NotAcceptableHttpException("Gagal mengirim notifikasi");
                        }
                        // $err = curl_error($curl);
                        // curl_close($curl);
                        // $data_curl = json_decode($response,true);
                    }

                    $transaction->commit();
                    return true;
                }
            }catch (\Throwable $t){
                $transaction->rollBack();
                throw $t;
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    public function actionPindahGudang(){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $postData = Yii::$app->request->post();

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = false;

                foreach ($postData['ids'] as $data) {
                    $stock = TrnGudangJadi::findOne($data);
                    if($stock->status != TrnGudangJadi::STATUS_STOCK){
                        $transaction->rollBack();
                        throw new NotAcceptableHttpException('Status setiap item harus "STOCK". Salah satu item statusnya tidak valid.');
                    }

                    $stock->jenis_gudang = $postData['jenis_gudang'];
                    if(!$flag = $stock->save(false, ['jenis_gudang'])){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi.');
                    }
                }

                if($flag){
                    $transaction->commit();
                    return true;
                }
            }catch (\Throwable $t){
                $transaction->rollBack();
                throw $t;
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    public function actionSetStock(){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $datas = Yii::$app->request->post('formData');

            $history = new GudangJadiActionHistory();
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = false;
                foreach ($datas as $data) {
                    $stock = $history->lockStock($data);
                    if(!$stock || $stock->status != TrnGudangJadi::STATUS_SIAP_KIRIM){
                        throw new NotAcceptableHttpException('Semua item harus berstatus Siap Kirim sebelum dikembalikan ke Stock.');
                    }

                    $stock->status = TrnGudangJadi::STATUS_STOCK;
                    $stock->siap_kirim_type = null;
                    $stock->siap_kirim_by = null;
                    if(!$flag = $stock->save(false, ['status', 'siap_kirim_type', 'siap_kirim_by'])){
                        throw new HttpException(500, 'Gagal memproses, coba lagi.');
                    }
                    $history->record($stock, TrnGudangJadi::STATUS_SIAP_KIRIM);
                }

                if($flag){
                    $history->save('set-stock');
                    $transaction->commit();
                    return true;
                }
            }catch (\Throwable $t){
                if ($transaction->isActive) {
                    $transaction->rollBack();
                }
                throw $t;
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    /**
     * Displays a single TrnGudangJadi model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new TrnGudangJadi model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    /*public function actionCreate()
    {
        $model = new TrnGudangJadi();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }*/

    /**
     * Updates an existing TrnGudangJadi model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    /*public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }*/

    /**
     * Deletes an existing TrnGudangJadi model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    /*public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }*/

    /**
     * Finds the TrnGudangJadi model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return TrnGudangJadi the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrnGudangJadi::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    // bagussona
    public function actionQr($id, $param1, $param2, $param3)
    {
        $model = $this->findModel($id);
        $is_design_or_atikel = NULL;
        $no_lot = NULL;
        $getWidth = $model->wo && $model->wo->scGreige && $model->wo->scGreige->lebar_kain ? TrnScGreige::lebarKainOptions()[$model->wo->scGreige->lebar_kain] : '-';
        $query_builder = new Query;
        $grade_alias = $query_builder->select('*')->from('wms_grade')->where(['=', 'grade_from', $model->grade])->one();
        // $getGrade = $model->gradeName ? $model->gradeName : '-';
        $getGrade = $grade_alias['grade_to'];

        $roundUp = true;
        if($param3 == 0){
            $roundUp = false;
        }
        if($roundUp){
            $getMeter = round($model->qty * 0.9144, 1);
        }else{
            $getMeter = round($model->qty * 0.9144, 2);
        }
        $getTableData = null;
        if (!empty($model->source_ref)) {
            $getTableData = (new \yii\db\Query())->from(TrnInspecting::tableName())
                ->select('*')
                ->where(['no' => $model->source_ref])
                ->one();
            if (!$getTableData) {
                $getTableData = (new \yii\db\Query())->from(InspectingMklBj::tableName())
                    ->select('*')
                    ->where(['no' => $model->source_ref])
                    ->one();
            }
        }

        if ($getTableData) {
            $k3l_code = !empty($getTableData['k3l_code']) ? $getTableData['k3l_code'] : '-';

            if (array_key_exists('jenis_process', $getTableData)) {
                if ($getTableData['jenis_process'] == 1) { // 1 == dyeing
                    $is_design_or_atikel = ($model->wo && $model->wo->mo) ? $model->wo->mo->article : '-';
                } else { // 2 == printing && 3 == pfp
                    $articleIsNotNull = ($model->wo && $model->wo->mo && $model->wo->mo->article) ? '/' : '';
                    $is_design_or_atikel = ($model->wo && $model->wo->mo) ? ($model->wo->mo->article . $articleIsNotNull . $model->wo->mo->design) : '-';
                }
            } else {
                if (isset($getTableData['jenis']) && $getTableData['jenis'] == 1) { // 1 == dyeing
                    $is_design_or_atikel = ($model->wo && $model->wo->mo) ? $model->wo->mo->article : '-';
                } else {
                    $articleIsNotNull = ($model->wo && $model->wo->mo && $model->wo->mo->article) ? '/' : '';
                    $is_design_or_atikel = ($model->wo && $model->wo->mo) ? ($model->wo->mo->article . $articleIsNotNull . $model->wo->mo->design) : '-';
                }
            }

            $rawLot = $getTableData['no_lot'] ?? '-';
            if ($rawLot != '-' && !empty($rawLot)) {
                if ($model->no_urut) {
                    $no_lot = $rawLot . '/' . $model->no_urut;
                } elseif ($model->no && strpos($model->no, '/') === false && strpos($rawLot, '/') === false) {
                    $no_lot = $rawLot . '/' . $model->no;
                } else {
                    $no_lot = $rawLot;
                }
            } else {
                $no_lot = '-';
            }
        } else {
            $k3l_code = ($model->wo && $model->wo->mo && !empty($model->wo->mo->k3l_code)) ? $model->wo->mo->k3l_code : '-';
            if ($model->wo && $model->wo->mo && $model->wo->mo->process == 1) { // 1 == dyeing
                $is_design_or_atikel = $model->wo->mo->article;
            } else {
                $articleIsNotNull = ($model->wo && $model->wo->mo && $model->wo->mo->article) ? '/' : '';
                $is_design_or_atikel = ($model->wo && $model->wo->mo) ? ($model->wo->mo->article . $articleIsNotNull . $model->wo->mo->design) : '-';
            }
            $no_lot = $model->getNoLot();
            if ($no_lot != '-' && $model->no_urut && strpos($no_lot, '/') === false) {
                $no_lot = $no_lot . '/' . $model->no_urut;
            }
        }

        $qrCode = $model->qr_code;
        if (empty($qrCode)) {
            if ($model->id_from && $model->trans_from == 'INS' && $getTableData) {
                $qrCode = 'INS-' . ($getTableData['id'] ?? '') . '-' . $model->id_from;
            } elseif ($model->id_from && $model->trans_from == 'MKL' && $getTableData) {
                $qrCode = 'MKL-' . ($getTableData['id'] ?? '') . '-' . $model->id_from;
            } else {
                $qrCode = 'STK-' . $model->id;
            }
        }

        $resolvedColor = TrnGudangJadiOpnamePcs::resolveColorForGudangJadi(
            $model->color,
            $model->source_ref,
            $model->wo_id,
            $model->trans_from,
            $model->id_from,
            $qrCode
        );

        $data = [];
        $data['qr_code'] = $qrCode;
        $data['no_wo'] = $model->wo ? $model->wo->no : '-';
        $data['k3l_code'] = $k3l_code;
        $data['color'] = $resolvedColor;
        $data['is_design_or_artikel'] = $is_design_or_atikel ?: '-';
        $data['length'] = str_replace(' ', '', $model->qty.' '.($model->unit == 1 ? 'YDS / '.$getMeter.' M' : ($model->unit == 2 ? 'M' : 'KG')));
        $data['no_lot'] = $no_lot ?: '-';
        $data['qty_count'] = 0;
        $data['grade'] = $getWidth.'"/'.$getGrade;
        $data['jenis_gudang'] = $model->jenis_gudang;
        $data['param1'] = $param1;
        $data['param2'] = $param2;

        // $production = $model->jenis_gudang == 2 ? '-' : 'MADE IN INDONESIA';

        $production = $param1 == 1 ? 'MADE IN INDONESIA' : '';
        $regisk3l = $param2 == 1 ? 'REGISTRASI K3L!'.$data['k3l_code'] : '';

        $qr_code_desc = $regisk3l.
                        '!'.$data['no_wo'].
                        '!'.$data['is_design_or_artikel'].
                        '!'.$data['color'].
                        '!'.$data['no_lot'].
                        '!'.$data['length'].
                        '!'.$data['grade'].
                        // '!'.$data['motif_greige'].
                        '!'.$production;
        $data['qr_code_desc'] = $qr_code_desc;

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $query = $this->findModel($id);
            $query['qr_code'] = $query->qr_code ? $query->qr_code : 'STK-'.$model->id;
            $query['qr_code_desc'] = $qr_code_desc;
            $query['qr_print_at'] = date('Y-m-d H:i:s');
            $query->save();
            $transaction->commit();
        }catch (\Throwable $t){
            $transaction->rollBack();
            throw $t;
        }

        // $data['qty_count'] = strlen($model['qty_count']) == 1 ? '00'.$model['qty_count'] : (strlen($model['qty_count']) == 2 ? '0'.$model['qty_count'] : $model['qty_count']);
        $content = $this->renderPartial('qr', ['model' => $data]);
        // setup kartik\mpdf\Pdf component
        $pdf = new Pdf([
            'mode' => Pdf::MODE_BLANK,
            'format' => [100,50], //THERMAL 100mm x 50mm
            'orientation' => Pdf::ORIENT_PORTRAIT,
            'destination' => Pdf::DEST_BROWSER,
            'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
            'cssInline' => '
                table {
                    width: 100%;
                    font-size:10px;
                    border-spacing: 0;
                    letter-spacing: 0px;
                } 
                th, td {
                    padding: 0.1em 0em;
                    vertical-align: top;
                }
                table.bordered th, table.bordered td, td.bordered, th.bordered {
                    border: 0.1px solid black;
                    padding: 0.1em 0.1em;
                    vertical-align: middle;
                }
            ',
            'methods' => [
                'SetTitle'=>$data['qr_code'],
            ],
            // 'options' => [
            //     'setAutoTopMargin' => 'stretch'
            // ],
            // 'marginHeader' => 0,
            // 'marginFooter' => 0,
            'marginTop' => 0,
            'marginRight' => 0,
            'marginBottom' => 0,
            'marginLeft' => 0,
            'content' => $content,
        ]);

        return $pdf->render();
    }

    public function actionPrintLabel($locs_code)
    {
        $model = (new \yii\db\Query())->from(TrnGudangJadi::tableName())
            ->select([
                'trn_gudang_jadi.id tgj_id',
                'trn_gudang_jadi.wo_id',
                'trn_gudang_jadi.source',
                'trn_gudang_jadi.source_ref',
                'trn_gudang_jadi.unit',
                'trn_gudang_jadi.qty',
                'trn_gudang_jadi.grade',
                'trn_gudang_jadi.locs_code',
                'trn_wo.no tw_no_wo',
                'trn_wo.id tw_id',
                'trn_mo.id tm_id',
                'trn_mo.article tm_article',
                'trn_mo.design tm_design',
                'trn_mo.process tm_process',
            ])->leftJoin('trn_wo', 'trn_gudang_jadi.wo_id = trn_wo.id')->leftJoin('trn_mo', 'trn_wo.mo_id = trn_mo.id')
            ->where(['locs_code'=>$locs_code])->all();

        $arr = [];
        foreach ($model as $m) {
            if ($m['source'] == 1) { //1 == SOURCE_PACKING
                $getTableData = (new \yii\db\Query())->from(TrnInspecting::tableName())
                    ->select('jenis_process')
                    ->where(['no'=>$m['source_ref']])
                    ->one();
                if (!$getTableData) {
                    $getTableData = (new \yii\db\Query())->from(InspectingMklBj::tableName())
                        ->select('jenis')
                        ->where(['no'=>$m['source_ref']])
                        ->one();
                }

                if (array_key_exists('jenis_process', $getTableData)) {
                    if ($getTableData['jenis_process'] == 1) { //1 == dyeing
                        $is_design_or_atikel = $m['tm_article'];
                    } else { //2 == printing && //3 == pfp
                        $articleIsNotNull = $m['tm_article'] ? '/' : '';
                        $is_design_or_atikel = $m['tm_article'].$articleIsNotNull.$m['tm_design'];
                    }
                } else {
                    if ($getTableData['jenis'] == 1) { //1 == dyeing
                        $is_design_or_atikel = $m['tm_article'];
                    } else { //2 == printing && //3 == pfp
                        $articleIsNotNull = $m['tm_article'] ? '/' : '';
                        $is_design_or_atikel = $m['tm_article'].$articleIsNotNull.$m['tm_design'];
                    }
                }
            } else {
                if ($m['tm_process'] == 1) { //1 == dyeing
                    $is_design_or_atikel = $m['tm_article'];
                } else { //2 == printing && //3 == pfp
                    $articleIsNotNull = $m['tm_article'] ? '/' : '';
                    $is_design_or_atikel = $m['tm_article'].$articleIsNotNull.$m['tm_design'];
                }
            }

            $arr[] = [
                'id' => mt_rand(1000,10000),
                'no_wo' => $m['tw_no_wo'],
                'locs_code' => $m['locs_code'],
                'nama_barang' => $is_design_or_atikel,
                'qty' => $m['qty'],
                'grade' => TrnStockGreige::gradeOptions()[$m['grade']],
                'unit' => MstGreigeGroup::unitOptions()[$m['unit']],
            ];
        }

        return $this->render('print-label', [
            'model' => $arr,
            'header' => [
                'location' => $locs_code
            ]
        ]);
    }

    public function actionSaveLocation()
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $id = Yii::$app->request->post('id');
            $locs_code = Yii::$app->request->post('locs_code');

            if (empty($id) || empty($locs_code)) {
                throw new HttpException(400, 'Parameter tidak lengkap.');
            }

            $model = TrnGudangJadi::findOne($id);
            if ($model === null) {
                throw new NotFoundHttpException('Data tidak ditemukan.');
            }

            // Validate that the location is active in wms_locs_sub
            $locExists = (new \yii\db\Query())
                ->from('wms_locs_sub')
                ->where(['locs_code' => $locs_code, 'locs_active' => 'Y'])
                ->exists();

            if (!$locExists) {
                throw new HttpException(422, 'Lokasi tidak valid atau tidak aktif.');
            }

            $model->locs_code = $locs_code;
            if ($model->save(false, ['locs_code'])) {
                return ['success' => true, 'message' => 'Lokasi berhasil disimpan.'];
            } else {
                throw new HttpException(500, 'Gagal menyimpan lokasi.');
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    /**
     * Move location for selected TrnGudangJadi items and record to WMS Move Location
     * @return array
     */
    public function actionMoveLocation()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $ids = Yii::$app->request->post('ids');
        $targetLocsCode = trim((string)Yii::$app->request->post('target_locs_code'));

        if (empty($ids) || !is_array($ids) || empty($targetLocsCode)) {
            return ['success' => false, 'message' => 'Pilih data yang akan dipindahkan dan tentukan lokasi tujuan.'];
        }

        $targetLocModel = MstSubLocation::findOne(['locs_code' => $targetLocsCode]);
        if (!$targetLocModel) {
            return ['success' => false, 'message' => "Lokasi tujuan '{$targetLocsCode}' tidak valid atau tidak terdaftar di master lokasi."];
        }

        $models = TrnGudangJadi::find()->where(['id' => $ids])->all();
        if (empty($models)) {
            return ['success' => false, 'message' => 'Data stock tidak ditemukan.'];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $moveCode = WmsMoveLocationMstr::generateMoveCode();
            $fromLocations = [];
            foreach ($models as $model) {
                $c = trim((string)$model->locs_code);
                if (!empty($c) && $c !== '-') {
                    $fromLocations[] = $c;
                }
            }
            $fromLocations = array_values(array_unique($fromLocations));
            
            // Validasi foreign key: kolom move_locs_code_from merujuk ke wms_locs_sub.locs_code
            $fromLocCode = null;
            if (count($fromLocations) === 1) {
                $checkLoc = MstSubLocation::findOne(['locs_code' => $fromLocations[0]]);
                if ($checkLoc) {
                    $fromLocCode = $checkLoc->locs_code;
                }
            }

            // Insert Master
            $moveMstr = new WmsMoveLocationMstr();
            $moveMstr->move_code = $moveCode;
            $moveMstr->move_date = date('Y-m-d');
            $moveMstr->move_create_at = date('Y-m-d H:i:s');
            $moveMstr->move_create_by = (Yii::$app->user && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;
            $moveMstr->move_count = count($models);
            $moveMstr->move_locs_code_from = $fromLocCode;
            $moveMstr->move_locs_code_to = $targetLocModel->locs_code;

            if (!$moveMstr->save(false)) {
                throw new \Exception('Gagal menyimpan master perpindahan lokasi.');
            }

            $userId = (Yii::$app->user && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;
            $now = time();

            foreach ($models as $m) {
                // Insert Detail
                $moveDtl = new WmsMoveLocationDtl();
                $moveDtl->moved_move_code = $moveCode;
                $moveDtl->moved_id_stok = $m->id;
                if (!$moveDtl->save(false)) {
                    throw new \Exception('Gagal menyimpan detail perpindahan lokasi.');
                }

                // Update locs_code in trn_gudang_jadi
                $m->locs_code = $targetLocsCode;
                $m->updated_at = $now;
                $m->updated_by = $userId;
                $m->save(false, ['locs_code', 'updated_at', 'updated_by']);

                // If also present in opname pcs, update opname pcs locs_code too
                TrnGudangJadiOpnamePcs::updateAll(
                    [
                        'locs_code' => $targetLocsCode,
                        'updated_at' => $now,
                        'updated_by' => $userId,
                    ],
                    ['id_trn_gudang_jadi' => $m->id]
                );
            }

            $transaction->commit();

            return [
                'success' => true,
                'message' => 'Berhasil memindahkan ' . count($models) . " item ke lokasi {$targetLocsCode} (No. Move: {$moveCode})."
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memindahkan lokasi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Preview / Cek perbandingan data fisik Gudang Jadi vs Stok Opname per Rak (bisa satu atau banyak rak).
     * @return array
     */
    public function actionCheckSyncRak($locs_codes = null)
    {
        if (Yii::$app->response instanceof Response) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }

        if (empty($locs_codes)) {
            $locs_codes = Yii::$app->request->get('locs_codes', Yii::$app->request->post('locs_codes'));
        }
        if (empty($locs_codes)) {
            $locs_codes = Yii::$app->request->get('locs_code', Yii::$app->request->post('locs_code'));
        }

        if (empty($locs_codes)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 rak terlebih dahulu.'];
        }

        if (!is_array($locs_codes)) {
            $locs_codes = array_map('trim', explode(',', (string)$locs_codes));
        }
        $locs_codes = array_values(array_filter(array_map('trim', $locs_codes)));

        if (empty($locs_codes)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 rak terlebih dahulu.'];
        }

        // 1. Ambil data TrnGudangJadi aktif di semua rak terpilih
        $gjRows = TrnGudangJadi::find()
            ->select(['id', 'locs_code', 'qty', 'qr_code', 'trans_from', 'id_from'])
            ->where(['in', 'locs_code', $locs_codes])
            ->andWhere(['status' => TrnGudangJadi::STATUS_STOCK])
            ->asArray()
            ->all();

        $totalGjCount = count($gjRows);
        $totalGjQty = 0;
        foreach ($gjRows as $gj) {
            $totalGjQty += (float)$gj['qty'];
        }

        // 2. Ambil data Stok Opname Pcs di semua rak terpilih (status bukan OUT)
        $opnameRows = TrnGudangJadiOpnamePcs::find()
            ->select(['id', 'locs_code', 'id_trn_gudang_jadi', 'qr_code', 'qr_code_desc', 'qty'])
            ->where(['in', 'locs_code', $locs_codes])
            ->andWhere(['!=', 'status', TrnGudangJadiOpnamePcs::STATUS_OUT])
            ->asArray()
            ->all();

        $totalOpnameCount = count($opnameRows);
        $totalOpnameQty = 0;

        // Bangun lookup index dari data opname (1 Opname hanya boleh di-match ke 1 Gudang Jadi)
        $opByGjId = [];
        $opByQr = [];
        $opByFrom = [];

        foreach ($opnameRows as $op) {
            $opId = (int)$op['id'];
            $totalOpnameQty += (float)$op['qty'];

            if (!empty($op['id_trn_gudang_jadi'])) {
                $opByGjId[(int)$op['id_trn_gudang_jadi']][] = $opId;
            }
            if (!empty($op['qr_code'])) {
                $opByQr[strtoupper(trim($op['qr_code']))][] = $opId;
            }

            $parsed = TrnGudangJadiOpnamePcs::parseQrData($op['qr_code'], $op['qr_code_desc']);
            if (!empty($parsed['item_id']) && !empty($parsed['ins_type'])) {
                $opByFrom[$parsed['ins_type'] . '_' . $parsed['item_id']][] = $opId;
            }
        }

        // 3. Pencocokan 1-to-1 (Strict 1-to-1 matching)
        $usedOpIds = [];
        $matchedGjPairs = [];

        // Pass 1: Match by exact id_trn_gudang_jadi
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($opByGjId[$gjId])) {
                foreach ($opByGjId[$gjId] as $opId) {
                    if (!isset($usedOpIds[$opId])) {
                        $usedOpIds[$opId] = $gjId;
                        $matchedGjPairs[$gjId] = $opId;
                        break;
                    }
                }
            }
        }

        // Pass 2: Match by qr_code for remaining unlinked GJ
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($matchedGjPairs[$gjId])) continue;

            if (!empty($gj['qr_code'])) {
                $qrKey = strtoupper(trim($gj['qr_code']));
                if (isset($opByQr[$qrKey])) {
                    foreach ($opByQr[$qrKey] as $opId) {
                        if (!isset($usedOpIds[$opId])) {
                            $usedOpIds[$opId] = $gjId;
                            $matchedGjPairs[$gjId] = $opId;
                            break;
                        }
                    }
                }
            }
        }

        // Pass 3: Match by trans_from & id_from for remaining unlinked GJ
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($matchedGjPairs[$gjId])) continue;

            if (!empty($gj['trans_from']) && !empty($gj['id_from'])) {
                $fromKey = $gj['trans_from'] . '_' . $gj['id_from'];
                if (isset($opByFrom[$fromKey])) {
                    foreach ($opByFrom[$fromKey] as $opId) {
                        if (!isset($usedOpIds[$opId])) {
                            $usedOpIds[$opId] = $gjId;
                            $matchedGjPairs[$gjId] = $opId;
                            break;
                        }
                    }
                }
            }
        }

        // 4. Hitung Cocok vs Tidak Cocok
        $matchedCount = 0;
        $matchedQty = 0;
        $unmatchedCount = 0;
        $unmatchedQty = 0;

        // Breakdown per rak
        $rakBreakdown = [];
        foreach ($locs_codes as $rc) {
            $rakBreakdown[$rc] = [
                'locs_code' => $rc,
                'gj_count' => 0,
                'gj_qty' => 0,
                'op_count' => 0,
                'op_qty' => 0,
                'matched_count' => 0,
                'unmatched_count' => 0,
            ];
        }

        foreach ($opnameRows as $op) {
            $rc = $op['locs_code'];
            if (isset($rakBreakdown[$rc])) {
                $rakBreakdown[$rc]['op_count']++;
                $rakBreakdown[$rc]['op_qty'] += (float)$op['qty'];
            }
        }

        foreach ($gjRows as $gj) {
            $rc = $gj['locs_code'];
            $gjId = (int)$gj['id'];

            if (isset($rakBreakdown[$rc])) {
                $rakBreakdown[$rc]['gj_count']++;
                $rakBreakdown[$rc]['gj_qty'] += (float)$gj['qty'];
            }

            if (isset($matchedGjPairs[$gjId])) {
                $matchedCount++;
                $matchedQty += (float)$gj['qty'];
                if (isset($rakBreakdown[$rc])) {
                    $rakBreakdown[$rc]['matched_count']++;
                }
            } else {
                $unmatchedCount++;
                $unmatchedQty += (float)$gj['qty'];
                if (isset($rakBreakdown[$rc])) {
                    $rakBreakdown[$rc]['unmatched_count']++;
                }
            }
        }

        $locsTitle = count($locs_codes) === 1 
            ? 'Rak ' . $locs_codes[0] 
            : count($locs_codes) . ' Rak Terpilih (' . implode(', ', array_slice($locs_codes, 0, 5)) . (count($locs_codes) > 5 ? ', ...' : '') . ')';

        return [
            'success' => true,
            'locs_codes' => $locs_codes,
            'locs_title' => $locsTitle,
            'total_rak' => count($locs_codes),
            'total_gj' => $totalGjCount,
            'total_gj_qty' => Yii::$app->formatter->asDecimal($totalGjQty),
            'total_opname' => $totalOpnameCount,
            'total_opname_qty' => Yii::$app->formatter->asDecimal($totalOpnameQty),
            'matched_count' => $matchedCount,
            'matched_qty' => Yii::$app->formatter->asDecimal($matchedQty),
            'unmatched_count' => $unmatchedCount,
            'unmatched_qty' => Yii::$app->formatter->asDecimal($unmatchedQty),
            'breakdown' => array_values($rakBreakdown),
        ];
    }

    /**
     * Eksekusi sinkronisasi status rak: mengubah status item Gudang Jadi yang tidak ditemukan di Opname menjadi OUT.
     * @return array
     */
    public function actionSyncRakOpname()
    {
        if (Yii::$app->response instanceof Response) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }

        $locs_codes = Yii::$app->request->post('locs_codes', Yii::$app->request->post('locs_code'));
        $customNote = trim((string)Yii::$app->request->post('note'));

        if (empty($locs_codes)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 kode rak terlebih dahulu.'];
        }

        if (!is_array($locs_codes)) {
            $locs_codes = array_map('trim', explode(',', (string)$locs_codes));
        }
        $locs_codes = array_values(array_filter(array_map('trim', $locs_codes)));

        if (empty($locs_codes)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 kode rak terlebih dahulu.'];
        }

        // 1. Ambil data TrnGudangJadi aktif di semua rak ini
        $gjRows = TrnGudangJadi::find()
            ->select(['id', 'locs_code', 'qty', 'qr_code', 'trans_from', 'id_from'])
            ->where(['in', 'locs_code', $locs_codes])
            ->andWhere(['status' => TrnGudangJadi::STATUS_STOCK])
            ->asArray()
            ->all();

        if (empty($gjRows)) {
            return ['success' => false, 'message' => "Tidak ada data stock aktif di rak terpilih."];
        }

        // 2. Ambil data Stok Opname Pcs di rak ini (status bukan OUT)
        $opnameRows = TrnGudangJadiOpnamePcs::find()
            ->select(['id', 'locs_code', 'id_trn_gudang_jadi', 'qr_code', 'qr_code_desc'])
            ->where(['in', 'locs_code', $locs_codes])
            ->andWhere(['!=', 'status', TrnGudangJadiOpnamePcs::STATUS_OUT])
            ->asArray()
            ->all();

        // Bangun lookup index dari data opname
        $opByGjId = [];
        $opByQr = [];
        $opByFrom = [];

        foreach ($opnameRows as $op) {
            $opId = (int)$op['id'];

            if (!empty($op['id_trn_gudang_jadi'])) {
                $opByGjId[(int)$op['id_trn_gudang_jadi']][] = $opId;
            }
            if (!empty($op['qr_code'])) {
                $opByQr[strtoupper(trim($op['qr_code']))][] = $opId;
            }

            $parsed = TrnGudangJadiOpnamePcs::parseQrData($op['qr_code'], $op['qr_code_desc']);
            if (!empty($parsed['item_id']) && !empty($parsed['ins_type'])) {
                $opByFrom[$parsed['ins_type'] . '_' . $parsed['item_id']][] = $opId;
            }
        }

        // 3. Pencocokan 1-to-1 (Strict 1-to-1 matching)
        $usedOpIds = [];
        $matchedGjPairs = []; // [gjId => opId]
        $matchedOpPairs = []; // [opId => gjId]

        // Pass 1: Match by exact id_trn_gudang_jadi
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($opByGjId[$gjId])) {
                foreach ($opByGjId[$gjId] as $opId) {
                    if (!isset($usedOpIds[$opId])) {
                        $usedOpIds[$opId] = $gjId;
                        $matchedGjPairs[$gjId] = $opId;
                        $matchedOpPairs[$opId] = $gjId;
                        break;
                    }
                }
            }
        }

        // Pass 2: Match by qr_code for remaining unlinked GJ
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($matchedGjPairs[$gjId])) continue;

            if (!empty($gj['qr_code'])) {
                $qrKey = strtoupper(trim($gj['qr_code']));
                if (isset($opByQr[$qrKey])) {
                    foreach ($opByQr[$qrKey] as $opId) {
                        if (!isset($usedOpIds[$opId])) {
                            $usedOpIds[$opId] = $gjId;
                            $matchedGjPairs[$gjId] = $opId;
                            $matchedOpPairs[$opId] = $gjId;
                            break;
                        }
                    }
                }
            }
        }

        // Pass 3: Match by trans_from & id_from for remaining unlinked GJ
        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (isset($matchedGjPairs[$gjId])) continue;

            if (!empty($gj['trans_from']) && !empty($gj['id_from'])) {
                $fromKey = $gj['trans_from'] . '_' . $gj['id_from'];
                if (isset($opByFrom[$fromKey])) {
                    foreach ($opByFrom[$fromKey] as $opId) {
                        if (!isset($usedOpIds[$opId])) {
                            $usedOpIds[$opId] = $gjId;
                            $matchedGjPairs[$gjId] = $opId;
                            $matchedOpPairs[$opId] = $gjId;
                            break;
                        }
                    }
                }
            }
        }

        // 4. Pisahkan roll yang tidak cocok (unmatched)
        $unmatchedGjIds = [];
        $unmatchedQty = 0;

        foreach ($gjRows as $gj) {
            $gjId = (int)$gj['id'];
            if (!isset($matchedGjPairs[$gjId])) {
                $unmatchedGjIds[] = $gjId;
                $unmatchedQty += (float)$gj['qty'];
            }
        }

        if (empty($unmatchedGjIds)) {
            return [
                'success' => true,
                'message' => "Semua data stock (" . count($matchedGjPairs) . " roll) pada rak terpilih sudah sesuai dan terdaftar di Stok Opname. Tidak ada roll yang diubah statusnya menjadi OUT."
            ];
        }

        $userId = (Yii::$app->user && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;
        $now = time();
        $dateStr = date('d/m/Y');
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $rakSummaryStr = count($locs_codes) === 1 ? "rak {$locs_codes[0]}" : count($locs_codes) . " rak";
            $reason = !empty($customNote) 
                ? $customNote 
                : "Tidak ditemukan saat Stok Opname di {$rakSummaryStr}";

            $formattedNote = "BARANG KELUAR: {$reason} (TGL {$dateStr})";

            // Update in chunks of 500
            $chunkSize = 500;
            $chunks = array_chunk($unmatchedGjIds, $chunkSize);
            foreach ($chunks as $chunk) {
                Yii::$app->db->createCommand(
                    "UPDATE trn_gudang_jadi 
                     SET status = :status, 
                         note = CASE WHEN note IS NULL OR note = '' THEN :note ELSE note || ' | ' || :note END, 
                         updated_at = :updated_at, 
                         updated_by = :updated_by 
                     WHERE id IN (" . implode(',', array_map('intval', $chunk)) . ")"
                )->bindValues([
                    ':status' => TrnGudangJadi::STATUS_OUT,
                    ':note' => $formattedNote,
                    ':updated_at' => $now,
                    ':updated_by' => $userId,
                ])->execute();
            }

            // Link opname pcs that matched but had empty id_trn_gudang_jadi
            foreach ($matchedOpPairs as $opId => $gjId) {
                Yii::$app->db->createCommand(
                    "UPDATE trn_gudang_jadi_opname_pcs 
                     SET id_trn_gudang_jadi = :gj_id, updated_at = :updated_at, updated_by = :updated_by 
                     WHERE id = :op_id AND (id_trn_gudang_jadi IS NULL OR id_trn_gudang_jadi = 0)"
                )->bindValues([
                    ':gj_id' => $gjId,
                    ':updated_at' => $now,
                    ':updated_by' => $userId,
                    ':op_id' => $opId,
                ])->execute();
            }

            $transaction->commit();

            $qtyFormatted = Yii::$app->formatter->asDecimal($unmatchedQty);
            $outCount = count($unmatchedGjIds);
            $stayCount = count($matchedGjPairs);

            return [
                'success' => true,
                'message' => "Berhasil menyinkronkan {$rakSummaryStr}: {$outCount} roll ({$qtyFormatted} Y/M) berhasil diubah statusnya menjadi OUT karena tidak ada di Stok Opname, dan {$stayCount} roll tetap aktif sebagai Stock.",
                'out_count' => $outCount,
                'stay_count' => $stayCount,
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat proses sinkronisasi rak: ' . $e->getMessage()
            ];
        }
    }
}