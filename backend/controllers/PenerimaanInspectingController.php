<?php
namespace backend\controllers;

use backend\models\form\PenerimaanPackingForm;
use common\models\ar\MstGreige;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnInspecting;
use common\models\ar\TrnInspectingSearch;
use common\models\ar\TrnSc;
use common\models\ar\TrnStockGreige;
use Yii;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class PenerimaanInspectingController extends Controller
{
    /**
     * Lists all Inspecting models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new TrnInspectingSearch(['penerimaanMode' => true]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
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
     * Deletes an existing Inspecting model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function actionTerima($id)
    {
        $model = $this->findModel($id);
        if($model->status != $model::STATUS_APPROVED && $model->status != $model::STATUS_APPROVED_PARTIAL){
            Yii::$app->session->setFlash('error', 'Status tidak valid.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $nullAttributes = array_keys(array_filter($model->inspectingItems, function($value) {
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
                        $itemsToProcess = $model->getInspectingItems()->where(['is_head' => 1])->orderBy('id ASC');
                        if(!empty($selectedItems)){
                            $itemsToProcess->andWhere(['id' => $selectedItems]);
                        }

                        foreach ($itemsToProcess->all() as $index=>$item) {
                            // Cek apakah item ini sudah pernah diterima
                            if(\common\models\ar\TrnGudangJadi::find()->where(['id_from'=>$item->id, 'trans_from'=>'INS'])->exists()){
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
                                            'trans_from' => 'INS',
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
                                            'trans_from' => 'INS',
                                            'id_from' => $item->id,
                                            'qr_code' => $item->qr_code,
                                            'qr_code_desc' => $item->qr_code_desc
                                        ];
                                    }
                                }
                            } else {
                                $rollsQty[] = [
                                    'qty'=>$item->qty_sum,
                                    'grade'=> $item->grade_up <> NULL ? $item->grade_up : $item->grade,
                                    'trans_from' => 'INS',
                                    'id_from' => $item->id,
                                    'qr_code' => $item->qr_code,
                                    'qr_code_desc' => $item->qr_code_desc
                                ];
                            }
                        }

                        foreach ($rollsQty as $rollQty) {
                            if($rollQty['qty'] > 0){
                                $modelStock = new TrnGudangJadi([
                                    'jenis_gudang' => $modelPenerimaan->jenis_gudang,
                                    'wo_id' => $model->wo_id,
                                    'article' => $model->mo->article ?? null,
                                    'source' => TrnGudangJadi::SOURCE_PACKING,
                                    'source_ref' => $model->no,
                                    'unit' => $model->unit,
                                    'qty' => $rollQty['qty'],
                                    'date' => date('Y-m-d'),
                                    'status' => TrnGudangJadi::STATUS_STOCK,
                                    'note' => 'Dari inspecting dengan nomor '.$model->no,
                                    'color' => $model->kombinasi,
                                    'grade' => $rollQty['grade'],
                                    'trans_from' => $rollQty['trans_from'],
                                    'id_from' => $rollQty['id_from'],
                                    'qr_code' => $rollQty['qr_code'],
                                    'qr_code_desc' => $rollQty['qr_code_desc']
                                ]);

                                if($model->memo_repair_id !== null){
                                    $modelMemoRepair = $model->memoRepair;
                                    $modelStock->no_memo_repair = $modelMemoRepair->no;
                                    $modelStock->note = 'Dari inspecting dengan nomor '.$model->no.' (Repair Retur Buyer '.$modelMemoRepair->returBuyer->customer->name.')';
                                }

                                if(!$modelStock->save(false)){
                                    $transaction->rollBack();
                                    throw new HttpException(500, 'Gagal, coba lagi. (2)');
                                }
                            }
                        }

                        $receivedItemIds = \common\models\ar\TrnGudangJadi::find()
                            ->select('id_from')
                            ->where(['id_from' => \yii\helpers\ArrayHelper::getColumn($model->inspectingItems, 'id'), 'trans_from' => 'INS'])
                            ->column();

                        $joinPieceHasReceived = [];
                        foreach ($model->inspectingItems as $ii) {
                            if (!empty($ii->join_piece) && in_array($ii->id, $receivedItemIds)) {
                                $joinPieceHasReceived[$ii->join_piece] = true;
                            }
                        }

                        // Cek apakah semua item sudah diterima
                        $allReceived = true;
                        foreach ($model->inspectingItems as $item) {
                            if($item->is_head == 1 && $item->qty > 0){
                                $isReceived = in_array($item->id, $receivedItemIds);
                                if (!$isReceived && !empty($item->join_piece) && isset($joinPieceHasReceived[$item->join_piece])) {
                                    $isReceived = true;
                                }
                                if(!$isReceived){
                                    $allReceived = false;
                                    break;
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

                            // ===============================
                            // UPDATE STATUS KARTU PROSES DYEING
                            // ===============================
                            if (!empty($model->kartu_process_dyeing_id)) {
                                $kp = $model->kartuProcessDyeing;
                                if ($kp !== null) {
                                    $kp->status = \common\models\ar\TrnKartuProsesDyeing::STATUS_TERIMA_GUDANG_JADI;
                                    $kp->updated_at = time();
                                    $kp->updated_by = Yii::$app->user->id;
                                    $kp->save(false, ['status', 'updated_at', 'updated_by']);
                                }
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

            if($model->status != $model::STATUS_APPROVED && $model->status != $model::STATUS_APPROVED_PARTIAL){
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
            $model->approved_by = null;
            $model->approved_at = null;

            // Reset is_posted for all items
            \common\models\ar\InspectingItem::updateAll(['is_posted' => false], ['inspecting_id' => $model->id]);

            if($model->save(false, ['delivered_at', 'delivery_reject_note', 'status', 'approved_by', 'approved_at']) !== false){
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
     * @return TrnInspecting the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrnInspecting::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionSyncStatus($id = null, $bulan = null, $tahun = null)
    {
        $query = \common\models\ar\TrnInspecting::find()
            ->with('inspectingItems')
            ->where(['in', 'status', [\common\models\ar\TrnInspecting::STATUS_APPROVED, \common\models\ar\TrnInspecting::STATUS_APPROVED_PARTIAL]]);
        
        if ($id !== null) {
            $query->andWhere(['id' => $id]);
        }
        
        if ($bulan !== null && $tahun !== null) {
            $startDate = $tahun . '-' . $bulan . '-01';
            $endDate = date('Y-m-t', strtotime($startDate));
            $query->andWhere(['between', 'date', $startDate, $endDate]);
        }

        $models = $query->all();
        $fixed = 0;
        
        $allItemIds = [];
        foreach ($models as $model) {
            foreach ($model->inspectingItems as $item) {
                $allItemIds[] = $item->id;
            }
        }
        
        $allReceivedItemIds = [];
        if (!empty($allItemIds)) {
            $allReceivedItemIds = \common\models\ar\TrnGudangJadi::find()
                ->select('id_from')
                ->where(['id_from' => $allItemIds, 'trans_from' => 'INS'])
                ->column();
            // flip for O(1) lookup
            $allReceivedItemIds = array_flip($allReceivedItemIds);
        }

        foreach ($models as $model) {
            $joinPieceHasReceived = [];
            foreach ($model->inspectingItems as $ii) {
                if (!empty($ii->join_piece) && isset($allReceivedItemIds[$ii->id])) {
                    $joinPieceHasReceived[$ii->join_piece] = true;
                }
            }

            $allReceived = true;
            foreach ($model->inspectingItems as $item) {
                if($item->is_head == 1 && $item->qty > 0){
                    $isReceived = isset($allReceivedItemIds[$item->id]);
                    if (!$isReceived && !empty($item->join_piece) && isset($joinPieceHasReceived[$item->join_piece])) {
                        $isReceived = true;
                    }
                    if(!$isReceived){
                        $allReceived = false;
                        break;
                    }
                }
            }

            if ($allReceived) {
                $model->status = \common\models\ar\TrnInspecting::STATUS_DELIVERED;
                if(!$model->delivered_at) {
                    $model->delivered_at = time();
                }
                if(!$model->delivered_by) {
                    $model->delivered_by = Yii::$app->user->id ?? 1;
                }
                $model->save(false, ['status', 'delivered_at', 'delivered_by']);
                
                if (!empty($model->kartu_process_dyeing_id)) {
                    $kp = $model->kartuProcessDyeing;
                    if ($kp !== null && $kp->status != \common\models\ar\TrnKartuProsesDyeing::STATUS_TERIMA_GUDANG_JADI) {
                        $kp->status = \common\models\ar\TrnKartuProsesDyeing::STATUS_TERIMA_GUDANG_JADI;
                        $kp->updated_at = time();
                        $kp->updated_by = Yii::$app->user->id ?? 1;
                        $kp->save(false, ['status', 'updated_at', 'updated_by']);
                    }
                }
                $fixed++;
            }
        }

        $totalChecked = count($models);
        Yii::$app->session->setFlash('success', "Memeriksa {$totalChecked} data pada periode tersebut. Berhasil menyinkronkan status {$fixed} data yang stuck ke 'Delivered'.");
        return $this->redirect(['index']);
    }
}
