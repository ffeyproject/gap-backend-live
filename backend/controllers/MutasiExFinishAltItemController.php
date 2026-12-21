<?php

namespace backend\controllers;

use Yii;
use common\models\ar\TrnGudangJadi;
use common\models\ar\MutasiExFinishAltItem;
use common\models\ar\MutasiExFinishAltItemSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * MutasiExFinishAltItemController implements the CRUD actions for MutasiExFinishAltItem model.
 */
class MutasiExFinishAltItemController extends Controller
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
                    'return-stock' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all MutasiExFinishAltItem models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new MutasiExFinishAltItemSearch(['status' => MutasiExFinishAltItem::STATUS_STOCK]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionReturnStock()
    {
        $ids = json_decode((string)Yii::$app->request->post('ids'), true);
        if (!is_array($ids) || !$ids) {
            throw new \yii\web\BadRequestHttpException('Pilih item yang akan dikembalikan.');
        }
        foreach ($ids as $id) {
            if (!filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                throw new \yii\web\BadRequestHttpException('ID item tidak valid.');
            }
        }
        $ids = array_unique($ids);
        sort($ids, SORT_NUMERIC);
        try {
            Yii::$app->db->transaction(function () use ($ids) {
                foreach ($ids as $id) {
                    $item = MutasiExFinishAltItem::findBySql(
                        'SELECT * FROM mutasi_ex_finish_alt_item WHERE id = :id FOR UPDATE',
                        [':id' => $id]
                    )->one();
                    if (!$item || (int)$item->status !== MutasiExFinishAltItem::STATUS_STOCK) {
                        throw new \DomainException("Item #{$id} sudah tidak tersedia.");
                    }
                    $stock = TrnGudangJadi::findBySql(
                        'SELECT * FROM trn_gudang_jadi WHERE id = :id FOR UPDATE',
                        [':id' => $item->gudang_jadi_id]
                    )->one();
                    if (!$stock || (int)$stock->status !== TrnGudangJadi::STATUS_MUTASI_EF) {
                        throw new \DomainException("Status Gudang Jadi untuk item #{$id} sudah berubah.");
                    }
                    if (MutasiExFinishAltItem::find()->where(['gudang_jadi_id' => $stock->id])
                        ->andWhere(['<>', 'id', $id])
                        ->andWhere(['<>', 'status', MutasiExFinishAltItem::STATUS_KEMBALI])->exists()) {
                        throw new \DomainException("Stok #{$stock->id} memiliki lebih dari satu catatan mutasi aktif.");
                    }
                    $item->status = MutasiExFinishAltItem::STATUS_KEMBALI;
                    $stock->status = TrnGudangJadi::STATUS_STOCK;
                    if (!$item->save(false, ['status']) || !$stock->save(false, ['status', 'updated_at', 'updated_by'])) {
                        throw new \DomainException("Gagal mengembalikan item #{$id}.");
                    }
                }
            });
            Yii::$app->session->setFlash('success', count($ids) . ' item kembali menjadi Stock di Gudang Jadi.');
        } catch (\DomainException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage() . ' Seluruh pengembalian dibatalkan.');
        }
        return $this->redirect(['index']);
    }

    /**
     * Displays a single MutasiExFinishAltItem model.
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
     * Creates a new MutasiExFinishAltItem model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new MutasiExFinishAltItem();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing MutasiExFinishAltItem model.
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
     * Deletes an existing MutasiExFinishAltItem model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the MutasiExFinishAltItem model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return MutasiExFinishAltItem the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = MutasiExFinishAltItem::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
