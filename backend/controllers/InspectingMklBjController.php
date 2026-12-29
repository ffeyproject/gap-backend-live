<?php

namespace backend\controllers;

use backend\models\form\InspectingMklBjHeaderForm;
use backend\models\form\InspectingMklBjItemsForm;
use common\models\ar\DefectInspectingItem;
use kartik\mpdf\Pdf;
use backend\components\SinglePagePdf;
use Yii;
use common\models\ar\TrnGudangJadi;
use common\models\ar\InspectingMklBjItems;
use common\models\ar\InspectingMklBj;
use common\models\ar\InspectingMklBjSearch;
use common\models\ar\TrnScGreige;
use common\models\ar\MstGreigeGroup;
use yii\base\BaseObject;
use yii\db\Query;
use common\models\ar\MstKodeDefect;
use yii\helpers\ArrayHelper;
use yii\helpers\BaseVarDumper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * InspectingMklBjController implements the CRUD actions for InspectingMklBj model.
 */
class InspectingMklBjController extends Controller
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
                    'set-diterima-gudang-jadi' => ['POST'],
                    'update-lot-no' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Mengubah status inspecting makloon/barang jadi menjadi "Diterima Gudang Jadi" untuk
     * seluruh data hasil filter pada grid (wajib memfilter Tanggal Kirim).
     * Hanya data berstatus Posted / Posted Partial yang diproses.
     */
    public function actionSetDiterimaGudangJadi()
    {
        $params = Yii::$app->request->queryParams;
        $searchModel = new InspectingMklBjSearch();
        $dataProvider = $searchModel->search($params);

        if (empty($searchModel->tglKirimRange)) {
            Yii::$app->session->setFlash('error', 'Filter Tanggal Kirim wajib diisi terlebih dahulu.');
            return $this->redirect(['index']);
        }

        $query = clone $dataProvider->query;
        $query->orderBy(null)->andWhere(['in', 'inspecting_mkl_bj.status', [
            InspectingMklBj::STATUS_POSTED,
            InspectingMklBj::STATUS_POSTED_PARTIAL,
        ]]);

        $ids = array_unique($query->select('inspecting_mkl_bj.id')->column());
        $count = 0;

        if (!empty($ids)) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                foreach (InspectingMklBj::find()->where(['id' => $ids])->each(100) as $model) {
                    /* @var $model InspectingMklBj */
                    $model->status = InspectingMklBj::STATUS_DELIVERED;
                    if (!$model->delivered_at) {
                        $model->delivered_at = time();
                    }
                    if (!$model->delivered_by) {
                        $model->delivered_by = Yii::$app->user->id;
                    }
                    if (!$model->save(false, ['status', 'delivered_at', 'delivered_by'])) {
                        throw new HttpException(500, 'Gagal mengubah status inspecting ID ' . $model->id);
                    }
                    $count++;
                }
                $transaction->commit();
            } catch (\Throwable $t) {
                $transaction->rollBack();
                throw $t;
            }
        }

        Yii::$app->session->setFlash('success',
            "Berhasil mengubah {$count} data menjadi 'Diterima Gudang Jadi' (Tanggal Kirim: {$searchModel->tglKirimRange})."
        );

        return $this->redirect(array_merge(['index'], $params));
    }

    /**
     * Lists all InspectingMklBj models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new InspectingMklBjSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $dataProvider->query->orderBy(['id' => SORT_DESC]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single InspectingMklBj model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        if ($model->status != InspectingMklBj::STATUS_DRAFT) {
            $hasUnposted = InspectingMklBjItems::find()->where(['inspecting_id' => $model->id, 'is_posted' => false])->exists();
            $hasUnreceivedHead = InspectingMklBjItems::find()
                ->alias('it')
                ->leftJoin('trn_gudang_jadi gj', 'gj.id_from = it.id AND gj.trans_from = \'MKL\'')
                ->where(['it.inspecting_id' => $model->id, 'it.is_head' => 1])
                ->andWhere(['gj.id' => null])
                ->exists();

            if ($hasUnposted || $hasUnreceivedHead) {
                if ($model->status != InspectingMklBj::STATUS_POSTED_PARTIAL) {
                    $model->status = InspectingMklBj::STATUS_POSTED_PARTIAL;
                    $model->save(false, ['status']);
                }
            } else {
                if ($model->status != InspectingMklBj::STATUS_DELIVERED) {
                    $model->status = InspectingMklBj::STATUS_DELIVERED;
                    $model->save(false, ['status']);
                }
            }
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new InspectingMklBj model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     * @throws HttpException
     * @throws \Throwable
     * @throws yii\db\Exception
     */
    public function actionCreate()
    {
        $model = new InspectingMklBj();
        $modelItem = new InspectingMklBjItems();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            if ($model->load(Yii::$app->request->post())) {
                if ($model->validate()) {
                    foreach ($model->getBehaviors() as $name => $behavior) {
                        if ($behavior instanceof \yii\behaviors\BlameableBehavior) {
                            $model->detachBehavior($name);
                        }
                    }
                    if (empty($model->created_by)) {
                        $model->created_by = (int)Yii::$app->user->id;
                    }
                    $model->updated_by = (int)Yii::$app->user->id;

                    $transaction = Yii::$app->db->beginTransaction();
                    try {
                        if (!($flag = $model->save(false))) {
                            throw new HttpException(500, 'Gagal menyimpan header.');
                        }

                        // =============================
                        // Simpan semua item baru
                        // =============================
                        $dataItems = Json::decode(Yii::$app->request->post('items'));

                        foreach ($dataItems as $item) {
                            $modelItem = new InspectingMklBjItems([
                                'inspecting_id' => $model->id,
                                'no_urut' => $item['no_urut'] ?? null,
                                'grade' => $item['grade'],
                                'defect' => $item['defect'],
                                'lot_no' => $item['lot_no'],
                                'join_piece' => $item['join_piece'],
                                'qty' => $item['qty'],
                                'note' => $item['note'],
                            ]);

                            if (!($flag = $modelItem->save(false))) {
                                throw new HttpException(500, 'Gagal menyimpan item.');
                            }

                            if (!empty($item['defect'])) {
                                $defects = explode(',', $item['defect']);
                                foreach ($defects as $defectNoUrut) {
                                    $mstDefect = MstKodeDefect::findOne(['no_urut' => trim($defectNoUrut)]);
                                    if ($mstDefect) {
                                        $defectItem = new DefectInspectingItem([
                                            'inspecting_mklbj_item_id' => $modelItem->id,
                                            'mst_kode_defect_id' => $mstDefect->id,
                                            'meterage' => $modelItem->qty,
                                            'point' => 0,
                                        ]);
                                        if (!$defectItem->save(false)) {
                                            throw new HttpException(500, 'Gagal simpan defect item.');
                                        }
                                    }
                                }
                            }
                        }

                        // =============================
                        // Rehitung qty_sum, qty_count, is_head
                        // =============================
                        $query = InspectingMklBjItems::find();
                        $itemsInInspect = $query->where(['inspecting_id' => $model->id])->all();

                        foreach ($itemsInInspect as $row) {
                            $qtyCount = $query->where([
                                'join_piece' => $row->join_piece,
                                'inspecting_id' => $model->id
                            ])->count();

                            $isHead = $query->orderBy(['is_head' => SORT_DESC, 'id' => SORT_ASC])
                                ->where(['join_piece' => $row->join_piece, 'inspecting_id' => $model->id])
                                ->andWhere(['<>', 'join_piece', ""])
                                ->one();

                            $qtySum = $query->where([
                                'join_piece' => $row->join_piece,
                                'inspecting_id' => $model->id
                            ])->sum('qty');

                            $row->qty_sum = ($isHead && ($isHead['id'] != $row['id']))
                                ? null
                                : (($row->join_piece == null || $row->join_piece == "")
                                    ? $row->qty
                                    : $qtySum);

                            $row->is_head = ($isHead && ($isHead['id'] != $row['id'])) ? 0 : 1;

                            // ⚠️ Hapus pembuatan QR otomatis
                            // $row->qr_code = 'MKL-' . $row->inspecting_id . '-' . $row->id;

                            $row->qty_count = ($isHead && ($isHead['id'] != $row['id']))
                                ? 0
                                : (($row->join_piece == null || $row->join_piece == "")
                                    ? 1
                                    : $qtyCount);

                            $row->save(false);
                        }

                        if ($flag) {
                            $transaction->commit();
                            return ['success' => true, 'redirect' => Url::to(['view', 'id' => $model->id])];
                        }

                    } catch (\Throwable $t) {
                        $transaction->rollBack();
                        throw $t;
                    }
                }

                // =============================
                // Jika validasi gagal
                // =============================
                $result = [];
                foreach ($model->getErrors() as $attribute => $errors) {
                    $result[Html::getInputId($model, $attribute)] = $errors;
                }
                return ['validation' => $result];
            }
        }

        return $this->render('create', [
            'model' => $model,
            'modelItem' => $modelItem
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $modelItem = new InspectingMklBjItems();

        $hasDraftItems = \common\models\ar\InspectingMklBjItems::find()->where(['inspecting_id' => $model->id, 'is_posted' => false])->exists();

        $hasPostedItemsNotReceived = \common\models\ar\InspectingMklBjItems::find()
            ->alias('it')
            ->leftJoin('trn_gudang_jadi gj', 'gj.id_from = it.id AND gj.trans_from = \'MKL\'')
            ->where(['it.inspecting_id' => $model->id, 'it.is_head' => 1, 'it.is_posted' => true])
            ->andWhere(['gj.id' => null])
            ->exists();

        if ($model->status != $model::STATUS_DRAFT && !$hasPostedItemsNotReceived && !$hasDraftItems) {
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk diupdate.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        // Ambil item dengan urutan no_urut ASC (NULL terakhir)
        $items = ArrayHelper::toArray(
            $model->getItems()
                ->orderBy([
                    new \yii\db\Expression('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END'),
                    'no_urut' => SORT_ASC,
                    'id' => SORT_ASC
                ])
                ->all(),
            [
                'common\models\ar\InspectingMklBjItems' => [
                    'id',
                    'inspecting_id',
                    'no_urut',
                    'grade',
                    'gradeLabel',
                    'qty',
                    'join_piece',
                    'lot_no',
                    'defect',
                    'note',
                    'is_head',
                    'qr_code',
                ],
            ]
        );

        $receivedItemIds = \common\models\ar\TrnGudangJadi::find()
            ->select('id_from')
            ->where(['id_from' => array_column($items, 'id'), 'trans_from' => 'MKL'])
            ->column();

        $joinPieceHasReceived = [];
        foreach ($items as $ii) {
            if (!empty($ii['join_piece']) && in_array($ii['id'], $receivedItemIds)) {
                $joinPieceHasReceived[$ii['join_piece']] = true;
            }
        }

        foreach ($items as &$it) {
            $isReceived = in_array($it['id'], $receivedItemIds) || $it['qty'] <= 0;
            if (!$isReceived && !empty($it['join_piece']) && isset($joinPieceHasReceived[$it['join_piece']])) {
                $isReceived = true;
            }
            $it['is_received'] = $isReceived;
        }
        unset($it);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            if ($model->load(Yii::$app->request->post())) {
                if ($model->validate()) {
                    foreach ($model->getBehaviors() as $name => $behavior) {
                        if ($behavior instanceof \yii\behaviors\BlameableBehavior) {
                            $model->detachBehavior($name);
                        }
                    }
                    if (empty($model->created_by)) {
                        $model->created_by = (int)Yii::$app->user->id;
                    }
                    $model->updated_by = (int)Yii::$app->user->id;

                    $transaction = Yii::$app->db->beginTransaction();
                    try {
                        if (!($flag = $model->save(false))) {
                            throw new HttpException(500, 'Gagal menyimpan header.');
                        }

                        // Ambil semua item dari request
                        $dataItems = Json::decode(Yii::$app->request->post('items', '[]'));
                        $existingItems = InspectingMklBjItems::find()
                            ->where(['inspecting_id' => $model->id])
                            ->indexBy('id')
                            ->all();

                        $processedIds = [];
                        foreach ($dataItems as $item) {
                            if (!empty($item['id'])) {
                                $processedIds[] = $item['id'];
                            }
                        }

                        // Hapus item yang tidak ada di frontend
                        $toDelete = array_diff(array_keys($existingItems), $processedIds);
                        if (!empty($toDelete)) {
                            DefectInspectingItem::deleteAll(['inspecting_mklbj_item_id' => $toDelete]);
                            InspectingMklBjItems::deleteAll(['id' => $toDelete]);
                        }

                        // Dapatkan nomor urut terakhir di DB
                        $lastNoUrut = (int) InspectingMklBjItems::find()
                            ->where(['inspecting_id' => $model->id])
                            ->max('no_urut');

                        foreach ($dataItems as $item) {
                            // Jika item baru (id = 0)
                            if ((int)$item['id'] === 0) {
                                // Jika grade SAMPLE → biarkan NULL
                                if ($item['grade'] == InspectingMklBjItems::GRADE_SAMPLE) {
                                    $noUrut = null;
                                } else {
                                    $noUrut = !empty($item['no_urut'])
                                        ? $item['no_urut']
                                        : $lastNoUrut + 1;

                                    $lastNoUrut = max($lastNoUrut, $noUrut);
                                }

                                $lastNoUrut = max($lastNoUrut, $noUrut);

                                $newItem = new InspectingMklBjItems([
                                    'inspecting_id' => $model->id,
                                    'no_urut' => $noUrut,
                                    'grade' => $item['grade'],
                                    'defect' => $item['defect'],
                                    'lot_no' => $item['lot_no'],
                                    'join_piece' => $item['join_piece'],
                                    'qty' => $item['qty'],
                                    'note' => $item['note'],
                                ]);
                                $newItem->save(false);
                                $targetItem = $newItem;
                            } else {
                                // Update item lama
                                $existing = $this->findItem($item['id']);
                                // Jika SAMPLE → pastikan NULL
                                if ($item['grade'] == InspectingMklBjItems::GRADE_SAMPLE) {
                                    $existing->no_urut = null;
                                } else {
                                    $existing->no_urut = !empty($item['no_urut'])
                                        ? $item['no_urut']
                                        : $existing->no_urut;
                                }
                                $existing->grade = $item['grade'];
                                $existing->defect = $item['defect'];
                                $existing->lot_no = $item['lot_no'];
                                $existing->join_piece = $item['join_piece'];
                                $existing->qty = $item['qty'];
                                $existing->note = $item['note'];
                                $existing->save(false);
                                $targetItem = $existing;
                            }

                            // === PERSIST DEFECTS ===
                            $existingDefects = DefectInspectingItem::find()
                                ->where(['inspecting_mklbj_item_id' => $targetItem->id])
                                ->indexBy('mst_kode_defect_id')
                                ->all();

                            $newDefectCodes = !empty($item['defect']) ? explode(',', $item['defect']) : [];
                            $processedDefectIds = [];

                            foreach ($newDefectCodes as $defectNoUrut) {
                                $mstDefect = MstKodeDefect::findOne(['no_urut' => trim($defectNoUrut)]);
                                if ($mstDefect) {
                                    if (isset($existingDefects[$mstDefect->id])) {
                                        // Sudah ada, update meterage agar sesuai qty yang baru
                                        $defectItem = $existingDefects[$mstDefect->id];
                                        $defectItem->meterage = $targetItem->qty;
                                        if (!$defectItem->save(false)) {
                                            throw new HttpException(500, 'Gagal simpan defect item.');
                                        }
                                        $processedDefectIds[] = $mstDefect->id;
                                    } else {
                                        // Defect baru, buat dengan meterage sesuai qty item
                                        $defectItem = new DefectInspectingItem([
                                            'inspecting_mklbj_item_id' => $targetItem->id,
                                            'mst_kode_defect_id' => $mstDefect->id,
                                            'meterage' => $targetItem->qty,
                                            'point' => 0,
                                        ]);
                                        if (!$defectItem->save(false)) {
                                            throw new HttpException(500, 'Gagal simpan defect item.');
                                        }
                                        $processedDefectIds[] = $mstDefect->id;
                                    }
                                }
                            }

                            // Hapus defect yang tidak ada lagi di input
                            foreach ($existingDefects as $mstId => $defectModel) {
                                if (!in_array($mstId, $processedDefectIds)) {
                                    $defectModel->delete();
                                }
                            }
                        }

                        // ✅ AUTO-FIX no_urut kosong (berdasarkan id terkecil)
                        $itemsInInspect = InspectingMklBjItems::find()
                            ->where(['inspecting_id' => $model->id])
                            ->orderBy(['id' => SORT_ASC])
                            ->all();

                        // Kumpulkan nomor terpakai oleh item NON-SAMPLE
                        $used = [];
                        foreach ($itemsInInspect as $row) {
                            if ($row->grade != InspectingMklBjItems::GRADE_SAMPLE && !empty($row->no_urut)) {
                                $used[(int)$row->no_urut] = true;
                            }
                        }

                        // Helper cari nomor terkecil
                        $next = 1;
                        $getNextFree = function() use (&$next, &$used) {
                            while (isset($used[$next])) $next++;
                            $used[$next] = true;
                            return $next;
                        };

                        // 1. Pastikan no_urut terisi (kecuali SAMPLE)
                        foreach ($itemsInInspect as $row) {
                            if ($row->grade == InspectingMklBjItems::GRADE_SAMPLE) {
                                if ($row->no_urut !== null) {
                                    $row->no_urut = null;
                                    $row->save(false, ['no_urut']);
                                }
                                continue;
                            }

                            if (empty($row->no_urut) || (int)$row->no_urut <= 0) {
                                $row->no_urut = $getNextFree();
                                $row->save(false, ['no_urut']);
                            }
                        }

                        // 2. Rehitung summary field & QR Code
                        $query = InspectingMklBjItems::find();
                        $itemsInInspect = $query->where(['inspecting_id' => $model->id])->all();

                        foreach ($itemsInInspect as $row) {
                            $qtyCount = $query->where([
                                'join_piece' => $row->join_piece,
                                'inspecting_id' => $model->id
                            ])->count();

                            $isHead = $query->orderBy(['is_head' => SORT_DESC, 'id' => SORT_ASC])
                                ->where(['join_piece' => $row->join_piece, 'inspecting_id' => $model->id])
                                ->andWhere(['<>', 'join_piece', ""])
                                ->one();

                            $qtySum = $query->where([
                                'join_piece' => $row->join_piece,
                                'inspecting_id' => $model->id
                            ])->sum('qty');

                            $row->qty_sum = ($isHead && ($isHead['id'] != $row['id']))
                                ? null
                                : (($row->join_piece == null || $row->join_piece == "")
                                    ? $row->qty
                                    : $qtySum);

                            $row->is_head = ($isHead && ($isHead['id'] != $row['id'])) ? 0 : 1;
                            
                            if (empty($row->qr_code)) {
                                $row->qr_code = 'INS2-' . $row->inspecting_id . '-' . $row->id;
                            }

                            $row->qty_count = ($isHead && ($isHead['id'] != $row['id']))
                                ? 0
                                : (($row->join_piece == null || $row->join_piece == "")
                                    ? 1
                                    : $qtyCount);

                            $row->save(false);
                        }

                        if ($model->status == $model::STATUS_DELIVERED || $model->status == $model::STATUS_POSTED) {
                            $hasUnposted = InspectingMklBjItems::find()->where(['inspecting_id' => $model->id, 'is_posted' => false])->exists();
                            $hasUnreceivedHead = InspectingMklBjItems::find()
                                ->alias('it')
                                ->leftJoin('trn_gudang_jadi gj', 'gj.id_from = it.id AND gj.trans_from = \'MKL\'')
                                ->where(['it.inspecting_id' => $model->id, 'it.is_head' => 1])
                                ->andWhere(['gj.id' => null])
                                ->exists();

                            if ($hasUnposted || $hasUnreceivedHead) {
                                $model->status = $model::STATUS_POSTED_PARTIAL;
                                $model->save(false, ['status']);
                            }
                        }

                        $transaction->commit();
                        return ['success' => true, 'redirect' => Url::to(['view', 'id' => $model->id])];

                    } catch (\Throwable $t) {
                        $transaction->rollBack();
                        throw $t;
                    }
                }

                // Jika validasi gagal
                $result = [];
                foreach ($model->getErrors() as $attribute => $errors) {
                    $result[Html::getInputId($model, $attribute)] = $errors;
                }
                return ['validation' => $result];
            }
        }

        return $this->render('update', [
            'model' => $model,
            'modelItem' => $modelItem,
            'items' => $items,
        ]);
    }

    /**
     * Upgrades an existing InspectingMklBj model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpgrade($id)
    {
        $model = $this->findModel($id);

        if($model->status != InspectingMklBj::STATUS_DRAFT){
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk diupgrade.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $modelItem = new InspectingMklBjItems();

        $items = [];
        foreach ($model->getItems()->orderBy(['no_urut' => SORT_ASC])->all() as $inspectingMklbjItem) {
            $items[] = [
                'id' => $inspectingMklbjItem->id,
                'grade' => $inspectingMklbjItem->grade,
                'gradeLabel' => $inspectingMklbjItem::gradeOptions()[$inspectingMklbjItem->grade],
                'grade_up' => $inspectingMklbjItem->grade_up,
                'gradeupLabel' => $inspectingMklbjItem->grade_up ? $inspectingMklbjItem::gradeOptions()[$inspectingMklbjItem->grade_up] : '',
                'defect' => $inspectingMklbjItem->defect,
                'lot_no' => $inspectingMklbjItem->lot_no,
                'qty' => $inspectingMklbjItem->qty,
                'join_piece' => $inspectingMklbjItem->join_piece,
                'note' => $inspectingMklbjItem->note
            ];
        }

        if (Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;

            if($model->load(Yii::$app->request->post())){
                if($model->validate()){
                    $transaction = Yii::$app->db->beginTransaction();
                    try {
                        if(! ($flag = $model->save(false))){
                            $transaction->rollBack();
                            throw new HttpException(500, 'Gagal, coba lagi. (1)');
                        }

                        foreach (Json::decode(Yii::$app->request->post('items')) as $item) {
                            $query_one = $this->findItem($item['id']);
                            $query_one['grade'] = $item['grade'] ? $item['grade'] : $query_one->grade;
                            $query_one['grade_up'] = $item['grade_up'] ? $item['grade_up'] : $query_one->grade_up;
                            $query_one['join_piece'] = $item['join_piece'] ? $item['join_piece'] : $query_one->join_piece;
                            $query_one['defect'] = $item['defect'] ? $item['defect'] : $query_one->defect;
                            $query_one['lot_no'] = $item['lot_no'] ? $item['lot_no'] : $query_one->lot_no;
                            $query_one['qty'] = $item['qty'] ? $item['qty'] : $query_one->qty;
                            $query_one['note'] = $item['note'] ? $item['note'] : $query_one->note;
                            $query_one->save();

                            // === PERSIST DEFECTS ===
                            $existingDefects = DefectInspectingItem::find()
                                ->where(['inspecting_mklbj_item_id' => $query_one->id])
                                ->indexBy('mst_kode_defect_id')
                                ->all();

                            $newDefectCodes = !empty($item['defect']) ? explode(',', $item['defect']) : [];
                            $processedDefectIds = [];

                            foreach ($newDefectCodes as $defectNoUrut) {
                                $mstDefect = MstKodeDefect::findOne(['no_urut' => trim($defectNoUrut)]);
                                if ($mstDefect) {
                                    if (isset($existingDefects[$mstDefect->id])) {
                                        // Sudah ada, update meterage agar sesuai qty yang baru
                                        $defectItem = $existingDefects[$mstDefect->id];
                                        $defectItem->meterage = $query_one->qty;
                                        if (!$defectItem->save(false)) {
                                            throw new HttpException(500, 'Gagal simpan defect item.');
                                        }
                                        $processedDefectIds[] = $mstDefect->id;
                                    } else {
                                        // Defect baru, buat dengan meterage sesuai qty item
                                        $defectItem = new DefectInspectingItem([
                                            'inspecting_mklbj_item_id' => $query_one->id,
                                            'mst_kode_defect_id' => $mstDefect->id,
                                            'meterage' => $query_one->qty,
                                            'point' => 0,
                                        ]);
                                        if (!$defectItem->save(false)) {
                                            throw new HttpException(500, 'Gagal simpan defect item.');
                                        }
                                        $processedDefectIds[] = $mstDefect->id;
                                    }
                                }
                            }

                            // Hapus defect yang tidak ada lagi di input
                            foreach ($existingDefects as $mstId => $defectModel) {
                                if (!in_array($mstId, $processedDefectIds)) {
                                    $defectModel->delete();
                                }
                            }
                        }

                        $query = InspectingMklBjItems::find();
                        $getItemBasedOnInspectingId = $query->where(['=', 'inspecting_id', $model->id])->all();
                        foreach ($getItemBasedOnInspectingId as $gIBOII) {
                            $qty_sum = $query->where(['=', 'join_piece', $gIBOII->join_piece])->andWhere(['=', 'inspecting_id', $model->id])->sum('qty');
                            $qty_count = $query->where(['=', 'join_piece', $gIBOII->join_piece])->andWhere(['=', 'inspecting_id', $model->id])->count();
                            $is_head = $query->orderBy('is_head DESC')
                                            ->where(['=', 'join_piece', $gIBOII->join_piece])
                                            ->andWhere(['=', 'inspecting_id', $model->id])
                                            ->andWhere(['<>', 'join_piece', ""])->one();
                            $gIBOII['qty_sum'] = ($is_head && ($is_head['id'] <> $gIBOII['id'])) ? NULL : ($gIBOII['join_piece'] == NULL || $gIBOII['join_piece'] == "" ? $gIBOII['qty'] : $qty_sum);
                            $gIBOII['qr_code'] = 'INS2-'.$gIBOII['inspecting_id'].'-'.$gIBOII['id'];
                            $gIBOII['is_head'] = ($is_head && ($is_head['id'] <> $gIBOII['id'])) ? 0 : 1;
                            $gIBOII['qty_count'] = ($is_head && ($is_head['id'] <> $gIBOII['id'])) ? 0 : ($gIBOII['join_piece'] == NULL || $gIBOII['join_piece'] == "" ? 1 : $qty_count);
                            $gIBOII->save();
                        }

                        if($flag){
                            $transaction->commit();
                            return ['success'=>true, 'redirect'=>Url::to(['view', 'id'=>$model->id])];
                        }
                    }catch (\Throwable $t){
                        $transaction->rollBack();
                        throw $t;
                    }
                }

                $result = [];
                foreach ($model->getErrors() as $attribute => $errors) {
                    $result[Html::getInputId($model, $attribute)] = $errors;
                }
                return ['validation' => $result];
            }
        }

        return $this->render('upgrade', [
            'model' => $model,
            'modelItem' => $modelItem,
            'items' => $items
        ]);
    }

    /**
     * Deletes an existing InspectingMklBj model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     * @throws \Throwable
     * @throws yii\db\StaleObjectException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        if($model->status != $model::STATUS_DRAFT){
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk dihapus.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        DefectInspectingItem::deleteAll(['inspecting_mklbj_item_id' => InspectingMklBjItems::find()->select('id')->where(['inspecting_id' => $model->id])]);
        InspectingMklBjItems::deleteAll(['inspecting_id'=>$model->id]);
        $model->delete();

        return $this->redirect(['index']);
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
    public function actionPosting($id)
    {
        $model = $this->findModel($id);

        if($model->status != $model::STATUS_DRAFT && $model->status != $model::STATUS_POSTED && $model->status != $model::STATUS_POSTED_PARTIAL){
            Yii::$app->session->setFlash('error', 'Status tidak valid untuk diposting.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $postedItemIds = Yii::$app->request->post('postedItemIds');
        if (empty($postedItemIds)) {
            Yii::$app->session->setFlash('error', 'Pilih setidaknya satu item untuk dikirim.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $postingDate = Yii::$app->request->post('postingDate', $model->tgl_kirim);
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Get the join pieces of the selected head items
            $selectedJoinPieces = InspectingMklBjItems::find()
                ->select('join_piece')
                ->where(['id' => $postedItemIds, 'inspecting_id' => $model->id])
                ->andWhere(['IS NOT', 'join_piece', null])
                ->andWhere(['<>', 'join_piece', ''])
                ->column();

            // Find all item IDs that are either in the selected head items or have the same join_piece
            $allItemIdsToPost = $postedItemIds;
            if (!empty($selectedJoinPieces)) {
                $siblingItemIds = InspectingMklBjItems::find()
                    ->select('id')
                    ->where(['inspecting_id' => $model->id, 'join_piece' => $selectedJoinPieces])
                    ->column();
                $allItemIdsToPost = array_unique(array_merge($postedItemIds, $siblingItemIds));
            }

            // Update selected items to is_posted = true and record the posting date
            InspectingMklBjItems::updateAll(['is_posted' => true, 'posted_at' => $postingDate], ['id' => $allItemIdsToPost, 'inspecting_id' => $model->id]);

            // Check if all items are posted
            $totalItemsCount = InspectingMklBjItems::find()->where(['inspecting_id' => $model->id])->count();
            $postedItemsCount = InspectingMklBjItems::find()->where(['inspecting_id' => $model->id, 'is_posted' => true])->count();

            $newStatus = ($postedItemsCount == $totalItemsCount) ? $model::STATUS_POSTED : $model::STATUS_POSTED_PARTIAL;

            if ($model->status != $newStatus) {
                if ($model->status == $model::STATUS_DRAFT) {
                    $model->setNomor();
                }
                $model->status = $newStatus;
                if (!$model->save(false, ['status', 'no_urut', 'no'])) {
                    throw new HttpException(500, 'Gagal update status header.');
                }
            }

            if ($newStatus == $model::STATUS_POSTED && $postedItemsCount > 0) {
                \common\models\ar\InspectionNotice::record($model);
            }
            $transaction->commit();
            Yii::$app->session->setFlash('success', 'Posting berhasil.');
        } catch (\Throwable $t) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', 'Gagal: ' . $t->getMessage());
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * @param $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionUnpostItem($id)
    {
        $item = InspectingMklBjItems::findOne($id);
        if (!$item) {
            throw new NotFoundHttpException('Item tidak ditemukan.');
        }

        // Get all items in the same joint
        $allItemIds = [$item->id];
        if (!empty($item->join_piece)) {
            $siblingItems = InspectingMklBjItems::find()
                ->where(['inspecting_id' => $item->inspecting_id, 'join_piece' => $item->join_piece])
                ->all();
            foreach ($siblingItems as $sibling) {
                // Check if any of the siblings are already in Gudang Jadi
                $isReceived = \common\models\ar\TrnGudangJadi::find()->where(['id_from' => $sibling->id, 'trans_from' => 'MKL'])->exists();
                if ($isReceived) {
                    Yii::$app->session->setFlash('error', 'Salah satu item dalam joint ini sudah diterima di Gudang Jadi, tidak bisa di-unpost.');
                    return $this->redirect(['view', 'id' => $item->inspecting_id]);
                }
                $allItemIds[] = $sibling->id;
            }
        } else {
            // Check single item
            $isReceived = \common\models\ar\TrnGudangJadi::find()->where(['id_from' => $item->id, 'trans_from' => 'MKL'])->exists();
            if ($isReceived) {
                Yii::$app->session->setFlash('error', 'Item sudah diterima di Gudang Jadi, tidak bisa di-unpost.');
                return $this->redirect(['view', 'id' => $item->inspecting_id]);
            }
        }

        $allItemIds = array_unique($allItemIds);
        InspectingMklBjItems::updateAll(['is_posted' => false, 'posted_at' => null], ['id' => $allItemIds, 'inspecting_id' => $item->inspecting_id]);
        Yii::$app->session->setFlash('success', 'Item berhasil di-unpost.');

        return $this->redirect(['view', 'id' => $item->inspecting_id]);
    }

    public function actionPrint($id)
    {
        $model = $this->findModel($id);

        // Packing list harus selalu 1 lembar (hemat kertas)
        $output = SinglePagePdf::render(function ($columns, $fontSize) use ($model) {
            return $this->createPrintPdf($model, $columns, $fontSize);
        }, 10);

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'inline; filename="packing-list-'.$model->id.'.pdf"');
        $response->headers->set('Cache-Control', 'public, must-revalidate, max-age=0');
        return $output;
    }

    /**
     * @param InspectingMklBj $model
     * @param int $columns
     * @param float $fontSize
     * @return Pdf
     */
    private function createPrintPdf($model, $columns, $fontSize)
    {
        $content = $this->renderPartial('print', ['model' => $model, 'columns' => $columns]);
        $padding = $fontSize >= 7.5 ? '0.1em' : '0';

        // setup kartik\mpdf\Pdf component
        $pdf = new Pdf([
            // set to use core fonts only
            'mode' => Pdf::MODE_BLANK,
            // A4 paper format
            //'format' => Pdf::FORMAT_A4,
            'format' =>[210,148], //A5 210mm x 148mm
            // portrait orientation
            'orientation' => Pdf::ORIENT_PORTRAIT,
            // stream to browser inline
            'destination' => Pdf::DEST_BROWSER,
            // format content from your own css file if needed or use the
            // enhanced bootstrap css built by Krajee for mPDF formatting
            'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
            // any css to be embedded if required
            'cssInline' => '
                body{font-family: sans-serif; font-size:'.$fontSize.'px; letter-spacing: 0px;}
                table {font-family: sans-serif; width: 100%; font-size:'.$fontSize.'px; border-spacing: 0; letter-spacing: 0px;} th, td {padding: '.$padding.' 0em; vertical-align: top;}
                table.bordered th, table.bordered td, td.bordered, th.bordered {border: 0.1px solid black; padding: '.$padding.' 0.1em; vertical-align: middle;}
             ',
            // set mPDF properties on the fly
            //'options' => ['title' => 'Sales Contract - '.$model->id],
            // call mPDF methods on the fly
            'methods' => [
                //'SetHTMLHeader'=>$this->renderPartial('print/header', ['model' => $model, 'config'=>$config]),
                'SetTitle'=>'Inspecting',
            ],
            'marginHeader' => 4,
            'marginFooter' => 0,
            'marginTop' => 4,
            'marginRight' => 4,
            'marginBottom' => 3,
            'marginLeft' => 4,
            'options' => [
                'setAutoTopMargin' => 'stretch',
                'autoMarginPadding' => 1,
            ],
            // your html content input
            'content' => $content,
        ]);

        // if($model->status == $model::STATUS_DRAFT){
        //    $pdf->methods['SetHeader'] = 'Inspecting Makloon & Barang Jadi | ID:'.$model->id.' | DRAFT';
        //}else{
        //    if($model->status == $model::STATUS_POSTED){
        //        $pdf->methods['SetHeader'] = 'Inspecting Makloon & Barang Jadi - | ID:'.$model->id.' | NO:'.$model->no;
        //    }else $pdf->methods['SetHeader'] = 'Inspecting Makloon & Barang Jadi - | ID:'.$model->id.' | MENUNGGU PERSETUJUAN';
        //}
	
        // tanpa footer nomor halaman (selalu 1 lembar), agar ruang tabel maksimal
        $pdf->methods['SetHeader'] = '| PACKING LIST |';

        return $pdf;
    }

    // bagussona
    // public function actionQr($id, $param3, $param4, $param5)
    // {
    //     $model = $this->findItem($id);
    //     $create_qr =  'MKL-'.$model->inspecting_id.'-'.$model->id;

    //     $is_design_or_article = NULL;
    //     if ($model->inspecting->jenis == 1) { //1 == dyeing
    //         $is_design_or_article = $model->inspecting->wo->mo->article;
    //     } else { //2 == printing && //3 == pfp
    //         $articleIsNotNull = $model->inspecting->wo->mo->article ? '/' : '';
    //         $is_design_or_article = $model->inspecting->wo->mo->article.$articleIsNotNull.$model->inspecting->wo->mo->design;
    //     }

    //     $getWidth = $model->inspecting->wo && $model->inspecting->wo->scGreige && $model->inspecting->wo->scGreige->lebar_kain ? TrnScGreige::lebarKainOptions()[$model->inspecting->wo->scGreige->lebar_kain] : '-';
    //     $query_builder = new Query;
    //     $grade_alias = $query_builder->select('*')->from('wms_grade')->where(['=', 'grade_from', ($model->grade_up <> NULL ? $model->grade_up : $model->grade)])->one();
    //     // $getGrade = $model->gradeOptions()[($model->grade_up <> NULL ? $model->grade_up : $model->grade)];
    //     $getGrade = $grade_alias['grade_to'];

    //     $roundUp = true;
    //     if($param5 == 0){
    //         $roundUp = false;
    //     }
    //     if($roundUp){
    //         $getMeter = round($model->qty_sum * 0.9144,1);
    //     }else{
    //         $getMeter = round($model->qty_sum * 0.9144,2);
    //     }

    //     $inspectingMklbjItemCount = [];
    //     $query = InspectingMklBjItems::find();
    //     $getItemBasedOnInspectingId = $query->where(['=', 'inspecting_id', $model->inspecting_id])->orderBy('id ASC')->all();
    //     foreach ($getItemBasedOnInspectingId as $gIBOII) {
    //         array_push($inspectingMklbjItemCount, $gIBOII->id);
    //     }
    //     $key = array_search ($model->id, $inspectingMklbjItemCount);
    //     $data = [];
    //     $data['qr_code'] = $model->qr_code ? $model->qr_code : $create_qr;
    //     $data['no_wo'] = $model->inspecting && $model->inspecting->wo && $model->inspecting->wo->no ? $model->inspecting->wo->no : '-';
    //     $data['k3l_code'] = $model->inspecting && $model->inspecting->k3l_code ? $model->inspecting->k3l_code : '-';
    //     $data['color'] = $model->inspecting && $model->inspecting->moColor ? $model->inspecting->moColor->color : '-';
    //     $data['is_design_or_artikel'] = $is_design_or_article ? $is_design_or_article : '-';
    //     $data['length'] = str_replace(' ', '', $model->qty_sum.' '.($model->inspecting->satuan == 1 ? 'YDS / '.$getMeter.' M' : ($model->inspecting->satuan == 2 ? 'M' : ($model->inspecting->satuan == 3 ? 'PCS' : 'KG'))));
    //     $data['no_lot'] = $model->inspecting && $model->inspecting->no_lot ? $model->inspecting->no_lot.'/'.($key+1) : '-';
    //     $data['qty_count'] = strlen($model->qty_count) == 1 ? '00' : (strlen($model->qty_count) == 2 ? '0' : '').$model->qty_count;
    //     $data['grade'] = $getWidth.'"/'.$getGrade;
    //     // $data['motif_greige'] = $model->inspecting->wo->mo->scGreige->greigeGroup->nama_kain;
    //     $data['defect'] = str_replace(',', '|', $model->defect);
    //     $data['param3'] = $param3;
    //     $data['param4'] = $param4;

    //     $production = $param3 == 1 ? 'MADE IN INDONESIA' : '';
    //     $regisk3l = $param4 == 1 ? 'REGISTRASI K3L!'.$data['k3l_code'] : '';

    //     $qr_code_desc = $regisk3l.
    //                     '!'.$data['no_wo'].
    //                     '!'.$data['is_design_or_artikel'].
    //                     '!'.$data['color'].
    //                     '!'.$data['no_lot'].
    //                     '!'.$data['length'].
    //                     '!'.$data['grade'].
    //                     // '!'.$data['motif_greige'].
    //                     '!'.$data['defect'].
    //                     '!'.$production;
    //     $data['qr_code_desc'] = $model->qr_code_desc ? ($model->qr_code_desc == $qr_code_desc ? $model->qr_code_desc : $qr_code_desc) : $qr_code_desc;

    //     $transaction = Yii::$app->db->beginTransaction();
    //     try {
    //         $query = $this->findItem($id);
    //         $query['qr_code'] = $query->qr_code ? $query->qr_code : $create_qr;
    //         $query['qr_code_desc'] = $query->qr_code_desc ? ($query->qr_code_desc == $qr_code_desc ? $query->qr_code_desc : $qr_code_desc) : $qr_code_desc;
    //         $query['qr_print_at'] = $query->qr_print_at ? $query->qr_print_at : date('Y-m-d H:i:s');
    //         $query->save();
    //         $transaction->commit();
    //     }catch (\Throwable $t){
    //         $transaction->rollBack();
    //         throw $t;
    //     }

    //     $content = $this->renderPartial('qr', ['model' => $data]);
    //     // setup kartik\mpdf\Pdf component
    //     $pdf = new Pdf([
    //         'mode' => Pdf::MODE_BLANK,
    //         'format' => [100,50], //THERMAL 100mm x 50mm
    //         'orientation' => Pdf::ORIENT_PORTRAIT,
    //         'destination' => Pdf::DEST_BROWSER,
    //         'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
    //         'cssInline' => '
    //             table {
    //                 width: 100%;
    //                 font-size:10px;
    //                 border-spacing: 0;
    //                 letter-spacing: 0px;
    //             } 
    //             th, td {
    //                 padding: 0.1em 0em;
    //                 vertical-align: top;
    //             }
    //             table.bordered th, table.bordered td, td.bordered, th.bordered {
    //                 border: 0.1px solid black;
    //                 padding: 0.1em 0.1em;
    //                 vertical-align: middle;
    //             }
    //         ',
    //         'methods' => [
    //             'SetTitle'=>$data['qr_code'],
    //         ],
    //         // 'options' => [
    //         //     'setAutoTopMargin' => 'stretch'
    //         // ],
    //         // 'marginHeader' => 0,
    //         // 'marginFooter' => 0,
    //         'marginTop' => 0,
    //         'marginRight' => 0,
    //         'marginBottom' => 0,
    //         'marginLeft' => 0,
    //         'content' => $content,
    //     ]);

    //     return $pdf->render();
    // }

    public function actionQr($id, $param3, $param4, $param5, $param7)
    {
        $model = $this->findItem($id);
        $create_qr = 'INS2-' . $model->inspecting_id . '-' . $model->id;

        // Cek artikel / design
        $moProcess = $model->inspecting->wo->mo->process ?? ($model->inspecting->wo->scGreige->process ?? null);
        if ($moProcess == TrnScGreige::PROCESS_DYEING) {
            $is_design_or_article = $model->inspecting->wo->mo->article;
        } else {
            $article = $model->inspecting->wo->mo->article ?? '';
            $design = $model->inspecting->wo->mo->design ?? '';
            if ($article !== '' && $design !== '') {
                $is_design_or_article = $article . '/' . $design;
            } elseif ($article !== '') {
                $is_design_or_article = $article;
            } else {
                $is_design_or_article = $design;
            }
        }

        $getWidth = $model->inspecting->wo && $model->inspecting->wo->scGreige && $model->inspecting->wo->scGreige->lebar_kain
            ? TrnScGreige::lebarKainOptions()[$model->inspecting->wo->scGreige->lebar_kain]
            : '-';

        $query_builder = new Query;
        $grade_alias = $query_builder
            ->select('*')
            ->from('wms_grade')
            ->where(['=', 'grade_from', ($model->grade_up !== null ? $model->grade_up : $model->grade)])
            ->one();
        $getGrade = $grade_alias['grade_to'];

        // Konversi meter
        $roundUp = ($param5 != 0);
        $getMeter = $roundUp
            ? round($model->qty_sum * 0.9144, 1)
            : round($model->qty_sum * 0.9144, 2);

        // Menentukan urutan berdasarkan no_urut jika ada
        $inspectingMklbjItemCount = [];
        $hasNoUrut = InspectingMklBjItems::find()
            ->where(['inspecting_id' => $model->inspecting_id])
            ->andWhere(['IS NOT', 'no_urut', null])
            ->exists();

        $orderedItems = InspectingMklBjItems::find()
            ->where(['inspecting_id' => $model->inspecting_id])
            ->orderBy($hasNoUrut ? 'no_urut ASC' : 'id ASC')
            ->all();

        foreach ($orderedItems as $item) {
            $inspectingMklbjItemCount[] = $item->id;
        }

        $key = array_search($model->id, $inspectingMklbjItemCount);

        // Data untuk QR
        $data = [];
        $data['qr_code'] = $model->qr_code ?: $create_qr;
        $data['no_wo'] = $model->inspecting->wo->no ?? '-';
        $data['k3l_code'] = $model->inspecting->k3l_code ?? '-';
        $data['color'] = $model->inspecting->moColor->color ?? '-';
        $data['is_design_or_artikel'] = $is_design_or_article ?: '-';
        // $data['length'] = str_replace(' ', '', $model->qty_sum . ' ' . ($model->inspecting->satuan == 1
        //     ? 'YDS / ' . $getMeter . ' M'
        //     : ($model->inspecting->satuan == 2
        //         ? 'M'
        //         : ($model->inspecting->satuan == 3
        //             ? 'PCS'
        //             : 'KG'))));
        if ($param7 == 1) {
            // Jika param7 == 1, tampilkan YDS / M (ada konversi meter)
            $data['length'] = str_replace(' ', '', $model->qty_sum . ' ' . (
                $model->inspecting->satuan == 1
                    ? 'YDS / ' . $getMeter . ' M'
                    : ($model->inspecting->satuan == 2
                        ? 'M'
                        : ($model->inspecting->satuan == 3
                            ? 'PCS'
                            : 'KG'))
            ));
        } else {
            // Jika param7 != 1, tampilkan satuan tunggal saja (tanpa meter)
            $data['length'] = str_replace(' ', '', $model->qty_sum . ' ' . (
                $model->inspecting->satuan == 1
                    ? 'YDS'
                    : ($model->inspecting->satuan == 2
                        ? 'M'
                        : ($model->inspecting->satuan == 3
                            ? 'PCS'
                            : 'KG'))
            ));
        }
        // $data['no_lot'] = $model->inspecting->no_lot ? $model->inspecting->no_lot . '/' . ($key + 1) : '-';
        // Tentukan nomor urut dari DB atau fallback ke urutan index ($key + 1)
        $noUrut = isset($model->no_urut) && !empty($model->no_urut) ? $model->no_urut : ($key + 1);

        // Tambahkan no_urut ke data untuk digunakan di view
        $data['no_urut'] = $noUrut;

        // Gabungkan no_lot dan no_urut
        $data['no_lot'] = $model->inspecting->no_lot
            ? $model->inspecting->no_lot . '/' . $noUrut
            : '-';
        $data['qty_count'] = str_pad($model->qty_count, 3, '0', STR_PAD_LEFT);
        $data['grade'] = $getWidth . '"/' . $getGrade;
        $data['defect'] = str_replace(',', '|', $model->defect);
        $data['param3'] = $param3;
        $data['param4'] = $param4;

        $production = $param3 == 1 ? 'MADE IN INDONESIA' : '';
        $regisk3l = $param4 == 1 ? 'REGISTRASI K3L!' . $data['k3l_code'] : '';

        $qr_code_desc = $regisk3l .
            '!' . $data['no_wo'] .
            '!' . $data['is_design_or_artikel'] .
            '!' . $data['color'] .
            '!' . $data['no_lot'] .
            '!' . $data['length'] .
            '!' . $data['grade'] .
            '!' . $data['defect'] .
            '!' . $production;

        $data['qr_code_desc'] = $model->qr_code_desc
            ? ($model->qr_code_desc == $qr_code_desc ? $model->qr_code_desc : $qr_code_desc)
            : $qr_code_desc;

        // Simpan ke DB
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $query = $this->findItem($id);
            $query->qr_code = $query->qr_code ?: $create_qr;
            $query->qr_code_desc = $query->qr_code_desc == $qr_code_desc ? $query->qr_code_desc : $qr_code_desc;
            $query->qr_print_at = $query->qr_print_at ?: date('Y-m-d H:i:s');
            $query->save();
            $transaction->commit();
        } catch (\Throwable $t) {
            $transaction->rollBack();
            throw $t;
        }

        // Render PDF
        $content = $this->renderPartial('qr', ['model' => $data]);
        $pdf = new Pdf([
            'mode' => Pdf::MODE_BLANK,
            'format' => [100, 50],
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
                'SetTitle' => $data['qr_code'],
            ],
            'marginTop' => 0,
            'marginRight' => 0,
            'marginBottom' => 0,
            'marginLeft' => 0,
            'content' => $content,
        ]);

        return $pdf->render();
    }


    public function actionQrAllWithoutAttribute($id, $param1, $param2, $param6)
    {
        $model = $this->findModel($id);
        $data = [];
        $itemsQuery = $model->getItems();
        $inspectingId = $model->id;

        $hasNoUrut = \common\models\ar\InspectingMklBjItems::find()
            ->where(['inspecting_id' => $inspectingId])
            ->andWhere(['IS NOT', 'no_urut', null])
            ->exists();

        $items = $itemsQuery
            ->orderBy($hasNoUrut ? 'no_urut ASC' : 'id ASC')
            ->all();
        foreach ($items as $key => $iI) {
            $getMeter = round($iI->qty_sum * 0.9144, 1);
            $create_qr = 'INS2-'.$iI->inspecting->id.'-'.$iI->id;
            if ($iI->is_head == 1) {
                // $countKey = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');
                $countItems = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');

                $is_design_or_article = NULL;
                $moProcess = $iI->inspecting->wo->mo->process ?? ($iI->inspecting->wo->scGreige->process ?? null);
                if ($moProcess == TrnScGreige::PROCESS_DYEING) { //1 == dyeing
                    $is_design_or_article = $iI->inspecting->wo->mo->article;
                } else { //2 == printing && //3 == pfp && //4 == digital printing
                    $article = $iI->inspecting->wo->mo->article ?? '';
                    $design = $iI->inspecting->wo->mo->design ?? '';
                    if ($article !== '' && $design !== '') {
                        $is_design_or_article = $article . '/' . $design;
                    } elseif ($article !== '') {
                        $is_design_or_article = $article;
                    } else {
                        $is_design_or_article = $design;
                    }
                }

                $getWidth = $iI->inspecting->wo && $iI->inspecting->wo->scGreige && $iI->inspecting->wo->scGreige->lebar_kain ? TrnScGreige::lebarKainOptions()[$iI->inspecting->wo->scGreige->lebar_kain] : '-';
                $query_builder = new Query;
                $grade_alias = $query_builder->select('*')->from('wms_grade')->where(['=', 'grade_from', ($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)])->one();
                // $getGrade = $iI->gradeOptions()[($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)];
                $getGrade = $grade_alias['grade_to'];

                $no_wo = $iI->inspecting && $iI->inspecting->wo && $iI->inspecting->wo->no ? $iI->inspecting->wo->no : '-';
                $color = $iI->inspecting && $iI->inspecting->moColor->color ? $iI->inspecting->moColor->color : '-';
                $k3l_code = $iI->inspecting && $iI->inspecting->k3l_code ? $iI->inspecting->k3l_code : '-';
                $length = str_replace(' ', '', $iI->qty_sum.' '.($iI->inspecting->satuan == 1 ? 'YDS / '.$getMeter.' M' : ($iI->inspecting->satuan == 2 ? 'M' : ($iI->inspecting->satuan == 3 ? 'PCS' : 'KG'))));
                // $no_lot = $iI->inspecting && $iI->inspecting->no_lot ? $iI->inspecting->no_lot.'/'.($key+1) : '-';
                // Tentukan nomor urut: pakai dari database jika ada, jika tidak, gunakan index loop
                $noUrut = isset($iI->no_urut) && !empty($iI->no_urut) ? $iI->no_urut : ($key + 1);

                // Gabungkan no_lot dan no_urut
                $no_lot = $iI->inspecting && $iI->inspecting->no_lot
                    ? $iI->inspecting->no_lot . '/' . $noUrut
                    : '-';
                $qty_count = $countItems.($key+1).'/'.$countItems.count($model->items);
                $grade = $getWidth.'"/'.$getGrade;
                // $motif_greige = $iI->inspecting->wo->mo->scGreige->greigeGroup->nama_kain;
                $defect = str_replace(',', '|', $iI->defect);

                $production = $param1 == 1 ? 'MADE IN INDONESIA' : '';
                $regisk3l = $param2 == 1 ? 'REGISTRASI K3L!'.$k3l_code : '';

                $qr_code_desc = $regisk3l.
                                '!'.$no_wo.
                                '!'.$is_design_or_article.
                                '!'.$color.
                                '!'.$no_lot.
                                '!'.$length.
                                '!'.$grade.
                                // '!'.$motif_greige.
                                '!'.$defect;
                                '!'.$production;

                $data[] = [
                    'param1' => $param1,
                    'param2' => $param2,
                    'qr_code' => $iI->qr_code ? $iI->qr_code : $create_qr,
                    'no_wo' => $no_wo,
                    'color' => $color,
                    'k3l_code' => $k3l_code,
                    'is_design_or_artikel' => $is_design_or_article ? $is_design_or_article : '-',
                    'length' => $length,
                    'no_lot' => $no_lot,
                    'no_urut' => $noUrut,
                    'qty_count' => $qty_count,
                    'grade' => $grade,
                    'qr_code_desc' => $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc,
                ];

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    $iI->qr_code = $iI->qr_code ? ($iI->qr_code == $create_qr ? $iI->qr_code : $create_qr) : $create_qr;
                    $iI->qr_code_desc = $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc;
                    $iI->qr_print_at = $iI->qr_print_at ? $iI->qr_print_at : date('Y-m-d H:i:s');
                    $iI->save();
                    $transaction->commit();
                }catch (\Throwable $t){
                    $transaction->rollBack();
                    throw $t;
                }
            }
        }

        $content = $this->renderPartial('qr-all-without-attribute', ['model' => $data]);
        // setup kartik\mpdf\Pdf component
        $pdf = new Pdf([
            'mode' => Pdf::MODE_BLANK,
            'format' => [100,50], //THERMAL 100mm x 50mm
            'orientation' => Pdf::ORIENT_PORTRAIT,
            'destination' => Pdf::DEST_BROWSER,
            'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
            'methods' => [
                'SetTitle'=>'InspectId: '.$model['id'],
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

    public function actionQrAll($id, $param1, $param2,$param6, $param8)
    {
        $model = $this->findModel($id);
        $data = [];
        $itemsQuery = $model->getItems();
        $inspectingId = $model->id;

        $hasNoUrut = \common\models\ar\InspectingMklBjItems::find()
            ->where(['inspecting_id' => $inspectingId])
            ->andWhere(['IS NOT', 'no_urut', null])
            ->exists();

        $items = $itemsQuery
            ->orderBy($hasNoUrut ? 'no_urut ASC' : 'id ASC')
            ->all();
    
        foreach ($items as $key => $iI) {
            $roundUp = true;
            if($param6 == 0){
                $roundUp = false;
            }
            if($roundUp){
                $getMeter = round($iI->qty_sum * 0.9144, 1);
            }else{
                $getMeter = round($iI->qty_sum * 0.9144, 2);
            }
            $create_qr = 'INS2-'.$iI->inspecting->id.'-'.$iI->id;
            if ($iI->is_head == 1) {
                // $countKey = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');
                $countItems = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');

                $is_design_or_article = NULL;
                $moProcess = $iI->inspecting->wo->mo->process ?? ($iI->inspecting->wo->scGreige->process ?? null);
                if ($moProcess == TrnScGreige::PROCESS_DYEING) { //1 == dyeing
                    $is_design_or_article = $iI->inspecting->wo->mo->article;
                } else { //2 == printing && //3 == pfp && //4 == digital printing
                    $article = $iI->inspecting->wo->mo->article ?? '';
                    $design = $iI->inspecting->wo->mo->design ?? '';
                    if ($article !== '' && $design !== '') {
                        $is_design_or_article = $article . '/' . $design;
                    } elseif ($article !== '') {
                        $is_design_or_article = $article;
                    } else {
                        $is_design_or_article = $design;
                    }
                }

                $getWidth = $iI->inspecting->wo && $iI->inspecting->wo->scGreige && $iI->inspecting->wo->scGreige->lebar_kain ? TrnScGreige::lebarKainOptions()[$iI->inspecting->wo->scGreige->lebar_kain] : '-';
                $query_builder = new Query;
                $grade_alias = $query_builder->select('*')->from('wms_grade')->where(['=', 'grade_from', ($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)])->one();
                // $getGrade = $iI->gradeOptions()[($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)];
                $getGrade = $grade_alias['grade_to'];

                $no_wo = $iI->inspecting && $iI->inspecting->wo && $iI->inspecting->wo->no ? $iI->inspecting->wo->no : '-';
                $color = $iI->inspecting && $iI->inspecting->moColor->color ? $iI->inspecting->moColor->color : '-';
                $k3l_code = $iI->inspecting && $iI->inspecting->k3l_code ? $iI->inspecting->k3l_code : '-';
                // $length = str_replace(' ', '', $iI->qty_sum.' '.($iI->inspecting->satuan == 1 ? 'YDS / '.$getMeter.' M' : ($iI->inspecting->satuan == 2 ? 'M' : ($iI->inspecting->satuan == 3 ? 'PCS' : 'KG'))));
                 if ($param8 == 1) {
                    $length = str_replace(' ', '', $iI->qty_sum.' '.(
                        $iI->inspecting->satuan == 1
                            ? 'YDS / '.$getMeter.' M'
                            : ($iI->inspecting->satuan == 2
                                ? 'M'
                                : ($iI->inspecting->satuan == 3
                                    ? 'PCS'
                                    : 'KG'))
                    ));
                } else {
                    $length = str_replace(' ', '', $iI->qty_sum.' '.(
                        $iI->inspecting->satuan == 1
                            ? 'YDS'
                            : ($iI->inspecting->satuan == 2
                                ? 'M'
                                : ($iI->inspecting->satuan == 3
                                    ? 'PCS'
                                    : 'KG'))
                    ));
                }
                // $no_lot = $iI->inspecting && $iI->inspecting->no_lot ? $iI->inspecting->no_lot.'/'.($key+1) : '-';
                // Tentukan nomor urut: ambil dari DB jika ada, kalau tidak pakai urutan array
                $noUrut = isset($iI->no_urut) && !empty($iI->no_urut) ? $iI->no_urut : ($key + 1);

                // Gabungkan no_lot/no_urut
                $no_lot = $iI->inspecting && $iI->inspecting->no_lot
                    ? $iI->inspecting->no_lot . '/' . $noUrut
                    : '-';
                $qty_count = $countItems.($key+1).'/'.$countItems.count($model->items);
                $grade = $getWidth.'"/'.$getGrade;
                // $motif_greige = $iI->inspecting->wo->mo->scGreige->greigeGroup->nama_kain;
                $defect = str_replace(',', '|', $iI->defect);

                $production = $param1 == 1 ? 'MADE IN INDONESIA' : ''; // <-- jika ceklis, di munculkan, jika tidak di ceklis tidak di munculkan
                $regisk3l = $param2 == 1 ? 'REGISTRASI K3L!'.$k3l_code : ''; // <-- jika ceklis, di munculkan, jika tidak di ceklis tidak di munculkan

                $qr_code_desc = $regisk3l.
                                '!'.$no_wo.
                                '!'.$is_design_or_article.
                                '!'.$color.
                                '!'.$no_lot.
                                '!'.$length.
                                '!'.$grade.
                                // '!'.$motif_greige.
                                '!'.$defect;
                                '!'.$production;

                $data[] = [
                    'param1' => $param1,
                    'param2' => $param2,
                    'qr_code' => $iI->qr_code ? $iI->qr_code : $create_qr,
                    'no_wo' => $no_wo,
                    'color' => $color,
                    'k3l_code' => $k3l_code,
                    'is_design_or_artikel' => $is_design_or_article ? $is_design_or_article : '-',
                    'length' => $length,
                    'no_lot' => $no_lot,
                    'no_urut' => $noUrut,
                    'qty_count' => $qty_count,
                    'grade' => $grade,
                    'qr_code_desc' => $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc,
                ];

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    $iI->qr_code = $iI->qr_code ? ($iI->qr_code == $create_qr ? $iI->qr_code : $create_qr) : $create_qr;
                    $iI->qr_code_desc = $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc;
                    $iI->qr_print_at = $iI->qr_print_at ? $iI->qr_print_at : date('Y-m-d H:i:s');
                    $iI->save();
                    $transaction->commit();
                }catch (\Throwable $t){
                    $transaction->rollBack();
                    throw $t;
                }
            }
        }
        $content = $this->renderPartial('qr-all', ['model' => $data]);
        // setup kartik\mpdf\Pdf component
        $pdf = new Pdf([
            'mode' => Pdf::MODE_BLANK,
            'format' => [100,50], //THERMAL 100mm x 50mm
            'orientation' => Pdf::ORIENT_PORTRAIT,
            'destination' => Pdf::DEST_BROWSER,
            'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
            'methods' => [
                'SetTitle'=>'InspectId: '.$model['id'],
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
    // public function actionQrAll($id, $param1, $param2,$param6)
    // {
    //     $model = $this->findModel($id);
    //     $data = [];
    //     foreach ($model->getItems()->orderBy('id ASC')->all() as $key => $iI) {
    //         $roundUp = true;
    //         if($param6 == 0){
    //             $roundUp = false;
    //         }
    //         if($roundUp){
    //             $getMeter = round($iI->qty_sum * 0.9144, 1);
    //         }else{
    //             $getMeter = round($iI->qty_sum * 0.9144, 2);
    //         }
    //         $create_qr = 'MKL-'.$iI->inspecting->id.'-'.$iI->id;
    //         if ($iI->is_head == 1) {
    //             // $countKey = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');
    //             $countItems = strlen($iI->qty_count) == 1 ? '00' : (strlen($iI->qty_count) == 2 ? '0' : '');

    //             $is_design_or_article = NULL;
    //             if ($iI->inspecting->jenis == 1) { //1 == dyeing
    //                 $is_design_or_article = $iI->inspecting->wo->mo->article;
    //             } else { //2 == printing && //3 == pfp
    //                 $articleIsNotNull = $iI->inspecting->wo->mo->article ? '/' : '';
    //                 $is_design_or_article = $iI->inspecting->wo->mo->article.$articleIsNotNull.$iI->inspecting->wo->mo->design;
    //             }

    //             $getWidth = $iI->inspecting->wo && $iI->inspecting->wo->scGreige && $iI->inspecting->wo->scGreige->lebar_kain ? TrnScGreige::lebarKainOptions()[$iI->inspecting->wo->scGreige->lebar_kain] : '-';
    //             $query_builder = new Query;
    //             $grade_alias = $query_builder->select('*')->from('wms_grade')->where(['=', 'grade_from', ($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)])->one();
    //             // $getGrade = $iI->gradeOptions()[($iI->grade_up <> NULL ? $iI->grade_up : $iI->grade)];
    //             $getGrade = $grade_alias['grade_to'];

    //             $no_wo = $iI->inspecting && $iI->inspecting->wo && $iI->inspecting->wo->no ? $iI->inspecting->wo->no : '-';
    //             $color = $iI->inspecting && $iI->inspecting->moColor->color ? $iI->inspecting->moColor->color : '-';
    //             $k3l_code = $iI->inspecting && $iI->inspecting->k3l_code ? $iI->inspecting->k3l_code : '-';
    //             $length = str_replace(' ', '', $iI->qty_sum.' '.($iI->inspecting->satuan == 1 ? 'YDS / '.$getMeter.' M' : ($iI->inspecting->satuan == 2 ? 'M' : ($iI->inspecting->satuan == 3 ? 'PCS' : 'KG'))));
    //             $no_lot = $iI->inspecting && $iI->inspecting->no_lot ? $iI->inspecting->no_lot.'/'.($key+1) : '-';
    //             $qty_count = $countItems.($key+1).'/'.$countItems.count($model->items);
    //             $grade = $getWidth.'"/'.$getGrade;
    //             // $motif_greige = $iI->inspecting->wo->mo->scGreige->greigeGroup->nama_kain;
    //             $defect = str_replace(',', '|', $iI->defect);

    //             $production = $param1 == 1 ? 'MADE IN INDONESIA' : ''; // <-- jika ceklis, di munculkan, jika tidak di ceklis tidak di munculkan
    //             $regisk3l = $param2 == 1 ? 'REGISTRASI K3L!'.$k3l_code : ''; // <-- jika ceklis, di munculkan, jika tidak di ceklis tidak di munculkan

    //             $qr_code_desc = $regisk3l.
    //                             '!'.$no_wo.
    //                             '!'.$is_design_or_article.
    //                             '!'.$color.
    //                             '!'.$no_lot.
    //                             '!'.$length.
    //                             '!'.$grade.
    //                             // '!'.$motif_greige.
    //                             '!'.$defect;
    //                             '!'.$production;

    //             $data[] = [
    //                 'param1' => $param1,
    //                 'param2' => $param2,
    //                 'qr_code' => $iI->qr_code ? $iI->qr_code : $create_qr,
    //                 'no_wo' => $no_wo,
    //                 'color' => $color,
    //                 'k3l_code' => $k3l_code,
    //                 'is_design_or_artikel' => $is_design_or_article ? $is_design_or_article : '-',
    //                 'length' => $length,
    //                 'no_lot' => $no_lot,
    //                 'qty_count' => $qty_count,
    //                 'grade' => $grade,
    //                 'qr_code_desc' => $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc,
    //             ];

    //             $transaction = Yii::$app->db->beginTransaction();
    //             try {
    //                 $iI->qr_code = $iI->qr_code ? ($iI->qr_code == $create_qr ? $iI->qr_code : $create_qr) : $create_qr;
    //                 $iI->qr_code_desc = $iI->qr_code_desc ? ($iI->qr_code_desc == $qr_code_desc ? $iI->qr_code_desc : $qr_code_desc) : $qr_code_desc;
    //                 $iI->qr_print_at = $iI->qr_print_at ? $iI->qr_print_at : date('Y-m-d H:i:s');
    //                 $iI->save();
    //                 $transaction->commit();
    //             }catch (\Throwable $t){
    //                 $transaction->rollBack();
    //                 throw $t;
    //             }
    //         }
    //     }
    //     $content = $this->renderPartial('qr-all', ['model' => $data]);
    //     // setup kartik\mpdf\Pdf component
    //     $pdf = new Pdf([
    //         'mode' => Pdf::MODE_BLANK,
    //         'format' => [100,50], //THERMAL 100mm x 50mm
    //         'orientation' => Pdf::ORIENT_PORTRAIT,
    //         'destination' => Pdf::DEST_BROWSER,
    //         'cssFile' => '@vendor/kartik-v/yii2-mpdf/src/assets/kv-mpdf-bootstrap.min.css',
    //         'methods' => [
    //             'SetTitle'=>'InspectId: '.$model['id'],
    //         ],
    //         // 'options' => [
    //         //     'setAutoTopMargin' => 'stretch'
    //         // ],
    //         // 'marginHeader' => 0,
    //         // 'marginFooter' => 0,
    //         'marginTop' => 0,
    //         'marginRight' => 0,
    //         'marginBottom' => 0,
    //         'marginLeft' => 0,
    //         'content' => $content,
    //     ]);

    //     return $pdf->render();
    // }

    protected function findItem($id)
    {
        if (($model = InspectingMklBjItems::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Finds the InspectingMklBj model based on its primary key value.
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

    protected function findItemInStock($id)
    {
        if (($model = TrnGudangJadi::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionHapusSemuaDefect($id)
    {
        $model = $this->findModel($id);

        $items = $model->getItems()->select('id')->asArray()->all();
        $itemIds = array_column($items, 'id');

        if (empty($itemIds)) {
            Yii::$app->session->setFlash('info', 'Tidak ada item untuk dihapus defect-nya.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Hapus semua defect berdasarkan semua item Inspecting terkait
            $deleted = DefectInspectingItem::deleteAll([
                'inspecting_mklbj_item_id' => $itemIds
            ]);

            // Update kolom updated_at & updated_by (integer timestamp)
            $model->updated_at = time();
            $model->updated_by = Yii::$app->user->id;

            if (!$model->save(false, ['updated_at', 'updated_by'])) {
                throw new \yii\web\HttpException(500, 'Gagal memperbarui waktu/user terakhir.');
            }

            $transaction->commit();

            if ($deleted) {
                Yii::$app->session->setFlash('success', "Semua defect ($deleted baris) berhasil dihapus.");
            } else {
                Yii::$app->session->setFlash('warning', 'Tidak ada defect yang ditemukan untuk dihapus.');
            }

        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', 'Gagal menghapus defect: ' . $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Update lot_no for one or more InspectingMklBjItems rows belonging to an InspectingMklBj.
     * @param int $id
     * @return array
     * @throws HttpException
     * @throws \yii\web\MethodNotAllowedHttpException
     * @throws NotFoundHttpException
     */
    public function actionUpdateLotNo($id)
    {
        if (!Yii::$app->request->isAjax) {
            throw new \yii\web\MethodNotAllowedHttpException('Method not allowed.');
        }

        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->findModel($id);

        $itemsPayload = Yii::$app->request->post('items');
        if (!is_array($itemsPayload) || empty($itemsPayload)) {
            throw new \yii\web\BadRequestHttpException('Data No Lot tidak ditemukan.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $updated = [];
            foreach ($itemsPayload as $entry) {
                $itemId = isset($entry['id']) ? (int)$entry['id'] : 0;
                if ($itemId <= 0) {
                    continue;
                }

                $itemModel = InspectingMklBjItems::findOne([
                    'id' => $itemId,
                    'inspecting_id' => $model->id,
                ]);
                if ($itemModel === null) {
                    throw new NotFoundHttpException("Item inspecting #{$itemId} tidak ditemukan.");
                }
                if ((int)$itemModel->is_head !== 1) {
                    throw new \yii\web\ForbiddenHttpException("No Lot hanya dapat diubah pada item dengan is_head = 1.");
                }

                $lotNo = isset($entry['lot_no']) ? trim((string)$entry['lot_no']) : '';
                $itemModel->lot_no = $lotNo === '' ? null : $lotNo;

                if (!$itemModel->save(true, ['lot_no'])) {
                    throw new HttpException(422, 'Gagal menyimpan No Lot: ' . Json::encode($itemModel->getErrors()));
                }

                $updated[$itemId] = $itemModel->lot_no ?? '';
            }

            $transaction->commit();
            return [
                'success' => true,
                'count' => count($updated),
                'items' => $updated,
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

}
