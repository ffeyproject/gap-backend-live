<?php

namespace backend\controllers;

use backend\components\Converter;
use backend\components\SimpleXlsxExporter;
use common\models\ar\MstCustomer;
use common\models\ar\MstGreigeGroup;
use common\models\ar\NomorSuratJalan;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKirimBuyer;
use common\models\ar\TrnKirimBuyerItem;
use common\models\ar\TrnWo;
use common\models\rekap\RekapPengirimanGudangJadiSearch;
use Yii;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnKirimBuyerHeaderSearch;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotAcceptableHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * TrnKirimBuyerHeaderController implements the CRUD actions for TrnKirimBuyerHeader model.
 */
class TrnKirimBuyerHeaderController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                    'posting' => ['POST'],
                    'unposting' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all TrnKirimBuyerHeader models.
     * @return mixed
     */
    public function actionIndex()
    {
        $tab = Yii::$app->request->get('tab', 'lokal');
        $searchModel = new TrnKirimBuyerHeaderSearch();
        $searchModel->is_export = ($tab === 'export');
        $searchModel->is_bebas = false;

        if (Yii::$app->request->isAjax && Yii::$app->request->get('drafts') === '1') {
            $searchModel->status = TrnKirimBuyerHeader::STATUS_DRAFT;
            $drafts = $searchModel->search([]);
            $drafts->query->with('customer')->orderBy(['trn_kirim_buyer_header.id' => SORT_DESC]);
            $drafts->setSort(false);
            $drafts->setPagination(['pageSize' => 20]);
            return $this->renderPartial('_drafts', ['drafts' => $drafts]);
        }

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $countLokal = TrnKirimBuyerHeader::find()
            ->where(['or', ['is_export' => false], ['is_export' => null]])
            ->andWhere(['or', ['is_bebas' => false], ['is_bebas' => null]])
            ->count();
        $countExport = TrnKirimBuyerHeader::find()
            ->where(['is_export' => true])
            ->andWhere(['or', ['is_bebas' => false], ['is_bebas' => null]])
            ->count();

        // Akumulasi pengiriman status POSTED dari tanggal 1 sampai hari ini
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-d');

        $headerStats = (new \yii\db\Query())
            ->select([
                'is_export' => new \yii\db\Expression('COALESCE(is_export, false)'),
                'total_sj' => 'count(*)',
            ])
            ->from(TrnKirimBuyerHeader::tableName())
            ->where(['status' => TrnKirimBuyerHeader::STATUS_POSTED])
            ->andWhere(['or', ['is_bebas' => false], ['is_bebas' => null]])
            ->andWhere(['between', 'date', $startDate, $endDate])
            ->groupBy(new \yii\db\Expression('COALESCE(is_export, false)'))
            ->all();

        $itemStats = (new \yii\db\Query())
            ->select([
                'is_export' => new \yii\db\Expression('COALESCE(h.is_export, false)'),
                'unit' => new \yii\db\Expression('COALESCE(s.unit, b.unit)'),
                'total_roll' => 'count(i.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(sum(i.qty), 0)'),
            ])
            ->from(['h' => TrnKirimBuyerHeader::tableName()])
            ->innerJoin(['b' => TrnKirimBuyer::tableName()], 'b.header_id = h.id')
            ->innerJoin(['i' => TrnKirimBuyerItem::tableName()], 'i.kirim_buyer_id = b.id')
            ->leftJoin(['s' => TrnGudangJadi::tableName()], 's.id = i.stock_id')
            ->where(['h.status' => TrnKirimBuyerHeader::STATUS_POSTED])
            ->andWhere(['or', ['h.is_bebas' => false], ['h.is_bebas' => null]])
            ->andWhere(['between', 'h.date', $startDate, $endDate])
            ->groupBy([new \yii\db\Expression('COALESCE(h.is_export, false)'), new \yii\db\Expression('COALESCE(s.unit, b.unit)')])
            ->all();

        $summary = [
            'lokal' => ['total_sj' => 0, 'total_roll' => 0, 'qty_yard' => 0, 'qty_meter' => 0, 'qty_pcs' => 0, 'qty_kg' => 0],
            'export' => ['total_sj' => 0, 'total_roll' => 0, 'qty_yard' => 0, 'qty_meter' => 0, 'qty_pcs' => 0, 'qty_kg' => 0],
            'all' => ['total_sj' => 0, 'total_roll' => 0, 'qty_yard' => 0, 'qty_meter' => 0, 'qty_pcs' => 0, 'qty_kg' => 0],
        ];

        foreach ($headerStats as $row) {
            $key = $row['is_export'] ? 'export' : 'lokal';
            $resCount = (int)$row['total_sj'];
            $summary[$key]['total_sj'] += $resCount;
            $summary['all']['total_sj'] += $resCount;
        }

        foreach ($itemStats as $row) {
            $key = $row['is_export'] ? 'export' : 'lokal';
            $roll = (int)$row['total_roll'];
            $qty = (float)$row['total_qty'];
            $unit = (int)$row['unit'];

            $summary[$key]['total_roll'] += $roll;
            $summary['all']['total_roll'] += $roll;

            if ($unit === MstGreigeGroup::UNIT_YARD) {
                $summary[$key]['qty_yard'] += $qty;
                $summary['all']['qty_yard'] += $qty;
            } elseif ($unit === MstGreigeGroup::UNIT_METER) {
                $summary[$key]['qty_meter'] += $qty;
                $summary['all']['qty_meter'] += $qty;
            } elseif ($unit === MstGreigeGroup::UNIT_PCS) {
                $summary[$key]['qty_pcs'] += $qty;
                $summary['all']['qty_pcs'] += $qty;
            } elseif ($unit === MstGreigeGroup::UNIT_KILOGRAM) {
                $summary[$key]['qty_kg'] += $qty;
                $summary['all']['qty_kg'] += $qty;
            }
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'tab' => $tab,
            'countLokal' => $countLokal,
            'countExport' => $countExport,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Rekap Pengiriman Gudang Jadi khusus status POSTED dengan filter date range.
     * @return mixed
     */
    public function actionRekapPengiriman()
    {
        $searchModel = new RekapPengirimanGudangJadiSearch();
        $params = Yii::$app->request->queryParams;
        if (!isset($params['RekapPengirimanGudangJadiSearch'])) {
            $params['RekapPengirimanGudangJadiSearch']['dateRange'] = date('Y-m-01') . ' to ' . date('Y-m-d');
        }

        $dataProviderLokal = $searchModel->search($params, true, 'lokal');
        $summaryLokal = $searchModel->calculateSummary($dataProviderLokal);

        $dataProviderExport = $searchModel->search($params, true, 'export');
        $summaryExport = $searchModel->calculateSummary($dataProviderExport);

        $dataProviderExFinish = $searchModel->searchExFinish($params, true);
        $summaryExFinish = $searchModel->calculateSummaryExFinish($dataProviderExFinish);

        $summaryAll = [
            'total_sj' => $summaryLokal['total_sj'] + $summaryExport['total_sj'] + $summaryExFinish['total_sj'],
            'total_roll' => $summaryLokal['total_roll'] + $summaryExport['total_roll'] + $summaryExFinish['total_roll'],
            'qty_yard' => $summaryLokal['qty_yard'] + $summaryExport['qty_yard'] + $summaryExFinish['qty_yard'],
            'qty_meter' => $summaryLokal['qty_meter'] + $summaryExport['qty_meter'] + $summaryExFinish['qty_meter'],
            'qty_pcs' => $summaryLokal['qty_pcs'] + $summaryExport['qty_pcs'] + $summaryExFinish['qty_pcs'],
            'qty_kg' => $summaryLokal['qty_kg'] + $summaryExport['qty_kg'] + $summaryExFinish['qty_kg'],
        ];

        return $this->render('rekap-pengiriman', [
            'searchModel' => $searchModel,
            'dataProviderLokal' => $dataProviderLokal,
            'summaryLokal' => $summaryLokal,
            'dataProviderExport' => $dataProviderExport,
            'summaryExport' => $summaryExport,
            'dataProviderExFinish' => $dataProviderExFinish,
            'summaryExFinish' => $summaryExFinish,
            'summaryAll' => $summaryAll,
        ]);
    }

    /**
     * Export Excel (.xlsx) Rekap Pengiriman Gudang Jadi (Status Posted) atau Ex Finish.
     * @param string|null $type 'lokal' | 'export' | 'ex_finish' | null
     * @return mixed
     */
    public function actionRekapPengirimanExport($type = null)
    {
        $searchModel = new RekapPengirimanGudangJadiSearch();
        $params = Yii::$app->request->queryParams;
        if (!isset($params['RekapPengirimanGudangJadiSearch'])) {
            $params['RekapPengirimanGudangJadiSearch']['dateRange'] = date('Y-m-01') . ' to ' . date('Y-m-d');
        }

        if ($type === 'ex_finish') {
            $dataProvider = $searchModel->searchExFinish($params, false);
            $models = $dataProvider->getModels();
            if (empty($models)) {
                Yii::$app->session->setFlash('info', 'Tidak ada data pengiriman Ex Finish pada rentang pencarian tersebut.');
                return $this->redirect(array_merge(['rekap-pengiriman'], $params));
            }

            $headers = [
                '#', 'No. SJ', 'Tanggal Kirim', 'Jenis Gudang', 'Jenis SJ',
                'Buyer', 'No. PO', 'Total Roll', 'Total Qty', 'Status',
            ];
            $colStyles = [2, 2, 2, 2, 2, 3, 2, 2, 3, 2];
            $colWidths = [6, 16, 15, 18, 14, 30, 20, 12, 24, 12];

            $rows = [];
            $no = 1;
            $unitOptions = MstGreigeGroup::unitOptions();
            foreach ($models as $m) {
                /* @var $m \common\models\ar\JualExFinish */
                $items = $m->jualExFinishItems;
                $qtyPerUnit = [];
                foreach ($items as $it) {
                    $uName = $unitOptions[$it->unit] ?? '-';
                    $qtyPerUnit[$uName] = ($qtyPerUnit[$uName] ?? 0) + (float)$it->qty;
                }
                $qtyParts = [];
                foreach ($qtyPerUnit as $uName => $qVal) {
                    $qtyParts[] = number_format($qVal, 2, '.', ',') . ' ' . $uName;
                }

                $noDoc = ($m->pengiriman && $m->pengiriman->no) ? $m->pengiriman->no : ($m->no ?: '-');

                $rows[] = [
                    $no++,
                    $noDoc,
                    $m->tanggal_pengiriman ? Yii::$app->formatter->asDate($m->tanggal_pengiriman) : '-',
                    $m->jenisGudangName,
                    $m->is_resmi ? 'Resmi' : 'Non Resmi',
                    $m->customerName,
                    $m->no_po ?: '-',
                    (string)count($items),
                    !empty($qtyParts) ? implode(', ', $qtyParts) : '-',
                    $m->pengiriman ? 'Ex Finish (SJ)' : 'Jual Ex Finish',
                ];
            }

            SimpleXlsxExporter::download([
                [
                    'title' => 'Pengiriman Ex Finish',
                    'headers' => $headers,
                    'rows' => $rows,
                    'colStyles' => $colStyles,
                    'colWidths' => $colWidths,
                ],
            ], 'rekap-pengiriman-ex-finish-' . date('Ymd-His') . '.xlsx');
        }

        $exportFilter = in_array($type, ['lokal', 'export'], true) ? $type : null;
        $dataProvider = $searchModel->search($params, false, $exportFilter);
        $models = $dataProvider->getModels();

        if (empty($models)) {
            Yii::$app->session->setFlash('info', 'Tidak ada data pengiriman berstatus Posted pada rentang pencarian tersebut.');
            return $this->redirect(array_merge(['rekap-pengiriman'], $params));
        }

        $headers = [
            '#', 'No. SJ', 'Tanggal Kirim', 'Jenis Pengiriman', 'Jenis SJ',
            'Buyer', 'Nama Buyer (SJ)', 'No. WO', 'Total Roll', 'Total Qty', 'Status',
        ];
        $colStyles = [2, 2, 2, 2, 2, 3, 3, 3, 2, 3, 2];
        $colWidths = [6, 16, 15, 16, 14, 30, 30, 26, 12, 22, 12];

        $rows = [];
        $no = 1;
        foreach ($models as $m) {
            /* @var $m TrnKirimBuyerHeader */
            $wos = [];
            foreach ($m->trnKirimBuyers as $kb) {
                if ($kb->wo && !empty($kb->wo->no)) {
                    $wos[$kb->wo->no] = $kb->wo->no;
                }
            }
            $qtyParts = [];
            foreach ($m->getQtyPerUnit() as $unitName => $qtyVal) {
                $qtyParts[] = number_format($qtyVal, 2, '.', ',') . ' ' . $unitName;
            }

            $rows[] = [
                $no++,
                $m->no ?: '-',
                $m->date ? Yii::$app->formatter->asDate($m->date) : '-',
                $m->is_export ? 'Export' : 'Lokal',
                $m->is_resmi ? 'Resmi' : 'Non Resmi',
                $m->customer ? $m->customer->name : '-',
                $m->nama_buyer ?: '-',
                !empty($wos) ? implode(', ', $wos) : '-',
                (string)$m->totalRoll,
                !empty($qtyParts) ? implode(', ', $qtyParts) : '-',
                TrnKirimBuyerHeader::statusOptions()[$m->status] ?? 'Posted',
            ];
        }

        $suffix = $exportFilter ? ('-' . $exportFilter) : '';
        $sheetTitle = $exportFilter === 'export' ? 'Pengiriman Export' : ($exportFilter === 'lokal' ? 'Pengiriman Lokal' : 'Rekap Pengiriman Posted');

        SimpleXlsxExporter::download([
            [
                'title' => $sheetTitle,
                'headers' => $headers,
                'rows' => $rows,
                'colStyles' => $colStyles,
                'colWidths' => $colWidths,
            ],
        ], 'rekap-pengiriman' . $suffix . '-' . date('Ymd-His') . '.xlsx');
    }

    /**
     * Displays a single TrnKirimBuyerHeader model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id, $real_grade = 0)
    {
        $model = $this->findModel($id);
        $showCardNumbers = (int)$real_grade === 2;
        $realGrade = (int)$real_grade === 1 || $showCardNumbers;
        $buyerQuery = $model->getTrnKirimBuyers();
        if ($showCardNumbers) {
            $buyerQuery->with([
                'trnKirimBuyerItems.stock.inspecting.inspecting.kartuProcessDyeing',
                'trnKirimBuyerItems.stock.inspecting.inspecting.kartuProcessPrinting',
            ]);
        }

        if (Yii::$app->request->isAjax && (int)Yii::$app->request->get('ajax_pl', 0) === 1) {
            $dataProviderKirimBuyer = new ActiveDataProvider([
                'query' => $buyerQuery,
                'pagination' => false,
                'sort' => [
                    'defaultOrder' => [
                        'id' => SORT_ASC,
                    ]
                ],
            ]);

            return $this->renderPartial('child/_sj_packing_list', [
                'model' => $model,
                'dataProviderKirimBuyer' => $dataProviderKirimBuyer,
                'formatter' => Yii::$app->formatter,
                'showCardNumbers' => $showCardNumbers,
                'realGrade' => $realGrade,
            ]);
        }

        $customerIds = [$model->customer_id];
        if ($model->customer !== null) {
            $sameNameIds = MstCustomer::find()->select('id')->where(['name' => $model->customer->name])->column();
            if (!empty($sameNameIds)) {
                $customerIds = array_unique(array_merge($customerIds, $sameNameIds));
            }
        }

        $qStocks = TrnGudangJadi::find()
            ->joinWith('wo.mo.scGreige.sc')
            ->where(['trn_gudang_jadi.status' => TrnGudangJadi::STATUS_SIAP_KIRIM])
            ->andWhere(['or', ['trn_gudang_jadi.siap_kirim_type' => TrnGudangJadi::SIAP_KIRIM_TYPE_1], ['trn_gudang_jadi.siap_kirim_type' => null]])
            ->andWhere(['trn_sc.cust_id' => $customerIds]);

        if (!$model->is_export) {
            $qStocks->andWhere(['not', ['trn_gudang_jadi.status_packing' => null]]) 
                    ->andWhere(['not', ['trn_gudang_jadi.status_packing' => 'N']]);
        }

        $qStocks->orderBy('trn_gudang_jadi.id');

        $providerStock = new ActiveDataProvider([
            'query' => $qStocks,
            'pagination' => false,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_ASC,
                ]
            ],
        ]);

        $dataProviderKirimBuyer = new ActiveDataProvider([
            'query' => $buyerQuery,
            'pagination' => false,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_ASC,
                ]
            ],
        ]);

        return $this->render('view', [
            'model' => $model,
            'providerStock'=>$providerStock,
            'dataProviderKirimBuyer'=>$dataProviderKirimBuyer,
            'showCardNumbers' => $showCardNumbers,
            'realGrade' => $realGrade,
        ]);
    }

    /**
     * Creates a new TrnKirimBuyerHeader model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate($is_export = 0)
    {
        $model = new TrnKirimBuyerHeader([
            'is_export' => (bool)$is_export,
        ]);

        $lastRecord = TrnKirimBuyerHeader::find()
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if ($lastRecord !== null) {
            $model->pengirim = !empty($lastRecord->pengirim) ? trim($lastRecord->pengirim) : null;
            $model->penerima = !empty($lastRecord->penerima) ? trim($lastRecord->penerima) : null;
            $model->kepala_gudang = !empty($lastRecord->kepala_gudang) ? trim($lastRecord->kepala_gudang) : null;
        }

        if (empty($model->pengirim)) {
            $lastPengirim = TrnKirimBuyerHeader::find()
                ->where(['and', ['not', ['pengirim' => null]], ['!=', 'pengirim', '']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($lastPengirim) {
                $model->pengirim = trim($lastPengirim->pengirim);
            }
        }

        if (empty($model->penerima)) {
            $lastPenerima = TrnKirimBuyerHeader::find()
                ->where(['and', ['not', ['penerima' => null]], ['!=', 'penerima', '']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($lastPenerima) {
                $model->penerima = trim($lastPenerima->penerima);
            }
        }

        if (empty($model->kepala_gudang)) {
            $lastKg = TrnKirimBuyerHeader::find()
                ->where(['and', ['not', ['kepala_gudang' => null]], ['!=', 'kepala_gudang', '']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($lastKg) {
                $model->kepala_gudang = trim($lastKg->kepala_gudang);
            }
        }

        if (!empty($model->customer_id) && (empty($model->nama_buyer) || empty($model->alamat_buyer))) {
            $lastKirim = TrnKirimBuyerHeader::find()
                ->where(['customer_id' => $model->customer_id])
                ->andWhere(['and', ['not', ['nama_buyer' => null]], ['!=', 'nama_buyer', '']])
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
            if ($lastKirim !== null) {
                if (empty($model->nama_buyer)) {
                    $model->nama_buyer = $lastKirim->nama_buyer;
                }
                if (empty($model->alamat_buyer)) {
                    $model->alamat_buyer = $lastKirim->alamat_buyer;
                }
            } elseif ($model->customer !== null) {
                if (empty($model->nama_buyer)) {
                    $model->nama_buyer = $model->customer->name;
                }
                if (empty($model->alamat_buyer)) {
                    $model->alamat_buyer = $model->customer->address;
                }
            }
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing TrnKirimBuyerHeader model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing TrnKirimBuyerHeader model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws ForbiddenHttpException
     * @throws HttpException
     * @throws MethodNotAllowedHttpException
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function actionAmbil($id){
        if(Yii::$app->request->isAjax){
            $model = $this->findModel($id);

            if($model->status != $model::STATUS_DRAFT){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa diproses. (1)');
            }

            Yii::$app->response->format = Response::FORMAT_JSON;

            $datas = Yii::$app->request->post('formData');

            if(empty($datas)){
                throw new ForbiddenHttpException('Data kosong, tidak bisa diproses. (2)');
            }

            /* @var $stocks TrnGudangJadi[]*/
            $stocks = TrnGudangJadi::find()->where(['id'=>$datas])->all();

            $wos = [];
            $invalidStocks = [];
            foreach ($stocks as $stock) {
                if($stock->status != $stock::STATUS_SIAP_KIRIM){
                    $statusName = isset($stock::statusOptions()[$stock->status]) ? $stock::statusOptions()[$stock->status] : $stock->status;
                    $invalidStocks[] = $stock->id . ' (' . $statusName . ')';
                    continue;
                }

                $wo = $stock->wo;
                if(isset($wos[$wo->no])){
                    $wos[$wo->no]['items'][] = $stock;
                }else{
                    $wos[$wo->no]['wo'] = $wo;
                    $wos[$wo->no]['items'] = [$stock];
                }
            }

            if(!empty($invalidStocks)){
                throw new ForbiddenHttpException('Salah satu stock tidak valid (bukan Siap Kirim), coba lagi. ID Stock: ' . implode(', ', $invalidStocks));
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = false;

                foreach ($wos as $wo) {
                    /* @var $woModel TrnWo*/
                    $woModel = $wo['wo'];

                    $modelKirimBuyer = null;
                    if ($model->is_export) {
                        $modelKirimBuyer = TrnKirimBuyer::findOne([
                            'header_id' => $model->id,
                            'wo_id' => $woModel->id,
                        ]);
                    }

                    if ($modelKirimBuyer === null) {
                        $modelKirimBuyer = new TrnKirimBuyer([
                            'header_id' => $model->id,
                            'sc_id' => $woModel->sc_id,
                            'sc_greige_id' => $woModel->sc_greige_id,
                            'mo_id' => $woModel->mo_id,
                            'wo_id' => $woModel->id,
                            'nama_kain_alias' => $woModel->greige->nama_kain,
                            'unit' => $wo['items'][0]['unit'],
                        ]);

                        $kmColor = '-';
                        if(!empty($modelKirimBuyer->wo->trnWoColors)){
                            $kmColor = $modelKirimBuyer->wo->trnWoColors[0]->moColor->color;
                        }
                        $modelKirimBuyer->note = $modelKirimBuyer->sc->no_po .' '.$kmColor;

                        if(!$flag = $modelKirimBuyer->save(false)){
                            $transaction->rollBack();
                            throw new HttpException(500, 'Gagal memproses, coba lagi. (1)');
                        }
                    }

                    foreach ($wo['items'] as $item) {
                        /* @var $item TrnGudangJadi*/
                        $modelKirimBuyerItem = new TrnKirimBuyerItem([
                            'kirim_buyer_id' => $modelKirimBuyer->id,
                            'stock_id' => $item->id,
                            'qty' => $item->qty,
                            'note' => '-',
                        ]);

                        if(!$flag = $modelKirimBuyerItem->save(false)){
                            $transaction->rollBack();
                            throw new HttpException(500, 'Gagal memproses, coba lagi. (2)');
                        }

                        $item->status = $item::STATUS_SURAT_JALAN;
                        if(!$flag = $item->save(false, ['status'])){
                            $transaction->rollBack();
                            throw new HttpException(500, 'Gagal memproses, coba lagi. (2)');
                        }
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

    /**
     * Updates an existing TrnKirimBuyerHeader model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws ForbiddenHttpException
     * @throws HttpException
     * @throws MethodNotAllowedHttpException
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function actionKembalikan($id){
        if(Yii::$app->request->isAjax){
            $model = $this->findModel($id);

            if($model->status != $model::STATUS_DRAFT){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa diproses. (1)');
            }

            Yii::$app->response->format = Response::FORMAT_JSON;

            $datas = Yii::$app->request->post('formData');

            if(empty($datas)){
                throw new ForbiddenHttpException('Data kosong, tidak bisa diproses. (2)');
            }

            $kirimBuyerIds = [];
            $kirimBuyerItemIds = [];

            /* @var $modelsStock TrnGudangJadi[]*/
            $modelsStock = [];

            $modelsKirimBuyer = $model->trnKirimBuyers;
            foreach ($modelsKirimBuyer as $modelKirimBuyer) {
                $kirimBuyerIds[] = $modelKirimBuyer->id;

                /* @var $items TrnKirimBuyerItem[]*/
                $items = $modelKirimBuyer->getTrnKirimBuyerItems()->where(['id'=>$datas])->all();
                foreach ($items as $trnKirimBuyerItem) {
                    $kirimBuyerItemIds[] = $trnKirimBuyerItem->id;
                    $modelsStock[] = $trnKirimBuyerItem->stock;
                }
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $flag = false;

                foreach ($modelsStock as $modelStock) {
                    $modelStock->status = $modelStock::STATUS_SIAP_KIRIM;
                    if(!$flag = $modelStock->save(false, ['status'])){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi. (3)');
                    }
                }

                TrnKirimBuyerItem::deleteAll(['id'=>$kirimBuyerItemIds]);

                $kirimBuyerIdsTodelete = [];

                foreach ($kirimBuyerIds as $kirimBuyerId){
                    $kirimBuyerItemsCount = TrnKirimBuyerItem::find()->where(['kirim_buyer_id'=>$kirimBuyerId])->count('id');
                    if(($kirimBuyerItemsCount >= 1) === false){
                        $kirimBuyerIdsTodelete[] = $kirimBuyerId;
                    }
                }

                if(!empty($kirimBuyerIdsTodelete)){
                    TrnKirimBuyer::deleteAll(['id'=>$kirimBuyerIdsTodelete]);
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

    /**
     * Set no_bal for selected TrnKirimBuyerItem records on export delivery.
     * @param integer $id
     * @return bool
     * @throws ForbiddenHttpException
     * @throws HttpException
     * @throws MethodNotAllowedHttpException
     * @throws NotFoundHttpException
     * @throws \Throwable
     */
    public function actionSetNoBal($id){
        if(Yii::$app->request->isAjax){
            $model = $this->findModel($id);

            if($model->status != $model::STATUS_DRAFT){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa diproses. (1)');
            }

            if(!$model->is_export){
                throw new ForbiddenHttpException('Fitur No. Bal hanya untuk pengiriman export.');
            }

            Yii::$app->response->format = Response::FORMAT_JSON;

            $datas = Yii::$app->request->post('formData');
            $noBal = Yii::$app->request->post('no_bal');

            if(empty($datas) || !is_array($datas)){
                throw new ForbiddenHttpException('Data kosong, tidak bisa diproses. (2)');
            }

            $noBalVal = ($noBal !== null && trim((string)$noBal) !== '') ? trim((string)$noBal) : null;

            $kirimBuyerIds = $model->getTrnKirimBuyers()->select('id')->column();
            $items = TrnKirimBuyerItem::find()
                ->where(['id' => $datas, 'kirim_buyer_id' => $kirimBuyerIds])
                ->all();

            if(empty($items)){
                throw new ForbiddenHttpException('Item pengiriman tidak ditemukan.');
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                foreach ($items as $item) {
                    $item->no_bal = $noBalVal;
                    if(!$item->save(false, ['no_bal'])){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal menyimpan No. Bal, coba lagi.');
                    }
                }
                $transaction->commit();
                return true;
            }catch (\Throwable $t){
                $transaction->rollBack();
                throw $t;
            }
        }

        throw new MethodNotAllowedHttpException('Metode tidak diizinkan.');
    }

    /**
     * Deletes an existing TrnKirimBuyerHeader model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        if($model->status != $model::STATUS_DRAFT){
            Yii::$app->session->setFlash('error', 'Status tidak valid, tidak bisa dihapus. (1)');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $flag = false;

            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    $stock->status = $stock::STATUS_SIAP_KIRIM;
                    if($stock->save(false, ['status']) === false){
                        $transaction->rollBack();
                        Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (2)');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }

                    if($trnKirimBuyerItem->delete() === false){
                        $transaction->rollBack();
                        Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (3)');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }

                if($trnKirimBuyer->delete() === false){
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (4)');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }

            if($model->delete() === false){
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (5)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            $tab = $model->is_export ? 'export' : 'lokal';
            $transaction->commit();
            return $this->redirect(['index', 'tab' => $tab]);
        }catch (\Throwable $t){
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Deletes an existing TrnKirimBuyerHeader model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionPosting($id)
    {
        $model = $this->findModel($id);

        if($model->status != $model::STATUS_DRAFT){
            Yii::$app->session->setFlash('error', 'Status tidak valid, tidak bisa diposting. (1)');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->status = $model::STATUS_POSTED;
        //$model->setNomor();

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $modelNo = new NomorSuratJalan([
                'date' => date('Y-m-d'),
                'created_at' => time()
            ]);
            $modelNo->setNomor();
            if(!$flag = $modelNo->save(false)){
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (1)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            $model->no_urut = $modelNo->no_urut;
            $model->no = $modelNo->no;
            if(!$flag = $model->save(false, ['status', 'no', 'no_urut'])){
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (2)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    $stock->status = $stock::STATUS_OUT;
                    if(!$flag = $stock->save(false, ['status'])){
                        $transaction->rollBack();
                        Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (3)');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }
            }

            if($flag){
                $transaction->commit();
                Yii::$app->session->setFlash('success', 'Posting berhasil.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }catch (\Throwable $t){
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Unposting an existing TrnKirimBuyerHeader model.
     * If unposting is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUnposting($id)
    {
        $model = $this->findModel($id);

        if ($model->status != $model::STATUS_POSTED) {
            Yii::$app->session->setFlash('error', 'Status tidak valid, hanya data yang sudah diposting yang dapat di-unpost.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $model->status = $model::STATUS_DRAFT;
            if (!$flag = $model->save(false, ['status'])) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (1)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    if ($stock !== null) {
                        $stock->status = $stock::STATUS_SURAT_JALAN;
                        if (!$flag = $stock->save(false, ['status'])) {
                            $transaction->rollBack();
                            Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (2)');
                            return $this->redirect(['view', 'id' => $model->id]);
                        }
                    }
                }
            }

            if ($flag) {
                $transaction->commit();
                Yii::$app->session->setFlash('success', 'Unposting berhasil.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Finds the TrnKirimBuyerHeader model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return TrnKirimBuyerHeader the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrnKirimBuyerHeader::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
