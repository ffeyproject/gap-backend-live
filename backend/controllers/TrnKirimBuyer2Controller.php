<?php

namespace backend\controllers;

use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKirimBuyer;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnKirimBuyerHeaderSearch;
use common\models\ar\TrnKirimBuyerItem;
use common\models\ar\TrnWo;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * TrnKirimBuyer2Controller implements CRUD & Pengiriman 2 (Bebas Lokal/Export & Lintas Buyer).
 */
class TrnKirimBuyer2Controller extends Controller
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
                    'scan-ambil' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Daftar seluruh pengiriman pada menu Pengiriman 2 (tanpa pemisahan tab Lokal/Export).
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new TrnKirimBuyerHeaderSearch();
        $searchModel->is_bebas = true;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $startDate = date('Y-m-01');
        $endDate = date('Y-m-d');

        $totalSjPosted = (int)TrnKirimBuyerHeader::find()
            ->where(['status' => TrnKirimBuyerHeader::STATUS_POSTED, 'is_bebas' => true])
            ->andWhere(['between', 'date', $startDate, $endDate])
            ->count();

        $itemStats = (new \yii\db\Query())
            ->select([
                'unit' => new \yii\db\Expression('COALESCE(s.unit, b.unit)'),
                'total_roll' => 'count(i.id)',
                'total_qty' => new \yii\db\Expression('COALESCE(sum(i.qty), 0)'),
            ])
            ->from(['h' => TrnKirimBuyerHeader::tableName()])
            ->innerJoin(['b' => TrnKirimBuyer::tableName()], 'b.header_id = h.id')
            ->innerJoin(['i' => TrnKirimBuyerItem::tableName()], 'i.kirim_buyer_id = b.id')
            ->leftJoin(['s' => TrnGudangJadi::tableName()], 's.id = i.stock_id')
            ->where(['h.status' => TrnKirimBuyerHeader::STATUS_POSTED, 'h.is_bebas' => true])
            ->andWhere(['between', 'h.date', $startDate, $endDate])
            ->groupBy([new \yii\db\Expression('COALESCE(s.unit, b.unit)')])
            ->all();

        $summary = [
            'total_sj' => $totalSjPosted,
            'total_roll' => 0,
            'qty_yard' => 0.0,
            'qty_meter' => 0.0,
            'qty_pcs' => 0.0,
            'qty_kg' => 0.0,
        ];

        foreach ($itemStats as $row) {
            $roll = (int)$row['total_roll'];
            $qty = (float)$row['total_qty'];
            $unit = (int)$row['unit'];

            $summary['total_roll'] += $roll;
            switch ($unit) {
                case MstGreigeGroup::UNIT_YARD:
                    $summary['qty_yard'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_METER:
                    $summary['qty_meter'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_PCS:
                    $summary['qty_pcs'] += $qty;
                    break;
                case MstGreigeGroup::UNIT_KILOGRAM:
                    $summary['qty_kg'] += $qty;
                    break;
            }
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Detail Pengiriman 2 & pemilihan stok Gudang Jadi (lintas buyer, khusus siap_kirim_type = 2).
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $siapKirimBy = Yii::$app->request->get('siap_kirim_by', '');

        $qStocks = TrnGudangJadi::find()
            ->joinWith(['wo.mo.scGreige.sc.cust', 'siapKirimByUser'])
            ->where([
                'trn_gudang_jadi.status' => TrnGudangJadi::STATUS_SIAP_KIRIM,
                'trn_gudang_jadi.siap_kirim_type' => TrnGudangJadi::SIAP_KIRIM_TYPE_2,
            ]);

        if ($siapKirimBy !== '' && $siapKirimBy !== null) {
            $qStocks->andWhere(['trn_gudang_jadi.siap_kirim_by' => (int)$siapKirimBy]);
        }

        $qStocks->orderBy('trn_gudang_jadi.id');

        $providerStock = new ActiveDataProvider([
            'query' => $qStocks,
            'pagination' => false,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_ASC,
                ],
            ],
        ]);

        // Daftar user yang menyiapkan stok Pengiriman 2
        $preparersRaw = (new \yii\db\Query())
            ->select(['u.id', 'u.full_name'])
            ->distinct()
            ->from(['gj' => TrnGudangJadi::tableName()])
            ->innerJoin(['u' => 'user'], 'gj.siap_kirim_by = u.id')
            ->where([
                'gj.status' => TrnGudangJadi::STATUS_SIAP_KIRIM,
                'gj.siap_kirim_type' => TrnGudangJadi::SIAP_KIRIM_TYPE_2,
            ])
            ->orderBy(['u.full_name' => SORT_ASC])
            ->all();
        $preparerOptions = ArrayHelper::map($preparersRaw, 'id', 'full_name');

        $dataProviderKirimBuyer = new ActiveDataProvider([
            'query' => $model->getTrnKirimBuyers(),
            'pagination' => false,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_ASC,
                ],
            ],
        ]);

        return $this->render('view', [
            'model' => $model,
            'providerStock' => $providerStock,
            'dataProviderKirimBuyer' => $dataProviderKirimBuyer,
            'siapKirimBy' => $siapKirimBy,
            'preparerOptions' => $preparerOptions,
        ]);
    }

    /**
     * Buat Draft Surat Jalan Pengiriman 2.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new TrnKirimBuyerHeader([
            'date' => date('Y-m-d'),
            'is_bebas' => true,
            'is_export' => false,
            'is_resmi' => true,
        ]);

        if ($model->load(Yii::$app->request->post())) {
            $model->is_bebas = true;
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Ubah Draft Surat Jalan Pengiriman 2.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $model->is_bebas = true;
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Ambil item stok ke Draft SJ Pengiriman 2.
     * @param integer $id
     * @return mixed
     */
    public function actionAmbil($id)
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);
            if ($model->status !== $model::STATUS_DRAFT) {
                throw new ForbiddenHttpException('Status tidak valid, sudah diposting.');
            }

            $datas = Yii::$app->request->post('formData');
            if (empty($datas) || !is_array($datas)) {
                throw new ForbiddenHttpException('Tidak ada item yang dipilih.');
            }

            return $this->processAddStocksToHeader($model, $datas);
        }

        throw new ForbiddenHttpException('Not allowed');
    }

    /**
     * Scan QR Code / ID Stock langsung untuk ditambahkan ke Draft SJ Pengiriman 2.
     * @param integer $id
     * @return array
     */
    public function actionScanAmbil($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = $this->findModel($id);
        if ($model->status !== $model::STATUS_DRAFT) {
            return ['success' => false, 'message' => 'Status tidak valid, dokumen sudah diposting.'];
        }

        $code = trim((string)Yii::$app->request->post('code', ''));
        if ($code === '') {
            return ['success' => false, 'message' => 'Silakan masukkan atau scan QR Code / ID Stock.'];
        }

        $stockQuery = TrnGudangJadi::find()->where(['qr_code' => $code]);
        if (ctype_digit($code)) {
            $stockQuery->orWhere(['id' => (int)$code]);
        }
        $stock = $stockQuery->one();

        if ($stock === null) {
            return ['success' => false, 'message' => 'Data stok tidak ditemukan untuk kode: ' . $code];
        }

        if ((int)$stock->status !== TrnGudangJadi::STATUS_SIAP_KIRIM) {
            return ['success' => false, 'message' => 'Stok #' . $stock->id . ' tidak berstatus Siap Kirim (status saat ini: ' . $stock->statusName . ').'];
        }

        if ((int)$stock->siap_kirim_type === TrnGudangJadi::SIAP_KIRIM_TYPE_1) {
            return ['success' => false, 'message' => 'Stok #' . $stock->id . ' ditandai khusus untuk Pengiriman 1.'];
        }

        try {
            $this->processAddStocksToHeader($model, [$stock->id]);
            return ['success' => true, 'message' => 'Stok #' . $stock->id . ' berhasil ditambahkan.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Simpan daftar ID stok Gudang Jadi ke TrnKirimBuyer + TrnKirimBuyerItem secara atomik.
     * @param TrnKirimBuyerHeader $model
     * @param array $stockIds
     * @return bool
     * @throws ForbiddenHttpException
     * @throws HttpException
     */
    protected function processAddStocksToHeader(TrnKirimBuyerHeader $model, array $stockIds)
    {
        /* @var $stocks TrnGudangJadi[] */
        $stocks = TrnGudangJadi::find()->where(['id' => $stockIds])->all();
        if (empty($stocks)) {
            throw new ForbiddenHttpException('Data stok tidak ditemukan.');
        }

        $wos = [];
        $invalidStocks = [];
        foreach ($stocks as $stock) {
            if ((int)$stock->status !== TrnGudangJadi::STATUS_SIAP_KIRIM) {
                $invalidStocks[] = $stock->id . ' (' . $stock->statusName . ')';
                continue;
            }
            if ((int)$stock->siap_kirim_type === TrnGudangJadi::SIAP_KIRIM_TYPE_1) {
                $invalidStocks[] = $stock->id . ' (Khusus Pengiriman 1)';
                continue;
            }

            $wo = $stock->wo;
            $woKey = $wo ? $wo->no : ('WO-' . $stock->wo_id);
            if (isset($wos[$woKey])) {
                $wos[$woKey]['items'][] = $stock;
            } else {
                $wos[$woKey]['wo'] = $wo;
                $wos[$woKey]['items'] = [$stock];
            }
        }

        if (!empty($invalidStocks)) {
            throw new ForbiddenHttpException('Salah satu stok tidak valid: ' . implode(', ', $invalidStocks));
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ($wos as $woData) {
                /* @var $woModel TrnWo */
                $woModel = $woData['wo'];

                $modelKirimBuyer = TrnKirimBuyer::findOne([
                    'header_id' => $model->id,
                    'wo_id' => $woModel->id,
                ]);

                if ($modelKirimBuyer === null) {
                    $modelKirimBuyer = new TrnKirimBuyer([
                        'header_id' => $model->id,
                        'sc_id' => $woModel->sc_id,
                        'sc_greige_id' => $woModel->sc_greige_id,
                        'mo_id' => $woModel->mo_id,
                        'wo_id' => $woModel->id,
                        'nama_kain_alias' => $woModel->greige ? $woModel->greige->nama_kain : '-',
                        'unit' => $woData['items'][0]['unit'],
                    ]);

                    $kmColor = '-';
                    if (!empty($modelKirimBuyer->wo->trnWoColors)) {
                        $kmColor = $modelKirimBuyer->wo->trnWoColors[0]->moColor->color;
                    }
                    $noPo = ($modelKirimBuyer->sc && $modelKirimBuyer->sc->no_po) ? $modelKirimBuyer->sc->no_po : '-';
                    $modelKirimBuyer->note = $noPo . ' ' . $kmColor;

                    if (!$modelKirimBuyer->save(false)) {
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi. (1)');
                    }
                }

                foreach ($woData['items'] as $item) {
                    /* @var $item TrnGudangJadi */
                    // Penguncian atomik agar tidak bentrok jika ada proses bersamaan
                    $updatedRows = TrnGudangJadi::updateAll(
                        ['status' => TrnGudangJadi::STATUS_SURAT_JALAN],
                        ['id' => $item->id, 'status' => TrnGudangJadi::STATUS_SIAP_KIRIM]
                    );
                    if ($updatedRows < 1) {
                        $transaction->rollBack();
                        throw new ForbiddenHttpException('Stok #' . $item->id . ' baru saja diambil oleh pengiriman lain.');
                    }

                    $modelKirimBuyerItem = new TrnKirimBuyerItem([
                        'kirim_buyer_id' => $modelKirimBuyer->id,
                        'stock_id' => $item->id,
                        'qty' => $item->qty,
                        'note' => '-',
                    ]);

                    if (!$modelKirimBuyerItem->save(false)) {
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi. (2)');
                    }
                }
            }

            $transaction->commit();
            return true;
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Kembalikan item terpilih dari Draft SJ Pengiriman 2 ke status Siap Kirim.
     * @param integer $id
     * @return mixed
     */
    public function actionKembalikan($id)
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);
            if ($model->status !== $model::STATUS_DRAFT) {
                throw new ForbiddenHttpException('Status tidak valid, sudah diposting.');
            }

            $datas = Yii::$app->request->post('formData');
            $items = TrnKirimBuyerItem::find()->where(['id' => $datas])->all();
            if (empty($items)) {
                throw new ForbiddenHttpException('Tidak ada item dipilih.');
            }

            $kirimBuyerIds = [];
            $kirimBuyerItemIds = [];
            $modelsStock = [];
            foreach ($items as $trnKirimBuyerItem) {
                $kirimBuyerItemIds[] = $trnKirimBuyerItem->id;
                if ($trnKirimBuyerItem->stock) {
                    $modelsStock[] = $trnKirimBuyerItem->stock;
                }
                if (!in_array($trnKirimBuyerItem->kirim_buyer_id, $kirimBuyerIds)) {
                    $kirimBuyerIds[] = $trnKirimBuyerItem->kirim_buyer_id;
                }
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                foreach ($modelsStock as $modelStock) {
                    $modelStock->status = TrnGudangJadi::STATUS_SIAP_KIRIM;
                    $modelStock->siap_kirim_type = TrnGudangJadi::SIAP_KIRIM_TYPE_2;
                    if (!$modelStock->save(false, ['status', 'siap_kirim_type'])) {
                        $transaction->rollBack();
                        throw new HttpException(500, 'Gagal memproses, coba lagi. (3)');
                    }
                }

                TrnKirimBuyerItem::deleteAll(['id' => $kirimBuyerItemIds]);

                $kirimBuyerIdsToDelete = [];
                foreach ($kirimBuyerIds as $kbId) {
                    if (TrnKirimBuyerItem::find()->where(['kirim_buyer_id' => $kbId])->count('id') < 1) {
                        $kirimBuyerIdsToDelete[] = $kbId;
                    }
                }
                if (!empty($kirimBuyerIdsToDelete)) {
                    TrnKirimBuyer::deleteAll(['id' => $kirimBuyerIdsToDelete]);
                }

                $transaction->commit();
                return true;
            } catch (\Throwable $t) {
                $transaction->rollBack();
                throw $t;
            }
        }

        throw new ForbiddenHttpException('Not allowed');
    }

    /**
     * Input / hapus No. Bal pada item terpilih.
     * @param integer $id
     * @return mixed
     */
    public function actionSetNoBal($id)
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $model = $this->findModel($id);
            if ($model->status !== $model::STATUS_DRAFT) {
                throw new ForbiddenHttpException('Status tidak valid, sudah diposting.');
            }

            $datas = Yii::$app->request->post('formData');
            $noBal = Yii::$app->request->post('no_bal');

            if (empty($datas) || !is_array($datas)) {
                throw new ForbiddenHttpException('Tidak ada item yang dipilih.');
            }

            $valueToSave = ($noBal !== null && trim($noBal) !== '') ? trim($noBal) : null;
            TrnKirimBuyerItem::updateAll(['no_bal' => $valueToSave], ['id' => $datas]);
            return true;
        }

        throw new ForbiddenHttpException('Not allowed');
    }

    /**
     * Hapus Draft SJ Pengiriman 2 dan kembalikan stok ke Siap Kirim (Pengiriman 2).
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        if ($model->status !== $model::STATUS_DRAFT) {
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk dihapus.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $kirimBuyerIds = ArrayHelper::getColumn($model->trnKirimBuyers, 'id');
        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    if ($stock !== null) {
                        $stock->status = TrnGudangJadi::STATUS_SIAP_KIRIM;
                        $stock->siap_kirim_type = TrnGudangJadi::SIAP_KIRIM_TYPE_2;
                        if (!$stock->save(false, ['status', 'siap_kirim_type'])) {
                            $transaction->rollBack();
                            Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (1)');
                            return $this->redirect(['view', 'id' => $model->id]);
                        }
                    }
                }
            }

            if (!empty($kirimBuyerIds)) {
                TrnKirimBuyerItem::deleteAll(['kirim_buyer_id' => $kirimBuyerIds]);
                TrnKirimBuyer::deleteAll(['id' => $kirimBuyerIds]);
            }

            if (!$model->delete()) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (3)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Data berhasil dihapus.');
            return $this->redirect(['index']);
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Posting SJ Pengiriman 2 -> generate nomor SJ & ubah status stok menjadi OUT.
     * @param integer $id
     * @return mixed
     */
    public function actionPosting($id)
    {
        $model = $this->findModel($id);
        if ($model->status !== $model::STATUS_DRAFT) {
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk diposting.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->status = $model::STATUS_POSTED;
        if (empty($model->no)) {
            $model->setNomor();
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$model->save(false, ['status', 'no_urut', 'no'])) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (1)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    if ($stock !== null) {
                        $stock->status = TrnGudangJadi::STATUS_OUT;
                        if (!$stock->save(false, ['status'])) {
                            $transaction->rollBack();
                            Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (2)');
                            return $this->redirect(['view', 'id' => $model->id]);
                        }
                    }
                }
            }

            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Posting berhasil.');
            return $this->redirect(['view', 'id' => $model->id]);
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * Unposting SJ Pengiriman 2 -> kembalikan ke Draft & stok ke STATUS_SURAT_JALAN.
     * @param integer $id
     * @return mixed
     */
    public function actionUnposting($id)
    {
        $model = $this->findModel($id);
        if ($model->status !== $model::STATUS_POSTED) {
            Yii::$app->session->setFlash('error', 'Status tidak valid, hanya data yang sudah diposting yang dapat di-unpost.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $model->status = $model::STATUS_DRAFT;
            if (!$model->save(false, ['status'])) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (1)');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            foreach ($model->trnKirimBuyers as $trnKirimBuyer) {
                foreach ($trnKirimBuyer->trnKirimBuyerItems as $trnKirimBuyerItem) {
                    $stock = $trnKirimBuyerItem->stock;
                    if ($stock !== null) {
                        $stock->status = TrnGudangJadi::STATUS_SURAT_JALAN;
                        if (!$stock->save(false, ['status'])) {
                            $transaction->rollBack();
                            Yii::$app->session->setFlash('error', 'Gagal memproses, coba lagi. (2)');
                            return $this->redirect(['view', 'id' => $model->id]);
                        }
                    }
                }
            }

            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Unposting berhasil.');
            return $this->redirect(['view', 'id' => $model->id]);
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }
    }

    /**
     * @param integer $id
     * @return TrnKirimBuyerHeader
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = TrnKirimBuyerHeader::findOne(['id' => $id, 'is_bebas' => true])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
