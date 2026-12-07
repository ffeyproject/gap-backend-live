<?php

namespace backend\controllers;

use common\models\ar\MstGreige;
use common\models\ar\TrnMo;
use common\models\ar\TrnNotif;
use common\models\ar\TrnSc;
use common\models\ar\TrnStockGreige;
use common\models\ar\TrnWoColor;
use common\models\rekap\RekapWoTotalSearch;
use common\models\rekap\RekapWoLabelSearch;
use kartik\mpdf\Pdf;
use Yii;
use common\models\ar\TrnWo;
use common\models\ar\TrnWoColorSearch;
use common\models\ar\TrnWoSearch;
use common\models\ar\User;
use yii\db\Query;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotAcceptableHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\db\Expression;

/**
 * TrnWoController implements the CRUD actions for TrnWo model.
 */
class TrnWoController extends Controller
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
                    'validasi-stock-off' => ['POST'],
                    'validasi-stock-on' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all TrnWo models.
     * @return mixed
     */
    public function actionRekapOrderActualDyeing()
    {
        $searchModel = new TrnWoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->query->andWhere(['trn_sc_greige.process' => \common\models\ar\TrnScGreige::PROCESS_DYEING]);

        return $this->render('rekap-order-actual-dyeing', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all TrnWo models.
     * @return mixed
     */
    public function actionRekapTotalWo()
    {
        $searchModel = new RekapWoTotalSearch(['status'=>TrnWo::STATUS_APPROVED]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->pagination = false;

        return $this->render('rekap-total-wo', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Rekap data label Working Order (tanpa roll/pcs), wajib filter bulan atau tanggal WO.
     * @return mixed
     */
    public function actionRekapLabel()
    {
        $searchModel = new RekapWoLabelSearch();
        $dataProviderWithNpwp = $searchModel->search(Yii::$app->request->queryParams, 'has_npwp');
        $dataProviderWithoutNpwp = $searchModel->search(Yii::$app->request->queryParams, 'no_npwp');

        return $this->render('rekap-label', [
            'searchModel' => $searchModel,
            'dataProviderWithNpwp' => $dataProviderWithNpwp,
            'dataProviderWithoutNpwp' => $dataProviderWithoutNpwp,
        ]);
    }

    /**
     * Build grouped rekap label WO rows by YYYY-MM for Excel export & Google Sheets sync.
     * @param string|null $npwpFilter 'has_npwp' | 'no_npwp' | null
     * @return array|null Returns null when search criteria/data is empty.
     */
    private function buildRekapLabelData($npwpFilter)
    {
        $searchModel = new RekapWoLabelSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $npwpFilter);

        if ((empty($searchModel->month) && empty($searchModel->dateRange)) || $dataProvider->getTotalCount() === 0) {
            return null;
        }

        $bulanIndo = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $grouped = [];
        foreach ($dataProvider->getModels() as $row) {
            $woDate = $row['wo_date'] ?? '';
            $ym = strlen($woDate) >= 7 ? substr($woDate, 0, 7) : 'Tanpa-Tanggal';
            $grouped[$ym][] = $row;
        }
        ksort($grouped);

        $headers = [
            '#', 'Tanggal WO', 'No. WO', 'Registrasi K3L', 'Artikel / Design',
            'Greige', 'Color', 'No. Lot', 'Lebar Kain', 'Piece Length',
            'Qty (Batch)', 'Buyer', 'NPWP', 'Status WO',
        ];

        $lebarOptions = \common\models\ar\TrnScGreige::lebarKainOptions();
        $statusOptions = TrnWo::statusOptions();
        $result = [];

        foreach ($grouped as $ym => $items) {
            $year = date('Y');
            $monthName = $ym;
            $excelTitle = $ym;
            if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
                $year = $m[1];
                $monthName = $bulanIndo[$m[2]] ?? $m[2];
                $excelTitle = $monthName . ' ' . $year;
            }

            $rows = [];
            $woIds = [];
            $no = 1;
            foreach ($items as $data) {
                if (!empty($data['wo_id'])) {
                    $woIds[(int)$data['wo_id']] = (int)$data['wo_id'];
                }
                if ((int)$data['mo_process'] === \common\models\ar\TrnScGreige::PROCESS_DYEING) {
                    $artikelDesign = !empty($data['article']) ? $data['article'] : '-';
                } else {
                    $sep = (!empty($data['article']) && !empty($data['design'])) ? '/' : '';
                    $val = trim(($data['article'] ?? '') . $sep . ($data['design'] ?? ''));
                    $artikelDesign = $val !== '' ? $val : '-';
                }

                $lk = $data['lebar_kain'];
                $lebarText = ($lk !== null && isset($lebarOptions[$lk])) ? $lebarOptions[$lk] . '"' : '-';
                $st = $data['wo_status'];
                $statusText = ($st !== null && isset($statusOptions[$st])) ? $statusOptions[$st] : '-';

                $rows[] = [
                    $no++,
                    !empty($data['wo_date']) ? Yii::$app->formatter->asDate($data['wo_date']) : '-',
                    !empty($data['wo_no']) ? $data['wo_no'] : '-',
                    !empty($data['k3l_code']) ? $data['k3l_code'] : '-',
                    $artikelDesign,
                    !empty($data['nama_kain']) ? $data['nama_kain'] : '-',
                    !empty($data['color']) ? $data['color'] : '-',
                    !empty($data['no_lot']) ? $data['no_lot'] : '-',
                    $lebarText,
                    !empty($data['piece_length']) ? $data['piece_length'] : '-',
                    (float)$data['qty'],
                    !empty($data['cust_name']) ? $data['cust_name'] : '-',
                    !empty($data['cust_npwp']) ? $data['cust_npwp'] : '-',
                    $statusText,
                ];
            }

            $result[] = [
                'year' => $year,
                'monthName' => $monthName,
                'excelTitle' => $excelTitle,
                'headers' => $headers,
                'rows' => $rows,
                'woIds' => array_values($woIds),
            ];
        }

        return $result;
    }

    /**
     * Export Excel (.xlsx) Rekap Label WO, dipisah per sheet berdasarkan bulan WO.
     * @param string|null $npwp_type 'has_npwp' | 'no_npwp' | null
     * @return mixed
     */
    public function actionRekapLabelExport($npwp_type = null)
    {
        $npwpFilter = in_array($npwp_type, ['has_npwp', 'no_npwp'], true) ? $npwp_type : null;
        $groups = $this->buildRekapLabelData($npwpFilter);

        if ($groups === null) {
            Yii::$app->session->setFlash('warning', 'Silakan cari Bulan WO atau Tanggal WO terlebih dahulu sebelum export Excel.');
            return $this->redirect(array_merge(['rekap-label'], Yii::$app->request->queryParams));
        }

        // 2=center text, 3=left text, 4=right decimal
        $colStyles = [2, 2, 2, 2, 3, 3, 3, 2, 2, 2, 4, 3, 2, 2];
        $colWidths = [6, 14, 18, 18, 28, 26, 24, 16, 12, 22, 14, 30, 20, 14];

        $sheets = [];
        foreach ($groups as $g) {
            $sheets[] = [
                'title' => $g['excelTitle'],
                'headers' => $g['headers'],
                'rows' => $g['rows'],
                'colStyles' => $colStyles,
                'colWidths' => $colWidths,
            ];
        }

        $suffix = $npwpFilter === 'has_npwp' ? '-ada-npwp' : ($npwpFilter === 'no_npwp' ? '-tanpa-npwp' : '');
        \backend\components\SimpleXlsxExporter::download($sheets, 'rekap-label-wo' . $suffix . '-' . date('Ymd-His') . '.xlsx');
    }

    /**
     * Build Packing_List rows from InspectingItem for WO IDs that already have inspecting data.
     */
    private function buildPackingListRowsForWoIds(array $woIds)
    {
        $headers = [
            'No. WO', 'Color', 'No. Batch', 'No. Packing', 'No Unit', 'Unit',
            'Join Piece', 'Qty Sum', 'Is Head',
            'Grade A', 'Grade B', 'Grade C', 'Grade D', 'Piece Kecil',
            'Contoh', 'Grade A+', 'Grade A*', 'Putih',
            'Lot No', 'Kode/Grade', 'Defect Input', 'Defect', 'Keterangan',
            'Qr-Data', 'ID Barang', 'Qr-Code Print at', 'Tgl Posting', 'Status',
        ];
        if (empty($woIds)) {
            return [$headers, []];
        }

        $gradeMap = [];
        foreach ((new \yii\db\Query())->from('wms_grade')->all() as $wg) {
            $gradeMap[(string)$wg['grade_from']] = (string)$wg['grade_to'];
        }

        $items = (new \yii\db\Query())
            ->select([
                'item_id' => 'ii.id',
                'inspecting_id' => 'ti.id',
                'inspecting_no' => 'ti.no',
                'wo_no' => 'w.no',
                'color' => 'ti.kombinasi',
                'no_urut' => 'ii.no_urut',
                'unit_id' => 'ti.unit',
                'join_piece' => 'ii.join_piece',
                'qty_sum' => 'ii.qty_sum',
                'is_head' => 'ii.is_head',
                'qty' => 'ii.qty',
                'grade' => 'ii.grade',
                'grade_up' => 'ii.grade_up',
                'lot_no' => 'ii.lot_no',
                'ti_lot_no' => 'ti.no_lot',
                'defect' => 'ii.defect',
                'note' => 'ii.note',
                'qr_code' => 'ii.qr_code',
                'qr_print_at' => 'ii.qr_print_at',
                'ti_date' => 'ti.date',
                'ti_status' => 'ti.status',
            ])
            ->from(['ii' => \common\models\ar\InspectingItem::tableName()])
            ->innerJoin(['ti' => \common\models\ar\TrnInspecting::tableName()], 'ti.id = ii.inspecting_id')
            ->innerJoin(['w' => TrnWo::tableName()], 'w.id = ti.wo_id')
            ->where(['ti.wo_id' => $woIds])
            ->orderBy(['ti.id' => SORT_ASC, 'ii.no_urut' => SORT_ASC, 'ii.id' => SORT_ASC])
            ->all();

        $unitLabels = [1 => 'Yard', 2 => 'Meter', 3 => 'Pcs', 4 => 'KG'];
        $gradeCols = [
            \common\models\ar\InspectingItem::GRADE_A => 0,
            \common\models\ar\InspectingItem::GRADE_B => 1,
            \common\models\ar\InspectingItem::GRADE_C => 2,
            \common\models\ar\InspectingItem::GRADE_D => 3,
            \common\models\ar\InspectingItem::GRADE_PK => 4,
            \common\models\ar\InspectingItem::GRADE_SAMPLE => 5,
            \common\models\ar\InspectingItem::GRADE_A_PLUS => 6,
            \common\models\ar\InspectingItem::GRADE_A_ASTERISK => 7,
            \common\models\ar\InspectingItem::GRADE_PUTIH => 8,
        ];

        $rows = [];
        $seqPerIns = [];
        foreach ($items as $it) {
            $insId = $it['inspecting_id'];
            $seqPerIns[$insId] = ($seqPerIns[$insId] ?? 0) + 1;
            $noPack = !empty($it['no_urut']) ? (string)$it['no_urut'] : (string)$seqPerIns[$insId];

            $gCode = $it['grade_up'] !== null ? (int)$it['grade_up'] : (int)$it['grade'];
            $grades = ['0', '0', '0', '0', '0', '0', '0', '0', '0'];
            if (isset($gradeCols[$gCode])) {
                $grades[$gradeCols[$gCode]] = (string)$it['qty'];
            }

            $qrData = !empty($it['qr_code']) ? $it['qr_code'] : ('INS-' . $insId . '-' . $it['item_id']);
            $lotVal = !empty($it['lot_no']) ? $it['lot_no'] : (!empty($it['ti_lot_no']) ? $it['ti_lot_no'] : '-');
            $batchNo = !empty($it['inspecting_no']) ? $it['inspecting_no'] : ('INS-' . $insId);

            $rows[] = array_merge(
                [
                    $it['wo_no'] ?: '-',
                    $it['color'] ?: '-',
                    $batchNo,
                    $noPack,
                    $noPack,
                    $unitLabels[(int)$it['unit_id']] ?? 'Yard',
                    $it['join_piece'] ?: '',
                    $it['qty_sum'] !== null ? (string)$it['qty_sum'] : '',
                    $it['is_head'] !== null ? (string)$it['is_head'] : '1',
                ],
                $grades,
                [
                    $lotVal,
                    $gradeMap[(string)$gCode] ?? '',
                    $it['defect'] ?: '',
                    $it['defect'] ?: '',
                    $it['note'] ?: '',
                    $qrData,
                    (string)$it['item_id'],
                    $it['qr_print_at'] ?: '',
                    $it['ti_date'] ?: date('Y-m-d'),
                    ((int)$it['ti_status'] >= 2) ? 'Posted' : 'Draft',
                ]
            );
        }

        return [$headers, $rows];
    }

    /**
     * Kirim hasil pencarian Rekap Label WO langsung ke Google Spreadsheet (wo-qr-code-{tahun}).
     * Sekaligus mengirim data InspectingItem yang sudah ada ke sheet Packing_List.
     * @param string|null $npwp_type 'has_npwp' | 'no_npwp' | null
     * @return mixed
     */
    public function actionRekapLabelSendGsheets($npwp_type = null)
    {
        $npwpFilter = in_array($npwp_type, ['has_npwp', 'no_npwp'], true) ? $npwp_type : null;
        $groups = $this->buildRekapLabelData($npwpFilter);

        if ($groups === null) {
            Yii::$app->session->setFlash('warning', 'Silakan cari Bulan WO atau Tanggal WO terlebih dahulu sebelum kirim ke Google Spreadsheet.');
            return $this->redirect(array_merge(['rekap-label'], Yii::$app->request->queryParams));
        }

        try {
            $gs = new \backend\components\GoogleSheetsSync();
            $totalRows = 0;
            $syncedInfo = [];
            $spreadsheetCache = [];
            $woIdsByYear = [];

            foreach ($groups as $g) {
                $targetFile = 'wo-qr-code-' . $g['year'];
                if (!isset($spreadsheetCache[$targetFile])) {
                    $sid = $gs->findSpreadsheetByName($targetFile);
                    if (!$sid) {
                        throw new \RuntimeException("Google Spreadsheet '{$targetFile}' tidak ditemukan atau belum di-share ke Service Account.");
                    }
                    $spreadsheetCache[$targetFile] = $sid;
                }
                $sheetTitle = $g['monthName']; // e.g. "Oktober", "November"
                $sheetTotal = $gs->upsertSheetRows($spreadsheetCache[$targetFile], $sheetTitle, $g['headers'], $g['rows']);
                $totalRows += count($g['rows']);
                $syncedInfo[] = "{$targetFile} ({$sheetTitle}: " . count($g['rows']) . " dikirim, total sheet {$sheetTotal} baris)";

                foreach (($g['woIds'] ?? []) as $wid) {
                    $woIdsByYear[$g['year']][$wid] = $wid;
                }
            }

            // Sinkronkan juga data InspectingItem yang sudah ada ke sheet Packing_List
            $totalPackSent = 0;
            foreach ($woIdsByYear as $yr => $widMap) {
                $targetFile = 'wo-qr-code-' . $yr;
                list($pkHeaders, $pkRows) = $this->buildPackingListRowsForWoIds(array_values($widMap));
                if (!empty($pkRows) && isset($spreadsheetCache[$targetFile])) {
                    $pkTotal = $gs->upsertPackingListRows($spreadsheetCache[$targetFile], 'Packing_List', $pkHeaders, $pkRows);
                    $totalPackSent += count($pkRows);
                    $syncedInfo[] = "{$targetFile} (Packing_List: " . count($pkRows) . " dikirim, total {$pkTotal} roll)";
                }
            }

            Yii::$app->session->setFlash(
                'success',
                "Berhasil mengirim {$totalRows} baris WO & {$totalPackSent} roll Packing_List ke Google Spreadsheet: " . implode(', ', $syncedInfo)
            );
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'Gagal kirim ke Google Spreadsheet: ' . $e->getMessage());
        }

        return $this->redirect(array_merge(['rekap-label'], Yii::$app->request->queryParams));
    }

    /**
     * Lists all TrnWo models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new TrnWoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single TrnWo model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $users = User::find()
            ->where(['status_notif_email' => true])
            ->andWhere(['status' => 10])
            ->orderBy(['full_name' => SORT_ASC])
            ->all();

            $userWa = User::find()
            ->where(['IS NOT', 'phone_number', null])
            ->andWhere(['status' => 10])
            ->orderBy(['full_name' => SORT_ASC])
            ->all();    

        $mo = $model->mo;
        $greige = $model->greige;

        switch ($mo->jenis_gudang){
            case TrnStockGreige::JG_WIP:
                $stockM = $greige->stock_wip;
                $bookedM = $greige->booked_wip;
                $stockLabel = 'stock WIP';
                $bookkLabel = 'booked WIP';
                $avM = $stockM - $bookedM;
                break;
            case TrnStockGreige::JG_PFP:
                $stockM = $greige->stock_pfp;
                $bookedM = $greige->booked_pfp;
                $stockLabel = 'stock PFP';
                $bookkLabel = 'booked PFP';
                $avM = $stockM - $bookedM;
                break;
            case TrnStockGreige::JG_EX_FINISH:
                $stockM = $greige->stock_ef;
                $bookedM = $greige->booked_ef;
                $stockLabel = 'stock Ex Finish';
                $bookkLabel = 'booked Ex Finish';
                $avM = $stockM - $bookedM;
                break;
            default:
                $stockM = $greige->stock;
                $bookedM = $greige->booked;
                $stockLabel = 'stock';
                $bookkLabel = 'booked';
                $avM = $greige->available;
        }


        return $this->render('view', [
            'model' => $model,
            'stockM' => $stockM,
            'bookedM' => $bookedM,
            'stockLabel' => $stockLabel,
            'bookkLabel' => $bookkLabel,
            'users' => $users,
            'userWa' => $userWa,
            'avM' => $avM
        ]);
    }

    /**
     * Creates a new TrnWo model.
     * status MO harus approved.
     * total jumlah color pada wo turunan (aktif/tidak batal) harus lebih kecil dibanding jumlah color pada mo
     * @param $mo_id
     * @return mixed
     */
    public function actionCreate($mo_id)
    {
        $model = new TrnWo(['mo_id'=>$mo_id, 'date'=>date('Y-m-d')]);

        $mo = $model->mo;
        if($mo->status != $mo::STATUS_APPROVED){
            Yii::$app->session->setFlash('error', 'Status MO tidak valid, WO tidak bisa dibuat.');
            return $this->redirect(['/trn-mo/view', 'id' => $mo_id]);
        }

        if($mo->trnWoColorsAktifQty >= $mo->colorQty){
            Yii::$app->session->setFlash('error', 'Color pada MO sudah tercukupi, WO tidak bisa dibuat. Periksa WO turunan lain nya dari MO ini untuk mengetahui sisa WO yang bisa dibuat.');
            return $this->redirect(['/trn-mo/view', 'id' => $mo_id]);
        }

        $model->sc_greige_id = $mo->sc_greige_id;
        $model->sc_id = $mo->sc_id;
        $model->marketing_id = $model->sc->marketing_id;

        $model->jenis_order = $model->sc->jenis_order;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing TrnWo model.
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
     * Ubah Lebar Kain pada TrnScGreige.
     * Syarat: WO berstatus disetujui.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUbahLebarKain($id)
    {
        if(Yii::$app->request->isAjax){
            $wo = $this->findModel($id);

            if($wo->status != $wo::STATUS_APPROVED){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa ubah lebar kain.');
            }

            $model = $wo->scGreige;

            if ($model->load(Yii::$app->request->post())) {
                if($model->save(true, ['lebar_kain'])){
                    return $this->asJson(['success' => true]);
                }

                $result = [];
                foreach ($model->getErrors() as $attribute => $errors) {
                    $result[\yii\helpers\Html::getInputId($model, $attribute)] = $errors;
                }

                return $this->asJson(['validation' => $result]);
            }

            return $this->renderAjax('ubah-lebar-kain', [
                'model' => $model,
                'wo' => $wo
            ]);
        }

        throw new MethodNotAllowedHttpException('Metode tidak diijinkan.');
    }


    /**
     * Deletes an existing TrnWo model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        TrnWoColor::deleteAll(['wo_id'=>$id]);

        $model->delete();

        return $this->redirect(['index']);
    }

    /**
     * @param $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionPosting($id){
        $model = $this->findModel($id);

        if($model->status != $model::STATUS_DRAFT){
            Yii::$app->session->setFlash('error', 'Status WO ini tidak valid, WO ini tidak bisa diposting.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        // periksa apakah wo ini sudah diisi color, jika belum maka gagalkan.
        $colExist= (new Query())->select(new Expression(1))->from(TrnWoColor::tableName())
            ->where(['wo_id'=>$model->id])
            ->exists()
        ;
        if(!$colExist){
            Yii::$app->session->setFlash('error', 'Color belum diinput, WO ini tidak bisa diposting.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->status = $model::STATUS_POSTED;
        $model->posted_at = time();
        $model->save(false, ['status', 'posted_at']);

        $notifMessage = 'Working Order ID:'.$model->id.' menunggu persetujuan Anda.';
        $notifUrl = Yii::$app->urlManager->createAbsoluteUrl(['/approval-wo/view', 'id'=>$model->id]);

        $modelNotifMeng = new TrnNotif([
            'user_id' => $model->mengetahui_id,
            'message' => $notifMessage,
            'link' => $notifUrl,
            'type' => TrnNotif::TYPE_TASK,
            'read' => false,
            'created_at' => time(),
        ]);
        $modelNotifMeng->save(false);

        $modelNotifMkt = new TrnNotif([
            'user_id' => $model->marketing_id,
            'message' => $notifMessage,
            'link' => $notifUrl,
            'type' => TrnNotif::TYPE_TASK,
            'read' => false,
            'created_at' => time(),
        ]);
        $modelNotifMkt->save(false);

        Yii::$app->session->setFlash('success', 'Posting berhasil.');
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Melakukan close terhadap MO.
     * Syarat: MO berstatus disetujui.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function actionClose($id)
    {
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);

            if($model->status != $model::STATUS_APPROVED){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa diclose.');
            }

            $post = Yii::$app->request->post('data');
            if(empty($post)){
                throw new ForbiddenHttpException('Keterangan closing harus diisi.');
            }

            $model->status = $model::STATUS_CLOSED;
            $model->closed_at = time();
            $model->closed_by = Yii::$app->user->id;
            $model->closed_note = $post;
            $model->save(false, ['status', 'closed_at', 'closed_by', 'closed_note']);

            //Jika pada MO induk semua wo anaknya sudah close, maka close otomatis MO nya
            $rowsCount = (new \yii\db\Query())
                ->select(['id'])
                ->from(TrnWo::tableName())
                ->where(['mo_id' => $model->mo_id])
                ->andWhere(['not in', 'status', [TrnWo::STATUS_BATAL, TrnWo::STATUS_CLOSED]])
                ->count('id');

            if(!($rowsCount > 0)){
                Yii::$app->db->createCommand()->update(
                    TrnMo::tableName(),
                    [
                        'status'=>TrnMo::STATUS_CLOSED,
                        'closed_at'=>time(),
                        'closed_by'=>Yii::$app->user->id,
                        'closed_note'=>'Close otomatis dari WO yang diclose manual.'
                    ],
                    'id = '.$model->mo_id
                )->execute();
            }

            return true;
        }

        throw new MethodNotAllowedHttpException('Metode tidak diijinkan.');
    }

    /**
     * Membuka kembali WO yang berstatus closed menjadi approved (status 5)
     * dan menghapus data closed (closed_at, closed_by, closed_note).
     * @param integer $id
     * @return mixed
     * @throws ForbiddenHttpException
     * @throws MethodNotAllowedHttpException
     * @throws NotFoundHttpException
     */
    public function actionReopen($id)
    {
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);

            if($model->status != $model::STATUS_CLOSED){
                throw new ForbiddenHttpException('Status tidak valid, hanya WO dengan status Closed yang bisa dibuka kembali.');
            }

            $model->status = $model::STATUS_APPROVED;
            $model->closed_at = null;
            $model->closed_by = null;
            $model->closed_note = null;
            $model->save(false, ['status', 'closed_at', 'closed_by', 'closed_note']);

            // Jika pada MO induk berstatus closed, kembalikan juga status MO ke approved
            if($model->mo->status == TrnMo::STATUS_CLOSED){
                Yii::$app->db->createCommand()->update(
                    TrnMo::tableName(),
                    [
                        'status' => TrnMo::STATUS_APPROVED,
                        'closed_at' => null,
                        'closed_by' => null,
                        'closed_note' => null,
                    ],
                    ['id' => $model->mo_id]
                )->execute();
            }

            return true;
        }

        $model = $this->findModel($id);
        if($model->status != $model::STATUS_CLOSED){
            Yii::$app->session->setFlash('error', 'Status tidak valid, hanya WO dengan status Closed yang bisa dibuka kembali.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->status = $model::STATUS_APPROVED;
        $model->closed_at = null;
        $model->closed_by = null;
        $model->closed_note = null;
        $model->save(false, ['status', 'closed_at', 'closed_by', 'closed_note']);

        if($model->mo->status == TrnMo::STATUS_CLOSED){
            Yii::$app->db->createCommand()->update(
                TrnMo::tableName(),
                [
                    'status' => TrnMo::STATUS_APPROVED,
                    'closed_at' => null,
                    'closed_by' => null,
                    'closed_note' => null,
                ],
                ['id' => $model->mo_id]
            )->execute();
        }

        Yii::$app->session->setFlash('success', 'WO berhasil dibuka kembali.');
        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionOpenKembali($id)
    {
        return $this->actionReopen($id);
    }

    /**
     * Melakukan pembatalan terhadap MO.
     * Syarat pembatalan: MO berstatus disetujui, semua wo-nya harus berstatus batal.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function actionBatal($id)
    {
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);

            if($model->status != $model::STATUS_APPROVED){
                throw new ForbiddenHttpException('Status tidak valid, tidak bisa dibatalkan.');
            }

            if($model->getTrnKartuProsesDyeingsNonPg()->count('id') > 0){
                throw new ForbiddenHttpException('Masih ada Kartu Proses Dyeing yang sedang aktif, tidak bisa dibatalkan.');
            }

            if($model->getTrnKartuProsesPrintingsNonPg()->count('id') > 0){
                throw new ForbiddenHttpException('Masih ada Kartu Proses Printing yang sedang aktif, tidak bisa dibatalkan.');
            }

            if($model->getTrnKartuProsesMaklons()->count('id') > 0){
                throw new ForbiddenHttpException('Masih ada Kartu Proses Maklon yang sedang aktif, tidak bisa dibatalkan.');
            }

            if($model->getTrnGreigeKeluarMakloon()->count('id') > 0){
                throw new ForbiddenHttpException('Sudah Ada Greige Makloon yang keluar, tidak bisa dibatalkan.');
            }

            $post = Yii::$app->request->post('data');
            if(empty($post)){
                throw new ForbiddenHttpException('Keterangan pembatalan harus diisi.');
            }

            $model->status = $model::STATUS_BATAL;
            $model->batal_at = time();
            $model->batal_by = Yii::$app->user->id;
            $model->batal_note = $post;

            $mo = $model->mo;

            if($model->jenis_order === TrnSc::JENIS_ORDER_FRESH_ORDER && $mo->jenis_gudang === TrnStockGreige::JG_FRESH){
                // jika jenis order wo === fresh dan jenis gudang mo == jg_fresh, maka update stock greige
                // kurangi booked_wo dan kembalikan available

                $greige = $model->greige;
                $greigeGroup = $greige->group;
                $totalColorsBatch = $model->colorQty;
                $totalColorsMeter = $totalColorsBatch * ($greigeGroup->qty_per_batch);

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    if(!$model->save(false)){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal menyimpan data, coba lagi.');
                    }

                    Yii::$app->db->createCommand()->update(
                        MstGreige::tableName(),
                        [
                            'available' => new \yii\db\Expression('available + ' . $totalColorsMeter),
                            'booked_wo' => new \yii\db\Expression('booked_wo - ' . $totalColorsMeter)
                        ],
                        ['id'=>$greige->id]
                    )->execute();

                    $transaction->commit();
                    return true;
                }catch (\Throwable $t){
                    $transaction->rollBack();
                    throw $t;
                }
            }

            if($model->jenis_order === TrnSc::JENIS_ORDER_MAKLOON && $mo->jenis_gudang === TrnStockGreige::JG_FRESH){
                // jika jenis order wo === Makloon dan jenis gudang mo == jg_fresh, maka update stock greige
                // kurangi booked_wo dan kembalikan available
                
                $greige = $model->greige;
                $greigeGroup = $model->scGreige->greigeGroup;
                $totalColorsBatch = $model->colorQty;
                $totalColorsMeter = $totalColorsBatch * ($greigeGroup->qty_per_batch);

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    if(!$model->save(false)){
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal menyimpan data, coba lagi.');
                    }

                    Yii::$app->db->createCommand()->update(
                        MstGreige::tableName(),
                        [
                            'available' => new \yii\db\Expression('available + ' . $totalColorsMeter),
                            'booked_wo' => new \yii\db\Expression('booked_wo - ' . $totalColorsMeter)
                        ],
                        ['id'=>$greige->id]
                    )->execute();

                    $transaction->commit();
                    return true;
                }catch (\Throwable $t){
                    $transaction->rollBack();
                    throw $t;
                }
            }
            $model->save(false, ['status', 'batal_at', 'batal_by', 'batal_note']);

            return true;
        }

        throw new MethodNotAllowedHttpException('Metode tidak diijinkan.');
    }

    /**
     * @param $id
     * @return yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionValidasiStockOff($id){
        $model = $this->findModel($id);

        if($model->validasi_stock === false){
            Yii::$app->session->setFlash('error', 'Validasi stock sudah dalam posisi nonaktif.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->validasi_stock = false;
        $model->save(false, ['validasi_stock']);

        Yii::$app->session->setFlash('success', 'Validasi stock berhasil dinonaktifkan.');
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * @param $id
     * @return yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionValidasiStockOn($id){
        $model = $this->findModel($id);

        if($model->validasi_stock){
            Yii::$app->session->setFlash('error', 'Validasi stock sudah dalam posisi aktif.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->validasi_stock = true;
        $model->save(false, ['validasi_stock']);

        Yii::$app->session->setFlash('success', 'Validasi stock berhasil diaktifkan.');
        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * @param $id
     * @return mixed
     * @throws NotAcceptableHttpException
     * @throws NotFoundHttpException
     * @throws \yii\base\InvalidConfigException
     */
    public function actionPrint($id){
        $model = $this->findModel($id);
        $mo = $model->mo;
        $scGreige = $model->scGreige;

        // get your HTML raw content without any layouts or scripts
        switch ($scGreige->process){
            case $scGreige::PROCESS_DYEING:
                $content = $this->renderPartial('print/print', ['model' => $model, 'mo'=>$mo, 'scGreige' => $scGreige]);
                $proccessName = 'Dyeing';
                break;
            case $scGreige::PROCESS_PRINTING:
                $content = $this->renderPartial('print/print', ['model' => $model, 'mo'=>$mo, 'scGreige' => $scGreige]);
                $proccessName = 'Printing';
                break;
            default:
                $procName = $scGreige::processOptions()[$scGreige->process];
                throw new NotAcceptableHttpException("Mohon maaf, untuk sementara proses \"{$procName}\" belum didukung.");
        }

        // setup kartik\mpdf\Pdf component
        $pdf = new Pdf([
            // set to use core fonts only
            'mode' => Pdf::MODE_BLANK,
            // A4 paper format
            'format' => Pdf::FORMAT_FOLIO,
            // portrait orientation
            'orientation' => Pdf::ORIENT_PORTRAIT,
            // stream to browser inline
            'destination' => Pdf::DEST_BROWSER,
            // your html content input
            'content' => $content,
            // format content from your own css file if needed or use the
            // enhanced bootstrap css built by Krajee for mPDF formatting
            //'cssFile' => '@vendor/kartik-v/yii2-mpdf/assets/kv-mpdf-bootstrap.min.css',
            //'cssFile' => Yii::$app->vendorPath.'/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
            //'cssFile' => '@webroot/css/mpdf/kv-mpdf-bootstrap.min.css',
            // any css to be embedded if required
            'cssInline' => '
                .row {
                    margin: 0px 0px 0px 0px !important;
                    padding: 0px !important;
                }
                
                .col-xs-1, .col-sm-1, .col-md-1, .col-lg-1, .col-xs-2, .col-sm-2, .col-md-2, .col-lg-2, .col-xs-3, .col-sm-3, .col-md-3, .col-lg-3, .col-xs-4, .col-sm-4, .col-md-4, .col-lg-4, .col-xs-5, .col-sm-5, .col-md-5, .col-lg-5, .col-xs-6, .col-sm-6, .col-md-6, .col-lg-6, .col-xs-7, .col-sm-7, .col-md-7, .col-lg-7, .col-xs-8, .col-sm-8, .col-md-8, .col-lg-8, .col-xs-9, .col-sm-9, .col-md-9, .col-lg-9, .col-xs-10, .col-sm-10, .col-md-10, .col-lg-10, .col-xs-11, .col-sm-11, .col-md-11, .col-lg-11, .col-xs-12, .col-sm-12, .col-md-12, .col-lg-12 {
                    border:0;
                    padding:5px 0 5px 0;
                    margin-left:-0.00001;
                }
            ',
            // set mPDF properties on the fly
            'options' => ['title' => 'Working Order - '.$model->id],
            // call mPDF methods on the fly
            'methods' => [
                //'SetHeader'=>['Krajee Report Header'],
                'SetTitle'=>'WORKING ORDER - '.$model->id,
                'SetFooter'=>['Page {PAGENO}'],
            ]
        ]);

        if($model->status == $model::STATUS_BATAL){
            //$pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| ID:'.$model->id.' (BATAL) | NO:'.$model->no;
            $pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| NO:'.$model->no.' (BATAL) | '.Yii::$app->params['kode_dokumen']['wo'];
        }else if($model->status == $model::STATUS_APPROVED){
            //$pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| ID:'.$model->id.' | NO:'.$model->no;
            $pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| NO:'.$model->no.' | '.Yii::$app->params['kode_dokumen']['wo'];
        }else if($model->status == $model::STATUS_DRAFT){
            //$pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| ID:'.$model->id.' | DRAFT';
            $pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| DRAFT | '.Yii::$app->params['kode_dokumen']['wo'];
        }else{
            //$pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| ID:'.$model->id.' | MENUNGGU PERSETUJUAN';
            $pdf->methods['SetHeader'] = 'WORKING ORDER '.$proccessName.'| MENUNGGU PERSETUJUAN | '.Yii::$app->params['kode_dokumen']['wo'];
        }

        // return the pdf output as per the destination setting
        return $pdf->render();
    }

    /**
     * Finds the TrnWo model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return TrnWo the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrnWo::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionRekapReadyColour()
    {
        $searchModel = new TrnWoColorSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // pastikan query utama menyertakan NULLS LAST
        $query = $dataProvider->query;
        $query->orderBy(new \yii\db\Expression('date_ready_colour DESC NULLS LAST'));

        return $this->render('rekap-ready-colour', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }






}