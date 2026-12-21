<?php
namespace backend\controllers;


use backend\models\form\PasswordResetRequestForm;
use backend\models\form\ResetPasswordForm;
use backend\models\form\VerifyEmailForm;
use InvalidArgumentException;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use backend\models\LoginForm;
use common\components\WhacenterService;
use common\models\ar\TrnWo;
use common\models\ar\User;
use common\models\ar\TrnSc;
use common\models\ar\InspectingMklBj;
use common\models\ar\TrnScGreige;
use yii\db\Query;
use yii\db\Expression;
use Dompdf\Dompdf;
use Dompdf\Options;
use yii\web\NotAcceptableHttpException;
use kartik\mpdf\Pdf;
use common\jobs\EmailWoJob;
use yii\web\UploadedFile;

/**
 * Site controller
 */
class SiteController extends Controller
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
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        if (!Yii::$app->user->can('Marketing')) {
            return $this->render('index', [
                'topBuyers' => [],
                'summary' => [],
                'currentYear' => date('Y'),
                'isMarketing' => false
            ]);
        }

        $marketingId = Yii::$app->user->id;
        $currentYear = date('Y');

        $pendingWo = [];
        $roles = Yii::$app->authManager->getRolesByUser($marketingId);
        $roleNames = Yii::$app->params['rbac_roles'];
        if (isset($roles[$roleNames['marketing']]) && !isset($roles[$roleNames['kabag_pmc']])
            && \mdm\admin\components\Helper::checkRoute('/approval-wo/view')
            && \mdm\admin\components\Helper::checkRoute('/approval-wo/approve')) {
            $pendingWo = (new Query())
                ->select(['wo.id', 'wo.no', 'wo.date', 'sc_no' => 'sc.no', 'buyer' => 'customer.name'])
                ->from(['wo' => TrnWo::tableName()])
                ->innerJoin(['sc' => TrnSc::tableName()], 'sc.id = wo.sc_id')
                ->leftJoin(['customer' => 'mst_customer'], 'customer.id = sc.cust_id')
                ->where([
                    'sc.marketing_id' => $marketingId,
                    'wo.status' => [TrnWo::STATUS_POSTED, TrnWo::STATUS_APV_MENNGETAHUI],
                    'wo.apv_marketing_at' => null,
                ])
                ->orderBy(['wo.date' => SORT_ASC, 'wo.id' => SORT_ASC])
                ->all();
        }

        // Query untuk mendapatkan data buyer dengan qty batch terbanyak (Tahun Ini)
        $topBuyers = (new Query())
            ->select([
                'mst_customer.name as buyer_name',
                'SUM(trn_sc_greige.qty) as total_qty_batch'
            ])
            ->from('trn_sc')
            ->innerJoin('trn_sc_greige', 'trn_sc_greige.sc_id = trn_sc.id')
            ->innerJoin('mst_customer', 'mst_customer.id = trn_sc.cust_id')
            ->where(['trn_sc.marketing_id' => $marketingId])
            ->andWhere(['not in', 'trn_sc.status', [TrnSc::STATUS_DRAFT, TrnSc::STATUS_BATAL]])
            ->andWhere(new Expression('EXTRACT(YEAR FROM "trn_sc"."date") = :year', [':year' => $currentYear]))
            ->groupBy(['mst_customer.name'])
            ->orderBy(['total_qty_batch' => SORT_DESC])
            ->all();

        // Statistik ringkasan untuk marketing (Tahun Ini)
        $summary = (new Query())
            ->select([
                'COUNT(DISTINCT trn_sc.id) as total_sc',
                'SUM(trn_sc_greige.qty) as total_qty_batch'
            ])
            ->from('trn_sc')
            ->innerJoin('trn_sc_greige', 'trn_sc_greige.sc_id = trn_sc.id')
            ->where(['trn_sc.marketing_id' => $marketingId])
            ->andWhere(['not in', 'trn_sc.status', [TrnSc::STATUS_DRAFT, TrnSc::STATUS_BATAL]])
            ->andWhere(new Expression('EXTRACT(YEAR FROM "trn_sc"."date") = :year', [':year' => $currentYear]))
            ->one();

        return $this->render('index', [
            'topBuyers' => $topBuyers,
            'summary' => $summary,
            'currentYear' => $currentYear,
            'pendingWo' => $pendingWo,
            'isMarketing' => true
        ]);
    }

    public function actionScByMonth($buyerName = null)
    {
        if (!Yii::$app->user->can('Marketing')) {
            return '';
        }

        $marketingId = Yii::$app->user->id;
        $currentYear = date('Y');

        $query = (new Query())
            ->select([
                new Expression('EXTRACT(MONTH FROM "trn_sc"."date") as bulan'),
                'COUNT(DISTINCT trn_sc.id) as total_sc',
                'SUM(trn_sc_greige.qty) as total_qty_batch'
            ])
            ->from('trn_sc')
            ->innerJoin('trn_sc_greige', 'trn_sc_greige.sc_id = trn_sc.id')
            ->innerJoin('mst_customer', 'mst_customer.id = trn_sc.cust_id')
            ->where(['trn_sc.marketing_id' => $marketingId])
            ->andWhere(['not in', 'trn_sc.status', [TrnSc::STATUS_DRAFT, TrnSc::STATUS_BATAL]])
            ->andWhere(new Expression('EXTRACT(YEAR FROM "trn_sc"."date") = :year', [':year' => $currentYear]));

        if ($buyerName) {
            $query->andWhere(['mst_customer.name' => $buyerName]);
        }

        $data = $query->groupBy([new Expression('EXTRACT(MONTH FROM "trn_sc"."date")')])
            ->orderBy(['bulan' => SORT_ASC])
            ->all();

        return $this->renderAjax('_sc_by_month', [
            'data' => $data,
            'currentYear' => $currentYear,
            'buyerName' => $buyerName
        ]);
    }

    public function actionScDetailByMonth($month, $buyerName = null)
    {
        if (!Yii::$app->user->can('Marketing')) {
            return '';
        }
        Yii::$app->session->close();

        $marketingId = Yii::$app->user->id;
        $currentYear = date('Y');

        $query = TrnSc::find()
            ->joinWith(['cust'])
            ->with([
                'trnScGreiges.greigeGroup', 
                'trnInspectings.inspectingItems', 
                'trnKirimBuyers.header',
                'trnMoColors.mo',
                'trnWoColors.wo'
            ])
            ->where(['trn_sc.marketing_id' => $marketingId])
            ->andWhere(['not in', 'trn_sc.status', [TrnSc::STATUS_DRAFT, TrnSc::STATUS_BATAL]])
            ->andWhere(new Expression('EXTRACT(YEAR FROM "trn_sc"."date") = :year', [':year' => $currentYear]))
            ->andWhere(new Expression('EXTRACT(MONTH FROM "trn_sc"."date") = :month', [':month' => $month]));

        if ($buyerName) {
            $query->andWhere(['mst_customer.name' => $buyerName]);
        }

        $models = $query->all();

        // Optimasi: Bulk fetch data MKL BJ untuk semua SC yang terpilih sekaligus
        $scIds = \yii\helpers\ArrayHelper::getColumn($models, 'id');
        if (!empty($scIds)) {
            $mklBjQtys = (new \yii\db\Query())
                ->select(['trn_wo.sc_id', 'SUM(inspecting_mkl_bj_items.qty) as total_qty'])
                ->from('inspecting_mkl_bj_items')
                ->innerJoin('inspecting_mkl_bj', 'inspecting_mkl_bj_items.inspecting_id = inspecting_mkl_bj.id')
                ->innerJoin('trn_wo', 'inspecting_mkl_bj.wo_id = trn_wo.id')
                ->where(['trn_wo.sc_id' => $scIds])
                ->andWhere(['in', 'inspecting_mkl_bj.status', [InspectingMklBj::STATUS_POSTED, InspectingMklBj::STATUS_DELIVERED]])
                ->groupBy('trn_wo.sc_id')
                ->indexBy('sc_id')
                ->all();

            foreach ($models as $model) {
                $model->mklBjQtyInjected = isset($mklBjQtys[$model->id]) ? (float)$mklBjQtys[$model->id]['total_qty'] : 0;
            }
        }

        return $this->renderAjax('_sc_detail_by_month', [
            'models' => $models,
            'month' => $month,
            'currentYear' => $currentYear,
            'buyerName' => $buyerName,
        ]);
    }



// protected function generatePdfContent($model)
// {
//     $mo = $model->mo;
//     $scGreige = $model->scGreige;

//     // âœ… Gunakan switch tanpa PROCESS_OPTIONS agar lebih aman
//     switch ($scGreige->process) {
//         case $scGreige::PROCESS_DYEING:
//             $content = $this->renderPartial('@backend/views/trn-wo/print/print', [
//                 'model' => $model,
//                 'mo' => $mo,
//                 'scGreige' => $scGreige
//             ]);
//             $processName = 'Dyeing';
//             break;
//         case $scGreige::PROCESS_PRINTING:
//             $content = $this->renderPartial('@backend/views/trn-wo/print/print', [
//                 'model' => $model,
//                 'mo' => $mo,
//                 'scGreige' => $scGreige
//             ]);
//             $processName = 'Printing';
//             break;
//         default:
//             $procName = $scGreige::processOptions()[$scGreige->process] ?? 'Unknown';
//             throw new NotAcceptableHttpException("Mohon maaf, untuk sementara proses \"{$procName}\" belum didukung.");
//     }

//     // âœ… Generate PDF sebagai string (DEST_STRING lebih cepat)
//     $pdf = new Pdf([
//         'mode' => Pdf::MODE_BLANK,
//         'format' => Pdf::FORMAT_FOLIO,
//         'orientation' => Pdf::ORIENT_PORTRAIT,
//         'destination' => Pdf::DEST_STRING,
//         'content' => $content,
//         'cssInline' => '
//             .row { margin: 0; padding: 0; }
//             [class^="col-"] { border: 0; padding: 5px 0; }
//             body { font-size: 10px; }
//         ',
//         'options' => ['title' => 'Working Order - ' . $model->id],
//         'methods' => [
//             'SetTitle' => 'WORKING ORDER - ' . $model->id,
//             'SetHeader' => ['WORKING ORDER ' . $processName . '||NO: ' . $model->no],
//             'SetFooter' => ['Page {PAGENO}'],
//         ],
//     ]);

//     return $pdf->render();
// }

    public function actionKirimEmail()
    {
        $id = Yii::$app->request->post('id');
        $emails = Yii::$app->request->post('selectedEmails', []);

        if (!$id) {
            throw new \yii\web\BadRequestHttpException('Parameter "id" tidak ditemukan.');
        }

        if (empty($emails)) {
            Yii::$app->session->setFlash('error', 'Silakan pilih setidaknya satu penerima email.');
            return $this->redirect(['trn-wo/view', 'id' => $id]);
        }

        // Kirim ke queue
        Yii::$app->queue->push(new \common\jobs\KirimEmailJob([
            'modelId' => $id,
            'emails' => $emails,
        ]));

        Yii::$app->session->setFlash('success', 'Permintaan pengiriman email telah dijadwalkan.');
        return $this->redirect(['trn-wo/view', 'id' => $id]);
    }

    /**
     * Login action.
     *
     * @return string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'main-login';

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        } else {
            $model->password = '';

            return $this->render('login', [
                'model' => $model,
            ]);
        }
    }

        public function actionKirimEmailMemo()
    {
        $id = Yii::$app->request->post('id');
        $emails = Yii::$app->request->post('selectedEmails', []);

        if (!$id) {
            throw new \yii\web\BadRequestHttpException('Parameter "id" tidak ditemukan.');
        }

        if (empty($emails)) {
            Yii::$app->session->setFlash('error', 'Silakan pilih setidaknya satu penerima email.');
            return $this->redirect(['trn-wo-memo/view', 'id' => $id]);
        }

        // Kirim ke queue
        Yii::$app->queue->push(new \common\jobs\KirimEmailMemo([
            'modelId' => $id,
            'emails' => $emails,
        ]));

        Yii::$app->session->setFlash('success', 'Permintaan pengiriman email telah dijadwalkan.');
        return $this->redirect(['trn-wo-memo/view', 'id' => $id]);
    }

    /**
     * Logout action.
     *
     * @return string
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @return string
     * @throws BadRequestHttpException
     * @throws \yii\base\Exception
     */
    public function actionVerifyEmail($token)
    {
        $this->layout = 'main-login';

        try {
            $model = new VerifyEmailForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if($model->load(Yii::$app->request->post())){
            if ($user = $model->verifyEmail()) {
                if (Yii::$app->user->login($user)) {
                    Yii::$app->session->setFlash('success', 'Your email has been confirmed!');
                    return $this->goHome();
                }
            }

            Yii::$app->session->setFlash('error', 'Sorry, we are unable to verify your account with provided token.');
        }

        return $this->render('verify-email', ['model'=>$model]);
    }

    /**
     * Requests password reset.
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        $this->layout = 'main-login';

        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');

                return $this->render('requestPasswordResetToken', [
                    'model' => new PasswordResetRequestForm(),
                ]);
            } else {
                Yii::$app->session->setFlash('error', 'Sorry, we are unable to reset password for the provided email address.');
            }
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        $this->layout = 'main-login';

        try {
            $model = new ResetPasswordForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'New password saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    public function actionProfile()
    {
        // ambil user yang sedang login
        $model = User::findOne(Yii::$app->user->id);

        if (!$model) {
            throw new NotFoundHttpException('User tidak ditemukan.');
        }
        

        // handle POST
        if ($model->load(Yii::$app->request->post())) {

            // handle upload foto
            $file = UploadedFile::getInstance($model, 'foto');
            if ($file) {
                // path folder upload
                $uploadPath = Yii::getAlias('@webroot/uploads/avatar/');
                
                // path file lama
                $oldFilePath = $uploadPath . $model->foto;

                // kalau file lama ada, hapus dulu
                if ($model->foto && file_exists($oldFilePath)) {
                    @unlink($oldFilePath);
                }

                // buat nama file baru
                $fileName = 'avatar_' . Yii::$app->user->id . '.' . $file->extension;
                $filePath = $uploadPath . $fileName;

                if ($file->saveAs($filePath)) {
                    $model->foto = $fileName;
                }
            }



            // kalau password diisi, hash password baru
            if (!empty($model->password)) {
                $model->setPassword($model->password);
            }


            // simpan model
            if ($model->save()) { // false untuk skip validation tertentu
                Yii::$app->session->setFlash('success', 'Profile berhasil diperbarui.');
                return $this->redirect(['profile']);
            }
        }

        return $this->render('profile', [
            'model' => $model,
        ]);
    }


    // public function actionKirimWa()
    // {
    //     $wa = new WhacenterService();
    //     $result = $wa->to('6285841443253')
    //         ->line('Halo, ini tes kirim WA dari Yii2')
    //         ->send();

    //     echo "<pre>";
    //     print_r($result);
    //     echo "</pre>";
    // }


    public function actionKirimWa()
{
    $id = Yii::$app->request->post('id');
    $nomorWa = Yii::$app->request->post('selectedNumbers', []);

    if (!$id) {
        throw new \yii\web\BadRequestHttpException('Parameter "id" tidak ditemukan.');
    }

    if (empty($nomorWa)) {
        Yii::$app->session->setFlash('error', 'Silakan pilih setidaknya satu nomor WhatsApp.');
        return $this->redirect(['trn-wo/view', 'id' => $id]);
    }

    // Kirim ke queue
    Yii::$app->queue->push(new \common\jobs\KirimWaJob([
        'modelId' => $id,
        'numbers' => $nomorWa,
    ]));

    Yii::$app->session->setFlash('success', 'Permintaan pengiriman WhatsApp telah dijadwalkan.');
    return $this->redirect(['trn-wo/view', 'id' => $id]);
}

public function actionKirimWaMemo()
{
    $request = Yii::$app->request;
    $memoId = $request->post('id');
    $phones = $request->post('selectedPhones', []);

    if (!$memoId) {
        throw new \yii\web\BadRequestHttpException('Parameter "id" tidak ditemukan.');
    }

    if (empty($phones)) {
        Yii::$app->session->setFlash('error', 'Silakan pilih setidaknya satu nomor WhatsApp.');
        return $this->redirect(Yii::$app->request->referrer);
    }

    // Kirim ke queue job
    Yii::$app->queue->push(new \common\jobs\KirimWaMemoJob([
        'modelId' => $memoId,  // <-- gunakan 'modelId' sesuai di job class
        'numbers' => $phones,
    ]));

    Yii::$app->session->setFlash('success', 'Permintaan pengiriman WhatsApp Memo telah dijadwalkan.');
    return $this->redirect(Yii::$app->request->referrer);
}



public function actionTestPdf()
{
    $content = 'Hello World';
    $orderFolder = Yii::getAlias('@backend/web/uploads/order');
    echo "Folder path: $orderFolder<br>";

    if (!file_exists($orderFolder)) {
        mkdir($orderFolder, 0777, true);
    }

    $pdfPath = $orderFolder . '/test.pdf';
    echo "PDF Path: $pdfPath<br>";

    $pdf = new Pdf([
        'mode' => Pdf::MODE_BLANK,
        'format' => Pdf::FORMAT_FOLIO,
        'orientation' => Pdf::ORIENT_PORTRAIT,
        'destination' => Pdf::DEST_FILE,
        'content' => $content,
        'filename' => $pdfPath,
    ]);
    $pdf->render();

    echo file_exists($pdfPath) ? 'Berhasil' : 'Gagal';
}


}