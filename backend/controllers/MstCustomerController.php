<?php

namespace backend\controllers;

use Yii;
use backend\components\SimpleXlsxExporter;
use common\models\ar\MstCustomer;
use common\models\ar\MstCustomerSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * MstCustomerController implements the CRUD actions for MstCustomer model.
 */
class MstCustomerController extends Controller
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
                ],
            ],
        ];
    }

    /**
     * Lists all MstCustomer models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new MstCustomerSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Export Excel (.xlsx) daftar customer yang kolom NPWP-nya kosong.
     * @return mixed
     */
    public function actionExportEmptyNpwp()
    {
        $customers = MstCustomer::find()
            ->where(['aktif' => true])
            ->andWhere(['or', ['npwp' => null], ['in', new \yii\db\Expression("TRIM(COALESCE(npwp, ''))"), ['', '-', '--']]])
            ->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        if (empty($customers)) {
            Yii::$app->session->setFlash('info', 'Tidak ada data customer aktif dengan NPWP kosong.');
            return $this->redirect(['index']);
        }

        $headers = ['#', 'ID', 'Name', 'Cust No', 'Telp', 'Fax', 'Email', 'Address', 'NPWP', 'Aktif'];
        $colStyles = [2, 2, 3, 2, 2, 2, 3, 3, 2, 2];
        $colWidths = [6, 10, 34, 16, 18, 18, 26, 40, 20, 10];

        $rows = [];
        $no = 1;
        foreach ($customers as $c) {
            $rows[] = [
                $no++,
                (string)$c['id'],
                $c['name'] ?: '-',
                $c['cust_no'] ?: '-',
                $c['telp'] ?: '-',
                $c['fax'] ?: '-',
                $c['email'] ?: '-',
                $c['address'] ?: '-',
                !empty($c['npwp']) ? $c['npwp'] : '',
                !empty($c['aktif']) ? 'Ya' : 'Tidak',
            ];
        }

        SimpleXlsxExporter::download([
            [
                'title' => 'Customer NPWP Kosong',
                'headers' => $headers,
                'rows' => $rows,
                'colStyles' => $colStyles,
                'colWidths' => $colWidths,
            ],
        ], 'customer-npwp-kosong-' . date('Ymd-His') . '.xlsx');
    }

    /**
     * Displays a single MstCustomer model.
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
     * Creates a new MstCustomer model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
{
    $model = new MstCustomer();

    if ($model->load(Yii::$app->request->post())) {
        if (empty($model->cust_no)) {
            $model->cust_no = MstCustomer::generateCustNo($model->name);
        }

        if ($model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }
    }

    return $this->render('create', [
        'model' => $model,
    ]);
}

    /**
     * Updates an existing MstCustomer model.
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
     * Deletes an existing MstCustomer model.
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
     * Finds the MstCustomer model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return MstCustomer the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = MstCustomer::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionGenerateCustNo($name)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        return ['cust_no' => MstCustomer::generateCustNo($name)];
    }

}