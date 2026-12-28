<?php
namespace backend\controllers;

use backend\components\PenerimaanGudangJadiHelper;
use backend\models\form\PenerimaanPackingForm;
use common\models\ar\InspectingMklBj;
use common\models\ar\InspectingMklBjSearch;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnInspecting;
use common\models\ar\TrnInspectingSearch;
use Yii;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\BaseVarDumper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class PenerimaanInspectingMklBjController extends Controller
{
    /**
     * Lists all Inspecting models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new InspectingMklBjSearch(['penerimaanMode' => true]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $currentYear = date('Y');
        $stuckCounts = [];
        for ($i = 1; $i <= 12; $i++) {
            $month = str_pad($i, 2, '0', STR_PAD_LEFT);
            $startDate = "$currentYear-$month-01";
            $endDate = date('Y-m-t', strtotime($startDate));

            // We count all items in this month that have status POSTED or POSTED_PARTIAL
            $count = InspectingMklBj::find()
                ->where(['in', 'status', [InspectingMklBj::STATUS_POSTED, InspectingMklBj::STATUS_POSTED_PARTIAL]])
                ->andWhere(['between', 'tgl_kirim', $startDate, $endDate])
                ->count();
            
            $stuckCounts[$month] = $count;
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stuckCounts' => $stuckCounts,
        ]);
    }

    /**
     * Displays a single Inspecting model.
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
     * Lists all Inspecting models.
     * @return mixed
     */
    public function actionHistory()
    {
        $searchModel = new InspectingMklBjSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->pagination->defaultPageSize = 50;
        $dataProvider->pagination->pageSizeLimit = [10, 200];

        $hasWoSearch = !empty($searchModel->wo_id) || !empty(trim($searchModel->woNo ?? ''));

        $validation = PenerimaanGudangJadiHelper::validateEitherDateRange($searchModel->tglKirimRange, $searchModel->deliveredAtRange);
        $hasValidDateRange = $validation['hasValidDateRange'];
        if ($validation['error'] !== null && !$hasWoSearch) {
            Yii::$app->session->setFlash('error', $validation['error']);
        }

        $canSearch = $hasValidDateRange || $hasWoSearch;

        $fromDeliv = $validation['penerimaan']['from'];
        $toDeliv = $validation['penerimaan']['to'];

        $pageDetails = [
            'gradeTotals' => [],
            'rowTotals' => [],
            'inspectingTotals' => [],
            'isPartialMap' => [],
            'receiptDates' => [],
        ];
        $summaryByUnit = [];

        if (!$canSearch) {
            $dataProvider->query->where('0=1');
        } else {
            PenerimaanGudangJadiHelper::applyReceiptFilter($dataProvider->query, 'MKL_BJ', 'inspecting_mkl_bj', $fromDeliv, $toDeliv);
            PenerimaanGudangJadiHelper::applyGradeSortAttributes($dataProvider->sort, 'MKL_BJ', 'inspecting_mkl_bj', $fromDeliv, $toDeliv);

            $docSubQuery = (clone $dataProvider->query)
                ->select([
                    'inspecting_mkl_bj.id',
                    'inspecting_mkl_bj.satuan AS unit',
                    'inspecting_mkl_bj.status AS doc_status',
                    'inspecting_mkl_bj.delivered_at',
                ])
                ->orderBy(null)
                ->limit(null)
                ->offset(null);

            PenerimaanGudangJadiHelper::accumulateSummary($docSubQuery, 'MKL_BJ', $fromDeliv, $toDeliv, $summaryByUnit);
            ksort($summaryByUnit);

            $models = $dataProvider->getModels();
            $ids = [];
            $statusMap = [];
            $deliveredAtMap = [];
            foreach ($models as $m) {
                $ids[] = $m->id;
                $statusMap[$m->id] = $m->status;
                $deliveredAtMap[$m->id] = $m->delivered_at;
            }

            $pageDetails = PenerimaanGudangJadiHelper::computePageDetails($ids, 'MKL_BJ', '', $fromDeliv, $toDeliv, $statusMap, $deliveredAtMap);
        }

        return $this->render('history', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'gradeTotals' => $pageDetails['gradeTotals'],
            'rowTotals' => $pageDetails['rowTotals'],
            'inspectingTotals' => $pageDetails['inspectingTotals'],
            'isPartialMap' => $pageDetails['isPartialMap'],
            'receiptDates' => $pageDetails['receiptDates'],
            'hasValidDateRange' => $canSearch,
            'summaryByUnit' => $summaryByUnit,
        ]);
    }

    /**
     * Deletes an existing Inspecting model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws yii\db\StaleObjectException
     */
    public function actionTerima($id)
    {
        $model = $this->findModel($id);
        if($model->status != $model::STATUS_POSTED && $model->status != $model::STATUS_POSTED_PARTIAL){
            Yii::$app->session->setFlash('error', 'Status tidak valid.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $nullAttributes = array_keys(array_filter($model->items, function($value) {
            return $value->qr_code === null && $value->is_head == 1;
        }));

        if(count($nullAttributes) > 0){
            Yii::$app->session->setFlash('error', 'Qr code belum di cetak, silahkan generate terlebih dahulu.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $modelPenerimaan = new PenerimaanPackingForm();

        if(Yii::$app->request->isAjax){
            if($modelPenerimaan->load(Yii::$app->request->post())){
                Yii::$app->response->format = Response::FORMAT_JSON;
                $selectedItems = [];
                foreach (Yii::$app->request->post() as $key => $value) {
                    if (strpos($key, 'cbItms-') === 0 && $value == 1) {
                        $selectedItems[] = (int)str_replace('cbItms-', '', $key);
                    }
                }

                if($modelPenerimaan->validate()){
                    $transaction = Yii::$app->db->beginTransaction();
                    try{
                        $rollsQty = [];
                        $itemsToProcess = $model->getItems()->where(['is_head' => 1])->orderBy('id ASC');
                        if(!empty($selectedItems)){
                            $itemsToProcess->andWhere(['id' => $selectedItems]);
                        }

                        foreach ($itemsToProcess->all() as $index=>$item) {
                            // Cek apakah item ini sudah pernah diterima
                            if(\common\models\ar\TrnGudangJadi::find()->where(['id_from'=>$item->id, 'trans_from'=>'MKL'])->exists()){
                                continue;
                            }

                            if(!empty($item->join_piece)) {
                                if ($item->grade_up <> NULL) {
                                    if(isset($rollsQty[$item->grade_up.'_'.$item->join_piece])) {
                                        $rollsQty[$item->grade_up.'_'.$item->join_piece]['qty'] += $item->qty_sum;
                                    } else {
                                        $rollsQty[$item->grade_up.'_'.$item->join_piece] = [
                                            'qty'=>$item->qty_sum,
                                            'grade'=>$item->grade_up,
                                            'trans_from' => 'MKL',
                                            'id_from' => $item->id,
                                            'qr_code' => $item->qr_code,
                                            'qr_code_desc' => $item->qr_code_desc
                                        ];
                                    }
                                } else {
                                    if(isset($rollsQty[$item->grade.'_'.$item->join_piece])) {
                                        $rollsQty[$item->grade.'_'.$item->join_piece]['qty'] += $item->qty_sum;
                                    } else {
                                        $rollsQty[$item->grade.'_'.$item->join_piece] = [
                                            'qty'=>$item->qty_sum,
                                            'grade'=>$item->grade,
                                            'trans_from' => 'MKL',
                                            'id_from' => $item->id,
                                            'qr_code' => $item->qr_code,
                                            'qr_code_desc' => $item->qr_code_desc
                                        ];
                                    }
                                }
                            } else {
                                $rollsQty[] = [
                                    'qty'=>$item->qty_sum,
                                    'grade'=>$item->grade_up <> NULL ? $item->grade_up : $item->grade,
                                    'trans_from' => 'MKL',
                                    'id_from' => $item->id,
                                    'qr_code' => $item->qr_code,
                                    'qr_code_desc' => $item->qr_code_desc
                                ];
                            }
                        }

                        $flag = false;
                        foreach ($rollsQty as $rollQty) {
                            if($rollQty['qty'] > 0){
                                $modelStock = new TrnGudangJadi([
                                    'jenis_gudang' => $modelPenerimaan->jenis_gudang,
                                    'wo_id' => $model->wo_id,
                                    'article' => $model->mo->article ?? null,
                                    'source' => TrnGudangJadi::SOURCE_PACKING,
                                    'source_ref' => $model->no,
                                    'unit' => $model->satuan,
                                    'qty' => $rollQty['qty'],
                                    'date' => date('Y-m-d'),
                                    'status' => TrnGudangJadi::STATUS_STOCK,
                                    'note' => 'Dari inspecting Makloon Dan Barang Jadi dengan nomor '.$model->no,
                                    'color' => $model->colorName,
                                    'grade' => $rollQty['grade'],
                                    'trans_from' => $rollQty['trans_from'],
                                    'id_from' => $rollQty['id_from'],
                                    'qr_code' => $rollQty['qr_code'],
                                    'qr_code_desc' => $rollQty['qr_code_desc']
                                ]);

                                if(!$flag = $modelStock->save(false)){
                                    $transaction->rollBack();
                                    throw new HttpException(500, 'Gagal, coba lagi. (2)');
                                }
                            }
                        }

                        $receivedItemIds = \common\models\ar\TrnGudangJadi::find()
                            ->select('id_from')
                            ->where(['id_from' => \yii\helpers\ArrayHelper::getColumn($model->items, 'id'), 'trans_from' => 'MKL'])
                            ->column();

                        $joinPieceHasReceived = [];
                        foreach ($model->items as $ii) {
                            if (!empty($ii->join_piece) && in_array($ii->id, $receivedItemIds)) {
                                $joinPieceHasReceived[$ii->join_piece] = true;
                            }
                        }

                        // Cek status penerimaan (apakah semua diterima, sebagian diterima, atau belum ada yang diterima)
                        $allReceived = true;
                        $receivedCount = 0;
                        $totalItemsCount = 0;
                        foreach ($model->items as $item) {
                            if($item->is_head == 1 && $item->qty > 0){
                                $totalItemsCount++;
                                $isReceived = in_array($item->id, $receivedItemIds);
                                if (!$isReceived && !empty($item->join_piece) && isset($joinPieceHasReceived[$item->join_piece])) {
                                    $isReceived = true;
                                }
                                if($isReceived){
                                    $receivedCount++;
                                } else {
                                    $allReceived = false;
                                }
                            }
                        }

                        if($allReceived){
                            $model->status = $model::STATUS_DELIVERED;
                            $model->delivered_by = Yii::$app->user->id;
                            $model->delivered_at = time();
                            if(!$model->save(false, ['status', 'delivered_by', 'delivered_at'])){
                                $transaction->rollBack();
                                throw new HttpException(500, 'Gagal, coba lagi. (1)');
                            }
                        } else if ($receivedCount > 0) {
                            $model->status = $model::STATUS_POSTED_PARTIAL;
                            if(!$model->save(false, ['status'])){
                                $transaction->rollBack();
                                throw new HttpException(500, 'Gagal, coba lagi. (3)');
                            }
                        }

                        $transaction->commit();
                        return ['success' => true];
                    }catch (\Throwable $t){
                        $transaction->rollBack();
                        throw $t;
                    }
                }

                $result = [];
                // The code below comes from ActiveForm::validate(). We do not need to validate the model
                // again, as it was already validated by save(). Just collect the messages.
                foreach ($modelPenerimaan->getErrors() as $attribute => $errors) {
                    $result[Html::getInputId($modelPenerimaan, $attribute)] = $errors;
                }

                return ['validation' => $result];
            }

            return $this->renderAjax('terima', [
                'model'=>$model,
                'modelPenerimaan'=>$modelPenerimaan
            ]);
        }

        throw new MethodNotAllowedHttpException('Metode tidak diijinkan.');
    }

    /**
     * Sementara tidak perlu ditolak.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function actionTolak($id)
    {
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $model = $this->findModel($id);

            if($model->status != $model::STATUS_POSTED && $model->status != $model::STATUS_POSTED_PARTIAL){
                Yii::$app->session->setFlash('error', 'Status tidak valid.');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            $rejectNote = [
                'date_time' => date('Y-m-d H:i:s'),
                'note'=> Yii::$app->request->post('data')
            ];

            if($model->delivery_reject_note !== null){
                $note = Json::decode($model->delivery_reject_note);
                $note[] = $rejectNote;
            }else{
                $note = [$rejectNote];
            }

            $model->delivered_at = null;
            $model->delivery_reject_note = Json::encode($note);
            $model->status = $model::STATUS_DRAFT;

            // Reset is_posted for all items
            \common\models\ar\InspectingMklBjItems::updateAll(['is_posted' => false], ['inspecting_id' => $model->id]);

            if($model->save(false, ['delivered_at', 'delivery_reject_note', 'status']) !== false){
                return true;
            }else{
                throw new HttpException(500, 'Gagal menolak, coba lagi.');
            }
        }

        throw new MethodNotAllowedHttpException('Method not allowed.');
    }

    /**
     * Finds the Inspecting model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return InspectingMklBj the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = InspectingMklBj::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionSyncStatus($id = null, $bulan = null, $tahun = null)
    {
        $query = \common\models\ar\InspectingMklBj::find()
            ->with('items')
            ->where(['in', 'status', [\common\models\ar\InspectingMklBj::STATUS_POSTED, \common\models\ar\InspectingMklBj::STATUS_POSTED_PARTIAL]]);
        
        if ($id !== null) {
            $query->andWhere(['id' => $id]);
        }
        
        if ($bulan !== null && $tahun !== null) {
            $startDate = $tahun . '-' . $bulan . '-01';
            $endDate = date('Y-m-t', strtotime($startDate));
            $query->andWhere(['between', 'tgl_kirim', $startDate, $endDate]);
        }

        $models = $query->all();
        $fixed = 0;
        
        $allItemIds = [];
        foreach ($models as $model) {
            foreach ($model->items as $item) {
                $allItemIds[] = $item->id;
            }
        }
        
        $allReceivedItemIds = [];
        if (!empty($allItemIds)) {
            $allReceivedItemIds = \common\models\ar\TrnGudangJadi::find()
                ->select('id_from')
                ->where(['id_from' => $allItemIds, 'trans_from' => 'MKL'])
                ->column();
            $allReceivedItemIds = array_flip($allReceivedItemIds);
        }

        foreach ($models as $model) {
            $joinPieceHasReceived = [];
            foreach ($model->items as $ii) {
                if (!empty($ii->join_piece) && isset($allReceivedItemIds[$ii->id])) {
                    $joinPieceHasReceived[$ii->join_piece] = true;
                }
            }

            $allReceived = true;
            $receivedCount = 0;
            $totalItemsCount = 0;
            foreach ($model->items as $item) {
                if($item->is_head == 1 && $item->qty > 0){
                    $totalItemsCount++;
                    $isReceived = isset($allReceivedItemIds[$item->id]);
                    if (!$isReceived && !empty($item->join_piece) && isset($joinPieceHasReceived[$item->join_piece])) {
                        $isReceived = true;
                    }
                    if($isReceived){
                        $receivedCount++;
                    } else {
                        $allReceived = false;
                    }
                }
            }

            $targetStatus = \common\models\ar\InspectingMklBj::STATUS_POSTED;
            if ($allReceived) {
                $targetStatus = \common\models\ar\InspectingMklBj::STATUS_DELIVERED;
            } elseif ($receivedCount > 0) {
                $targetStatus = \common\models\ar\InspectingMklBj::STATUS_POSTED_PARTIAL;
            }

            if ($model->status !== $targetStatus) {
                $model->status = $targetStatus;
                if ($targetStatus === \common\models\ar\InspectingMklBj::STATUS_DELIVERED) {
                    if(!$model->delivered_at) {
                        $model->delivered_at = time();
                    }
                    if(!$model->delivered_by) {
                        $model->delivered_by = Yii::$app->user->id ?? 1;
                    }
                    $model->save(false, ['status', 'delivered_at', 'delivered_by']);
                } else {
                    $model->save(false, ['status']);
                }
                $fixed++;
            }
        }

        $totalChecked = count($models);
        Yii::$app->session->setFlash('success', "Memeriksa {$totalChecked} data pada periode tersebut. Berhasil memperbaiki status {$fixed} data yang stuck.");
        return $this->redirect(['index']);
    }
}
