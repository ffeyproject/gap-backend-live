<?php
/**
 * Created by PhpStorm.
 * User: root
 * Date: 07/04/19
 * Time: 23.39
 */

namespace backend\controllers;

use common\models\ar\JualExFinish;
use common\models\ar\MstCustomer;
use common\models\ar\MstGreige;
use common\models\ar\MstGreigeGroup;
use common\models\ar\MstHandling;
use common\models\ar\MstVendor;
use common\models\ar\TrnGreigeKeluar;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKartuProsesDyeing;
use common\models\ar\TrnKartuProsesDyeingItem;
use common\models\ar\TrnKartuProsesPfpItem;
use common\models\ar\TrnKartuProsesPrinting;
use common\models\ar\TrnKartuProsesPrintingItem;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnKirimMakloon;
use common\models\ar\TrnMo;
use common\models\ar\TrnNotif;
use common\models\ar\InspectionNotice;
use common\models\ar\TrnOrderCelup;
use common\models\ar\TrnOrderPfp;
use common\models\ar\TrnPfpKeluar;
use common\models\ar\TrnReturBuyer;
use common\models\ar\TrnReturBuyerItem;
use common\models\ar\TrnSc;
use common\models\ar\TrnScGreige;
use common\models\ar\TrnStockGreige;
use common\models\ar\TrnWo;
use common\models\ar\TrnWoColor;
use Yii;
use yii\base\InvalidArgumentException;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class AjaxController extends Controller
{
    /**
     * @param null $q
     * @param null $id
     * @return array
     * @throws \yii\db\Exception
     * @throws ForbiddenHttpException
     */
    /*public function actionLookupMember($q = null, $id = null){
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query->select(new Expression('id, concat(full_name, \' (\', email, \')\') "text"'))
                ->from('member')
                ->where(['ilike', 'full_name', $q])
                ->orWhere(['ilike', 'email', $q])
                ->limit(20);
            $command = $query->createCommand();
            $data = $command->queryAll();
            $out['results'] = array_values($data);
        }
        elseif ($id > 0) {
            $member = Member::findOne($id);
            $out['results'] = ['id' => $id, 'text' => $member->full_name.' ('.$member->email.')'];
        }
        return $out;
    }*/

    public function actionGreigeSearch($q = null){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => ['id' => '', 'text' => '']];

            if (!is_null($q)) {
                $query = new Query;
                $query->select(new Expression('id, nama_kain "text"'))
                    ->from('mst_greige')
                    ->where(['ilike', 'nama_kain', $q])
                    ->limit(20);
                $command = $query->createCommand();
                $out['results'] = $command->queryAll();
            }

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    public function actionWmsLocations($q = null, $jenis_gudang = null) {
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => []];

            $query = new Query();
            $query->select(new Expression('locs_code AS id, locs_code AS text'))
                ->from('wms_locs_sub')
                ->where(['locs_active' => 'Y']);

            if (!empty($jenis_gudang)) {
                $query->andWhere(['locs_loc_id' => $jenis_gudang]);
            }

            if (!is_null($q) && $q !== '') {
                $query->andWhere(['ilike', 'locs_code', $q]);
            }

            $query->limit(50);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    public function actionGreigeGroupSearch($q = null){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => ['id' => '', 'text' => '']];

            if (!is_null($q)) {
                $query = new Query;
                $query->select(new Expression('id, nama_kain "text"'))
                    ->from('mst_greige_group')
                    ->where(['ilike', 'nama_kain', $q])
                    ->andWhere(['aktif' => true])
                    ->limit(20);
                $command = $query->createCommand();
                $out['results'] = $command->queryAll();
            }

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    /**
     * @param null $q
     * @return array
     * @throws ForbiddenHttpException
     * @throws \yii\db\Exception
     */
    public function actionCustomerSearch($q = null){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => ['id' => '', 'text' => '']];

            if (!is_null($q)) {
                $query = new Query;
                $query->select(new Expression('id, name "text"'))
                    ->from('mst_customer')
                    ->where(['ilike', 'name', $q])
                    ->limit(20);
                $command = $query->createCommand();
                $out['results'] = $command->queryAll();
            }

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    /**
     * @param null $q
     * @return array
     * @throws ForbiddenHttpException
     * @throws \yii\db\Exception
     */
    public function actionCustomerNoAndNameSearch($q = null){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => ['id' => '', 'text' => '']];

            if (!is_null($q)) {
                $query = new Query;
                $query->from('mst_customer')
                    ->select(new Expression('id, concat(name, \' (\', cust_no, \')\') "text"'))
                    ->where(['ilike', 'name', $q])
                    ->orWhere(['ilike', 'cust_no', $q])
                    ->limit(20);
                $command = $query->createCommand();
                $out['results'] = $command->queryAll();
            }

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    /**
     * @param null $q
     * @return array
     * @throws ForbiddenHttpException
     * @throws \yii\db\Exception
     */
    public function actionJualExFinishSearch($q = null){
        if(Yii::$app->request->isAjax){
            Yii::$app->response->format = Response::FORMAT_JSON;
            $out = ['results' => ['id' => '', 'text' => '']];

            if (!is_null($q)) {
                $query = new Query;
                $query->select(new Expression('id, no "text"'))
                    ->from(JualExFinish::tableName())
                    ->where(['ilike', 'no', $q])
                    ->andWhere(['not', ['no_urut' => null]])
                    ->limit(20);
                $command = $query->createCommand();
                $out['results'] = $command->queryAll();
            }

            return $out;
        }

        throw new ForbiddenHttpException('Method tidak diizinkan');
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupGreigeGroup($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query->select(new Expression('id, nama_kain "text"'))
                ->from(MstGreigeGroup::tableName())
                ->where(['ilike', 'nama_kain', $q])
                ->andWhere(['aktif'=>true])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param int $id
     * @return array|null
     */
    public function actionGetGreigeGroup($id){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = MstGreigeGroup::findOne($id);
        if($model !== null){
            return [
                'id' => $model->id,
                'nama_kain' => $model->nama_kain,
                'qty_per_batch' => (float)$model->qty_per_batch,
                'unit' => (int)$model->unit,
                'unit_name' => $model->unitName,
                'nilai_penyusutan' => (float)$model->nilai_penyusutan,
                'qty_finish' => (float)$model->qtyFinish,
                'qty_finish_to_yard' => (float)$model->qtyFinishToYard,
                'qty_finish_to_meter' => (float)$model->qtyFinishToMeter,
                'lebar_kain' => (float)$model->lebar_kain,
            ];
        }
        return null;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupGreige($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                //->select(new Expression('id, nama_kain "text"'))
                //->select(new Expression("id, CONCAT(nama_kain, ' (Alias: ', alias, ')') AS \"text\""))
                ->select(new Expression("id, CONCAT(nama_kain, ' (Alias: ', alias, ')') \"text\""))
                ->from(MstGreige::tableName())
                ->where(['ilike', 'nama_kain', $q])
                ->andWhere(['aktif'=>true])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupHandling($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                ->select(new Expression("id, name \"text\""))
                ->from(MstHandling::tableName())
                ->where(['ilike', 'name', $q])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoAll($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnWo::find()
                ->select([
                    'trn_wo.id',
                    'trn_wo.no as text',
                    'motif' => 'mst_greige.nama_kain',
                ])
                ->joinWith('greige', false)
                ->where(['ilike', 'trn_wo.no', $q])
                ->andWhere(['trn_wo.status'=>TrnWo::STATUS_APPROVED])
                ->orderBy(['trn_wo.id' => SORT_DESC])
                ->asArray()
            ;

            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoOnlyByNo($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if ($q !== null) {
            $query = TrnWo::find()
                ->select([
                    'trn_wo.id',
                    'trn_wo.no as text',
                ])
                ->where(['ilike', 'trn_wo.no', $q])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoByNo($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if ($q !== null) {
            $query = TrnWo::find()
                ->select([
                    'trn_wo.no as id',
                    'trn_wo.no as text',
                    'motif' => 'mst_greige.nama_kain',
                ])
                ->joinWith('greige', false)
                ->where(['ilike', 'trn_wo.no', $q])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWo($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            /*$query = new Query;
            $query->select(new Expression('id, no "text"'))
                ->from(TrnWo::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnWo::STATUS_APPROVED])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();*/

            $query = TrnWo::find()
                ->joinWith('scGreige', false)
                ->select(new Expression('trn_wo.sc_greige_id, trn_wo.id, trn_wo.no "text"'))
                ->where(['ilike', 'trn_wo.no', $q])
                ->andWhere(['trn_wo.status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['<>', 'trn_wo.jenis_order', TrnSc::JENIS_ORDER_MAKLOON])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoDyeing($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnWo::find()
                ->joinWith('scGreige', false)
                ->select(new Expression('trn_wo.id, trn_wo.sc_greige_id, trn_wo.no "text"'))
                ->where(['ilike', 'trn_wo.no', $q])
                ->andWhere(['trn_sc_greige.process'=>TrnScGreige::PROCESS_DYEING])
                ->andWhere(['trn_wo.status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['<>', 'trn_wo.jenis_order', TrnSc::JENIS_ORDER_MAKLOON])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoColor(){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = [];
        $wo_id = Yii::$app->request->post('data');
        if (!is_null($wo_id)) {
            $query = TrnWoColor::find()
                ->with('moColor')
                ->where(['trn_wo_color.wo_id' => $wo_id])
                ->asArray()
            ;
            $out = $query->all();
        }

        return $out;
    }

    /**
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoColorByKirimMakloon(){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = [];
        $id = Yii::$app->request->post('data');
        if (!is_null($id)) {
            $model = TrnKirimMakloon::findOne($id);
            $query = TrnWoColor::find()
                ->with('moColor')
                ->where(['trn_wo_color.wo_id' => $model->wo_id])
                ->limit(20)
                ->asArray()
            ;
            $out = $query->all();
        }

        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupOrderPfp($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnOrderPfp::find()
                ->select(new Expression('id, status, no "text"'))
                ->where(['ilike', 'no', $q])
                ->andWhere(['<>', 'status', TrnOrderPfp::STATUS_DRAFT])
                //->andWhere(['status' => TrnOrderPfp::STATUS_APPROVED])
                ->orderBy(['id' => SORT_DESC])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupOrderPfpPersiapan($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnOrderPfp::find()
                ->select(new Expression('id, status, no "text"'))
                ->where(['ilike', 'no', $q])
                ->andWhere(['<>', 'status', TrnOrderPfp::STATUS_DRAFT])
                ->andWhere(['jenis_gudang' => TrnStockGreige::JG_PFP_PERSIAPAN])
                ->orderBy(['id' => SORT_DESC])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupOrderCelup($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnOrderCelup::find()
                ->select(new Expression('id, status, no "text"'))
                ->where(['ilike', 'no', $q])
                ->andWhere(['<>', 'status', TrnOrderCelup::STATUS_DRAFT])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoPrinting($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $currentYear = (int)date('Y');
            $previousYear = $currentYear - 1;

            $query = TrnWo::find()
                ->joinWith('scGreige', false)
                ->select(new Expression('trn_wo.sc_greige_id, trn_wo.id, trn_wo.no "text"'))
                ->where(['ilike', 'trn_wo.no', $q])
                ->andWhere(['trn_sc_greige.process'=>TrnScGreige::PROCESS_PRINTING])
                ->andWhere(['trn_wo.status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['<>', 'trn_wo.jenis_order', TrnSc::JENIS_ORDER_MAKLOON])
                ->andWhere(['between', 'trn_wo.date', "{$previousYear}-01-01", "{$currentYear}-12-31"])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoMakloon($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query->select(new Expression('id, no "text"'))
                ->from(TrnWo::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['trn_wo.jenis_order'=>TrnSc::JENIS_ORDER_MAKLOON])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();

            /*$query = TrnWo::find()
                ->joinWith('scGreige', false)
                ->select(new Expression('trn_wo.sc_greige_id, trn_wo.id, trn_wo.no "text"'))
                ->where(['ilike', 'trn_wo.no', $q])
                ->andWhere(['trn_sc_greige.process'=>TrnScGreige::PROCESS_DYEING])
                ->andWhere(['trn_wo.status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['trn_wo.jenis_order'=>TrnSc::JENIS_ORDER_MAKLOON])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();*/
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupWoBeliJadi($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query->select(new Expression('id, no "text"'))
                ->from(TrnWo::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnWo::STATUS_APPROVED])
                ->andWhere(['trn_wo.jenis_order'=>TrnSc::JENIS_ORDER_BARANG_JADI])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionLookupPlGreigeNoDoc($q = null){
        //sleep(2);

        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = [];
        if (!is_null($q)) {
            $query = new Query;
            $query->from(TrnStockGreige::tableName())
                ->where(['no_document'=>$q]);
            $out = $query->one();

            if(!$out){throw new NotFoundHttpException('Data tidak ditemukan.');}

            $greige = $query->select(['id', 'nama_kain'])
            ->from(MstGreige::tableName())
            ->where(['id'=>$out['greige_id']])
            ->one();

            if(!$greige){throw new NotFoundHttpException('Data tidak ditemukan.');}

            $out['greige'] = $greige;
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupKartuProsesDyeing($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnKartuProsesDyeing::find()
                ->joinWith('wo')
                ->select(new Expression('trn_kartu_proses_dyeing.id, trn_kartu_proses_dyeing.no "text", trn_wo.id "wo_id", trn_wo.no "wo_no"'))
                ->where(['ilike', 'trn_kartu_proses_dyeing.no', $q])
                ->andWhere(['trn_kartu_proses_dyeing.status'=>TrnKartuProsesDyeing::STATUS_GANTI_GREIGE])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     */
    public function actionLookupNkAll($q = null, $wo_no = null){
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        
        if (!empty($q) || !empty($wo_no)) {
            // UNION query for Dyeing, PFP, and Printing
            
            // Dyeing
            $queryDyeing = \common\models\ar\TrnKartuProsesDyeing::find()
                ->select(new \yii\db\Expression('trn_kartu_proses_dyeing.id, trn_kartu_proses_dyeing.nomor_kartu "text"'));
            if (!empty($q)) {
                $queryDyeing->where(['ilike', 'trn_kartu_proses_dyeing.nomor_kartu', $q]);
            }
            if (!empty($wo_no)) {
                $queryDyeing->joinWith('wo', false)->andWhere(['trn_wo.no' => $wo_no]);
            }
            
            // PFP
            $queryPfp = \common\models\ar\TrnKartuProsesPfp::find()
                ->select(new \yii\db\Expression('trn_kartu_proses_pfp.id, trn_kartu_proses_pfp.nomor_kartu "text"'));
            if (!empty($q)) {
                $queryPfp->where(['ilike', 'trn_kartu_proses_pfp.nomor_kartu', $q]);
            }
            if (!empty($wo_no)) {
                $queryPfp->joinWith('orderPfp', false)->andWhere(['trn_order_pfp.no' => $wo_no]);
            }
            
            // Printing
            $queryPrinting = \common\models\ar\TrnKartuProsesPrinting::find()
                ->select(new \yii\db\Expression('trn_kartu_proses_printing.id, trn_kartu_proses_printing.nomor_kartu "text"'));
            if (!empty($q)) {
                $queryPrinting->where(['ilike', 'trn_kartu_proses_printing.nomor_kartu', $q]);
            }
            if (!empty($wo_no)) {
                $queryPrinting->joinWith('wo', false)->andWhere(['trn_wo.no' => $wo_no]);
            }
            
            $queryDyeing->union($queryPfp)->union($queryPrinting);
            $queryDyeing->limit(20);
            $out['results'] = $queryDyeing->asArray()->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupKartuProsesPrinting($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = TrnKartuProsesPrinting::find()
                ->joinWith('wo')
                ->select(new Expression('trn_kartu_proses_printing.id, trn_kartu_proses_printing.no "text", trn_wo.id "wo_id", trn_wo.no "wo_no"'))
                ->where(['ilike', 'trn_kartu_proses_printing.no', $q])
                ->andWhere(['trn_kartu_proses_printing.status'=>TrnKartuProsesPrinting::STATUS_GANTI_GREIGE])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws ForbiddenHttpException
     * @throws \yii\db\Exception
     */
    public function actionGetNotif(){
        $userId = Yii::$app->user->id;
        if (!$userId) {
            throw new ForbiddenHttpException();
        }
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        Yii::$app->session->close();
        $result = [
            'inspections' => InspectionNotice::isMarketing($userId) ? InspectionNotice::unread($userId)->all() : [],
            'notif' => [],
            'msg' => [],
            'task' => [],
        ];
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (Yii::$app->request->isPost && (int)Yii::$app->request->post('chatAccount') === (int)$userId) {
            $result['chatUnread'] = (int)Yii::$app->db->createCommand(<<<'SQL'
WITH heartbeat AS (
    INSERT INTO chat_presence (user_id, seen_at) VALUES (:me, :now)
    ON CONFLICT (user_id) DO UPDATE SET seen_at = EXCLUDED.seen_at
    WHERE chat_presence.seen_at <= EXCLUDED.seen_at - 15
)
SELECT COUNT(*) FROM chat_message WHERE recipient_id = :me AND read_at IS NULL
SQL
                , [':me' => $userId, ':now' => time()])->queryScalar();
        }

        /* @var $datas TrnNotif[]*/
        $datas = TrnNotif::find()->where(['user_id'=>$userId, 'read'=>false])->asArray()->all();
        foreach ($datas as $data) {
            switch ($data['type']){
                case TrnNotif::TYPE_NOTIFICATION:
                    $result['notif'][] = '<li><a href="'.$data['link'].'"><h3><small>'.$data['message'].'</small></h3></a></li>';
                    break;
                case TrnNotif::TYPE_MESSAGE:
                    $result['msg'][] = '<li><a href="'.$data['link'].'"><h3><small>'.$data['message'].'</small></h3></a></li>';
                    break;
                case TrnNotif::TYPE_TASK:
                    $result['task'][] = '<li><a href="'.$data['link'].'"><h3><small>'.$data['message'].'</small></h3></a></li>';
                    break;
            }
        }

        return $result;
    }

    public function actionInspectionDetail($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        $userId = Yii::$app->user->id;
        if (!InspectionNotice::isMarketing($userId)) {
            throw new ForbiddenHttpException();
        }
        $detail = InspectionNotice::details($userId, (int)$id);
        if (!$detail) {
            throw new NotFoundHttpException('Detail inspeksi tidak tersedia.');
        }
        return $detail;
    }

    public function actionReadInspection()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $userId = Yii::$app->user->id;
        $id = filter_var(Yii::$app->request->post('id'), FILTER_VALIDATE_INT);
        if (!Yii::$app->request->isPost || !$id || !InspectionNotice::isMarketing($userId)) {
            throw new ForbiddenHttpException();
        }
        $owned = InspectionNotice::unread($userId)->select('n.id')->andWhere(['n.id' => $id]);
        Yii::$app->db->createCommand()->update('inspection_notice', ['read_at' => time()],
            ['and', ['id' => $owned], ['read_at' => null]])->execute();
        return ['success' => true];
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupKirimMakloonPosted($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                ->select(new Expression("id, no \"text\""))
                ->from(TrnKirimMakloon::tableName())
                ->where(['ilike', 'no', $q])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupReturBuyerRepair($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                ->select(new Expression("id, no \"text\""))
                ->from(TrnReturBuyer::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnReturBuyer::STATUS_REPAIR])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupReturBuyerRedyeing($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                ->select(new Expression("id, no \"text\""))
                ->from(TrnReturBuyer::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnReturBuyer::STATUS_RE_DYEING])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @param null $q
     * @return array
     * @throws \yii\db\Exception
     */
    public function actionLookupSc($q = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query
                ->select(new Expression("id, no \"text\""))
                ->from(TrnSc::tableName())
                ->where(['ilike', 'no', $q])
                ->andWhere(['status'=>TrnSc::STATUS_APPROVED])
                ->limit(20);
            $command = $query->createCommand();
            $out['results'] = $command->queryAll();
        }
        return $out;
    }

    /**
     * @return int
     * @throws NotFoundHttpException
     */
    public function actionLookupReWo(){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $nomorWo = null;

        $data = Yii::$app->request->post('reWo');
        if(!empty($data)){
            $nomorWo = $data;
        }

        if($nomorWo === null){
            throw new InvalidArgumentException('parameter nomor WO tidah boleh kosong');
        }

        $row = (new Query())
            ->select(['mo_id', 'no', 'id'])
            ->from(TrnWo::tableName())
            ->where(['no'=>$nomorWo])
            ->one();

        if($row){
            $mo = (new Query())
                ->from(TrnMo::tableName())
                ->where(['id'=>$row['mo_id']])
                ->one();
            return $mo;
        }

        throw new NotFoundHttpException('WO dengan nomor: '.$nomorWo.' tidak ditemukan.');
    }

    /**
     * @param null $q
     * @param null $id
     * @return array
     */
    public function actionLookupKpById($q = null, $id = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = null;
        if (!is_null($q)) {
            switch ($q){
                case 'dyeing':
                    $out = TrnKartuProsesDyeing::find()
                        ->joinWith(['wo.mo.sc.cust', 'wo.greige', 'woColor.moColor'])
                        ->where(['trn_kartu_proses_dyeing.id'=>$id])
                        ->asArray()
                        ->one()
                    ;
                    break;
                case 'printing':
                    $out = TrnKartuProsesPrinting::find()
                        ->joinWith(['wo.mo.sc.cust', 'wo.greige', 'woColor.moColor'])
                        ->where(['trn_kartu_proses_printing.id'=>$id])
                        ->asArray()
                        ->one()
                    ;
                    break;
                case 'pfp':
                    $out = \common\models\ar\TrnKartuProsesPfp::find()
                        ->with(['orderPfp.greige', 'greige'])
                        ->where(['trn_kartu_proses_pfp.id'=>$id])
                        ->asArray()
                        ->one()
                    ;
                    break;
            }
        }
        return $out;
    }

    /**
     * Cek apakah kartu proses sudah pernah diinput inspecting dengan jenis inspeksi Fresh Order.
     * @param null $jenis_order dyeing|printing
     * @param null $kartu_proses_id
     * @return array
     */
    public function actionCheckInspectingFreshOrder($jenis_order = null, $kartu_proses_id = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['exists' => false];

        if (empty($jenis_order) || empty($kartu_proses_id)) {
            return $out;
        }

        switch ($jenis_order){
            case 'dyeing':
                $kp = TrnKartuProsesDyeing::find()->with(['wo', 'woColor.moColor'])->where(['id'=>$kartu_proses_id])->one();
                $kpColumn = 'kartu_process_dyeing_id';
                break;
            case 'printing':
                $kp = TrnKartuProsesPrinting::find()->with(['wo', 'woColor.moColor'])->where(['id'=>$kartu_proses_id])->one();
                $kpColumn = 'kartu_process_printing_id';
                break;
            default:
                return $out;
        }

        if ($kp === null) {
            return $out;
        }

        $inspectings = \common\models\ar\TrnInspecting::find()
            ->select(['id', 'no', 'tanggal_inspeksi', 'status'])
            ->where([$kpColumn => $kp->id, 'jenis_inspek' => \common\models\ar\TrnInspecting::FRESH_INSPEKSI])
            ->orderBy(['id' => SORT_ASC])
            ->asArray()
            ->all();

        $statusOptions = \common\models\ar\TrnInspecting::statusOptions();
        foreach ($inspectings as &$inspecting) {
            $inspecting['status_label'] = isset($statusOptions[$inspecting['status']]) ? $statusOptions[$inspecting['status']] : '-';
        }
        unset($inspecting);

        if (!empty($inspectings)) {
            $out = [
                'exists' => true,
                'nomor_kartu' => $kp->nomor_kartu,
                'wo_no' => $kp->wo ? $kp->wo->no : null,
                'warna' => ($kp->woColor && $kp->woColor->moColor) ? $kp->woColor->moColor->color : null,
                'inspectings' => $inspectings,
            ];
        }

        return $out;
    }

    /**
     * Cek apakah inspecting makloon/barang jadi Fresh Order dengan WO, No Lot dan Warna yang sama sudah ada.
     * @param null $wo_id
     * @param null $wo_color_id
     * @param null $no_lot
     * @return array
     */
    public function actionCheckInspectingMklBjFreshOrder($wo_id = null, $wo_color_id = null, $no_lot = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['exists' => false];

        $noLot = trim((string)$no_lot);
        if (empty($wo_id) || empty($wo_color_id) || $noLot === '') {
            return $out;
        }

        $inspectings = \common\models\ar\InspectingMklBj::find()
            ->select(['id', 'no', 'tgl_inspeksi AS tanggal_inspeksi', 'status'])
            ->where([
                'wo_id' => $wo_id,
                'wo_color_id' => $wo_color_id,
                'jenis_inspek' => \common\models\ar\InspectingMklBj::FRESH_INSPEKSI,
            ])
            ->andWhere(new Expression('LOWER(TRIM(no_lot)) = LOWER(:noLot)', [':noLot' => $noLot]))
            ->orderBy(['id' => SORT_ASC])
            ->asArray()
            ->all();

        if (empty($inspectings)) {
            return $out;
        }

        $statusOptions = \common\models\ar\InspectingMklBj::statusOptions();
        foreach ($inspectings as &$inspecting) {
            $inspecting['status_label'] = isset($statusOptions[$inspecting['status']]) ? $statusOptions[$inspecting['status']] : '-';
        }
        unset($inspecting);

        $woColor = TrnWoColor::find()->with(['wo', 'moColor'])->where(['id' => $wo_color_id])->one();

        return [
            'exists' => true,
            'wo_no' => ($woColor && $woColor->wo) ? $woColor->wo->no : null,
            'no_lot' => $noLot,
            'warna' => ($woColor && $woColor->moColor) ? $woColor->moColor->color : null,
            'inspectings' => $inspectings,
        ];
    }

    /**
     * @param null $q
     * @param null $jenis_order
     * @return array
     */
    public function actionLookupInspectingKartuProses($q = null, $jenis_order = null){
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => []];

        if (!empty($jenis_order)) {
            switch ($jenis_order){
                case 'dyeing':
                    $query = TrnKartuProsesDyeing::find()
                        ->select(new Expression('id, no "text"'))
                        ->andWhere(['status'=>[
                            TrnKartuProsesDyeing::STATUS_APPROVED, 
                            TrnKartuProsesDyeing::STATUS_INSPECTED, 
                            TrnKartuProsesDyeing::STATUS_MAKE_UP_PACKING, 
                            TrnKartuProsesDyeing::STATUS_TERIMA_GUDANG_JADI, 
                            TrnKartuProsesDyeing::STATUS_PERIKSA_PENGIRIMAN
                        ]]);
                    if (!empty($q)) {
                        $query->andWhere(['ilike', 'no', $q]);
                    }
                    $out['results'] = $query->limit(20)->asArray()->all();
                    break;
                case 'printing':
                    $query = TrnKartuProsesPrinting::find()
                        ->select(new Expression('id, no "text"'))
                        ->andWhere(['status'=>TrnKartuProsesDyeing::STATUS_APPROVED]);
                    if (!empty($q)) {
                        $query->andWhere(['ilike', 'no', $q]);
                    }
                    $out['results'] = $query->limit(20)->asArray()->all();
                    break;
                case 'memo_repair':
                    $query = \common\models\ar\TrnMemoRepair::find()
                        ->select(new Expression('id, no "text"'))
                        ->andWhere(['status'=>\common\models\ar\TrnMemoRepair::STATUS_REPAIRED]);
                    if (!empty($q)) {
                        $query->andWhere(['ilike', 'no', $q]);
                    }
                    $out['results'] = $query->limit(20)->asArray()->all();
                    break;
            }
        }
        return $out;
    }

    /**
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionLookupStockGreigeFresh($q){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $out = ['results' => ['id' => '', 'text' => '']];

        if (!is_null($q)) {
            /*$query = TrnStockGreige::find()
                ->joinWith('greige', false)
                ->select(new Expression("trn_stock_greige.id, CONCAT(trn_stock_greige.id, ' | ', mst_greige.nama_kain) AS text"))
                ->where(['trn_stock_greige.status'=>TrnStockGreige::STATUS_VALID])
                ->andWhere(['ilike', 'mst_greige.nama_kain', $q])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();*/

            $stocks = TrnStockGreige::find()
                ->joinWith('greige')
                ->where(['trn_stock_greige.status'=>TrnStockGreige::STATUS_VALID])
                ->andWhere(['ilike', 'mst_greige.nama_kain', $q])
                ->limit(20)
                ->asArray()
                ->all()
            ;

            $out['results'] = [];

            foreach ($stocks as $stock) {
                $panjang = Yii::$app->formatter->asDecimal($stock['panjang_m']);
                $out['results'][] = [
                    'id'=>$stock['id'],
                    'text'=>$stock['id'].
                        ' | '.$stock['greige']['nama_kain'].
                        ' | '.TrnStockGreige::gradeOptions()[$stock['grade']].
                        ' | '.$panjang.
                        ' | '.$stock['lot_lusi'].
                        ' | '.$stock['lot_pakan'].
                        ' | '.TrnStockGreige::asalGreigeOptions()[$stock['asal_greige']]
                ];
            }
        }

        return $out;
    }

    /**
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionGudangJadiByKeys(){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $data = Yii::$app->request->post('data');

        $response = [];
        $models = TrnGudangJadi::findAll(['id'=>$data]);
        $no = 1;
        foreach ($models as $model) {
            $response[] = [
                'no'=>$no,
                //'qty'=>$model->qty,
                'qty'=>Yii::$app->formatter->asDecimal($model->qty),
                'grade'=>$model->gradeName
            ];

            $no ++;
        }


        return $response;
    }

    /**
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionLookupPfpKeluar($q){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $out = ['results' => ['id' => '', 'text' => '']];

        if (!is_null($q)) {
            $query = TrnPfpKeluar::find()
                ->select(["*", new Expression("no AS text")])
                ->where(['status'=>TrnPfpKeluar::STATUS_APPROVED])
                ->andWhere(['ilike', 'no', $q])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }

        return $out;
    }

    /**
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionLookupVendor($q){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $out = ['results' => ['id' => '', 'text' => '']];

        if (!is_null($q)) {
            $query = MstVendor::find()
                ->select(["*", new Expression("name AS text")])
                ->where(['aktif'=>true])
                ->andWhere(['ilike', 'name', $q])
                ->limit(20)
                ->asArray()
            ;
            $out['results'] = $query->all();
        }

        return $out;
    }

    /**
     * @return array
     * @throws NotFoundHttpException
     */
    // public function actionLookupKartuProsesStock($processId, $kartuProsesId, $greigeId, $asalGreige, $jenisGudang, $q){
    //     Yii::$app->response->format = Response::FORMAT_JSON;

    //     $dataPencarian = explode('*', $q);
    //     $noDocument = isset($dataPencarian[0]) ? $dataPencarian[0] : null;
    //     $qty = isset($dataPencarian[1]) ? $dataPencarian[1] : null;
    //     $grade = isset($dataPencarian[2]) ? $dataPencarian[2] : null;
    //     $lotLusi = isset($dataPencarian[3]) ? $dataPencarian[3] : null;
    //     $lotPakan = isset($dataPencarian[4]) ? $dataPencarian[4] : null;
    //     $ketWeaving = isset($dataPencarian[5]) ? $dataPencarian[5] : null;

    //     $qStockOptionList = TrnStockGreige::find()
    //         ->with('greige')
    //         ->where(['status'=>TrnStockGreige::STATUS_VALID])
    //         ->andWhere(['greige_id'=>$greigeId])
    //         ->andWhere(['asal_greige'=>$asalGreige])
    //         ->andWhere(['jenis_gudang'=>$jenisGudang])
    //         ->andFilterWhere(['ilike', 'no_document', $noDocument])
    //         ->andFilterWhere(['lot_lusi'=>$lotLusi])
    //         ->andFilterWhere(['lot_pakan'=>$lotPakan])
    //         ->andFilterWhere(['status_tsd'=>$ketWeaving])
    //     ;

    //     switch ($processId){
    //         case TrnScGreige::PROCESS_DYEING:
    //             $selectedItems = TrnKartuProsesDyeingItem::find()
    //                 ->select(['id', 'stock_id'])
    //                 ->where(['kartu_process_id'=>$kartuProsesId])
    //                 ->asArray()
    //                 ->all();
    //             $selectedItemsIds = ArrayHelper::getColumn($selectedItems, 'stock_id');
    //             if(!empty($selectedItemsIds)){
    //                 $qStockOptionList->andWhere(['not in', 'id', $selectedItemsIds]);
    //             }
    //             break;
    //         case TrnScGreige::PROCESS_PRINTING:
    //             $selectedItems = TrnKartuProsesPrintingItem::find()
    //                 ->select(['id', 'stock_id'])
    //                 ->where(['kartu_process_id'=>$kartuProsesId])
    //                 ->asArray()
    //                 ->all();
    //             $selectedItemsIds = ArrayHelper::getColumn($selectedItems, 'stock_id');
    //             if(!empty($selectedItemsIds)){
    //                 $qStockOptionList->andWhere(['not in', 'id', $selectedItemsIds]);
    //             }
    //             break;
    //         case TrnScGreige::PROCESS_PFP:
    //             $selectedItems = TrnKartuProsesPfpItem::find()
    //                 ->select(['id', 'stock_id'])
    //                 ->where(['kartu_process_id'=>$kartuProsesId])
    //                 ->asArray()
    //                 ->all();
    //             $selectedItemsIds = ArrayHelper::getColumn($selectedItems, 'stock_id');
    //             if(!empty($selectedItemsIds)){
    //                 $qStockOptionList->andWhere(['not in', 'id', $selectedItemsIds]);
    //             }
    //             break;
    //     }

    //     if($qty > 0){
    //         $qStockOptionList->andWhere(['panjang_m'=>$qty]);
    //     }

    //     switch ($grade){
    //         case 'a':
    //         case 'A':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_A]);
    //             break;
    //         case 'b':
    //         case 'B':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_B]);
    //             break;
    //         case 'c':
    //         case 'C':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_C]);
    //             break;
    //         case 'd':
    //         case 'D':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_D]);
    //             break;
    //         case 'e':
    //         case 'E':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_E]);
    //             break;
    //         case 'ng':
    //         case 'NG':
    //             $qStockOptionList->andWhere(['grade'=>TrnStockGreige::GRADE_NG]);
    //             break;
    //         default:
    //     }

    //     $qStockOptionList->limit(20);

    //     //$out = ['results' => ['id' => '', 'text' => '']];
    //     $out = ['results'=>[]];
    //     foreach ($qStockOptionList->asArray()->all() as $item) {
    //         $panjang = Yii::$app->formatter->asDecimal($item['panjang_m']);

    //         switch ($item['status_tsd']) {
    //             case TrnStockGreige::STATUS_TSD_SM:
    //             case TrnStockGreige::STATUS_TSD_SA:
    //             case TrnStockGreige::STATUS_TSD_ST:
    //                 $ketWv = ' | Ket. Weaving: '.TrnStockGreige::tsdOptions()[$item['status_tsd']].' &#9940;';
    //                 break;
    //             case TrnStockGreige::STATUS_TSD_TSD:
    //                 $ketWv = ' | Ket. Weaving: '.TrnStockGreige::tsdOptions()[$item['status_tsd']].' &#9851;';
    //                 break;
    //             default:
    //                 $ketWv = ' | Ket. Weaving: '.TrnStockGreige::tsdOptions()[$item['status_tsd']].' &#9737;';
    //         }
    //         $text = 'Greige: '.$item['greige']['nama_kain'].
    //             ' | Grade: '.TrnStockGreige::gradeOptions()[$item['grade']].
    //             ' | Lapak: '.$item['no_lapak'].
    //             ' | Panjang: '.$panjang.'M | No Doc.: '.$item['no_document'].
    //             ' | No. MC.: '.$item['no_set_lusi'].
    //             ' | Lot Lusi: '.$item['lot_lusi'].
    //             ' | Lot Pakan: '.$item['lot_pakan'].
    //             $ketWv
    //         ;
    //         $out['results'][] = ['id'=>$item['id'], 'text'=>$text, 'data'=>$item];
    //     }

    //     return $out;
    // }

    public function actionLookupKartuProsesStock($processId, $kartuProsesId, $greigeId, $asalGreige, $jenisGudang, $q)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $kartuPrinting = ($processId == TrnScGreige::PROCESS_PRINTING)
            ? TrnKartuProsesPrinting::findOne($kartuProsesId)
            : null;
        $isDigitalPrinting = ($kartuPrinting !== null && $kartuPrinting->jenis_printing == TrnKartuProsesPrinting::JENIS_PRINTING_DIGITAL);

        $dataPencarian = explode('*', $q);
        $noDocument = isset($dataPencarian[0]) && trim($dataPencarian[0]) !== '' ? trim($dataPencarian[0]) : null;
        $qty        = isset($dataPencarian[1]) && trim($dataPencarian[1]) !== '' ? trim($dataPencarian[1]) : null;
        $grade      = !$isDigitalPrinting ? ($dataPencarian[2] ?? null) : null;
        $lotLusi    = !$isDigitalPrinting ? ($dataPencarian[3] ?? null) : null;
        $lotPakan   = !$isDigitalPrinting ? ($dataPencarian[4] ?? null) : null;
        $ketWeaving = !$isDigitalPrinting ? ($dataPencarian[5] ?? null) : null;

        $qStockOptionList = TrnStockGreige::find()
            ->with('greige')
            ->where(['status' => TrnStockGreige::STATUS_VALID])
            ->andWhere(['greige_id' => $greigeId])
            ->andWhere(['asal_greige' => $asalGreige])
            ->andWhere(['jenis_gudang' => $jenisGudang]);

        if ($isDigitalPrinting && strpos($q, '*') === false && $noDocument !== null && is_numeric($noDocument)) {
            $qStockOptionList->andWhere([
                'or',
                ['ilike', 'no_document', $noDocument],
                ['panjang_m' => (float)$noDocument],
            ]);
        } else {
            $qStockOptionList
                ->andFilterWhere(['ilike', 'no_document', $noDocument])
                ->andFilterWhere(['lot_lusi' => $lotLusi])
                ->andFilterWhere(['lot_pakan' => $lotPakan])
                ->andFilterWhere(['status_tsd' => $ketWeaving]);
        }

        // Exclude stock yg sudah dipakai
        switch ($processId) {
            case TrnScGreige::PROCESS_DYEING:
                $selectedItems = TrnKartuProsesDyeingItem::find()
                    ->select(['stock_id'])
                    ->where(['kartu_process_id' => $kartuProsesId])
                    ->column();
                if (!empty($selectedItems)) {
                    $qStockOptionList->andWhere(['not in', 'id', $selectedItems]);
                }
                break;

            case TrnScGreige::PROCESS_PRINTING:
                $selectedItems = TrnKartuProsesPrintingItem::find()
                    ->select(['stock_id'])
                    ->where(['kartu_process_id' => $kartuProsesId])
                    ->column();
                if (!empty($selectedItems)) {
                    $qStockOptionList->andWhere(['not in', 'id', $selectedItems]);
                }

                if ((int)$jenisGudang === TrnStockGreige::JG_PFP) {
                    $qStockOptionList->andWhere(['trn_stock_greige.pfp_jenis_gudang' => TrnStockGreige::PFP_JG_TWO]);
                }

                $kartuPrinting = TrnKartuProsesPrinting::findOne($kartuProsesId);
                if ($kartuPrinting !== null && !empty($kartuPrinting->jenis_printing)) {
                    $qStockOptionList->andWhere([
                        'or',
                        ['!=', 'trn_stock_greige.pfp_jenis_gudang', TrnStockGreige::PFP_JG_TWO],
                        ['trn_stock_greige.pfp_jenis_gudang' => null],
                        ['trn_stock_greige.jenis_printing' => $kartuPrinting->jenis_printing]
                    ]);
                }
                break;

            case TrnScGreige::PROCESS_PFP:
                $selectedItems = TrnKartuProsesPfpItem::find()
                    ->select(['stock_id'])
                    ->where(['kartu_process_id' => $kartuProsesId])
                    ->column();
                if (!empty($selectedItems)) {
                    $qStockOptionList->andWhere(['not in', 'id', $selectedItems]);
                }
                break;
        }

        if ($qty !== null && is_numeric($qty) && (float)$qty > 0) {
            $qStockOptionList->andWhere([
                'or',
                ['trn_stock_greige.panjang_m' => (float)$qty],
                ['ilike', new \yii\db\Expression('CAST(trn_stock_greige.panjang_m AS TEXT)'), $qty],
            ]);
        }

        // Filter grade
        switch (strtolower($grade)) {
            case 'a': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_A]); break;
            case 'b': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_B]); break;
            case 'c': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_C]); break;
            case 'd': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_D]); break;
            case 'e': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_E]); break;
            case 'ng': $qStockOptionList->andWhere(['grade' => TrnStockGreige::GRADE_NG]); break;
            default: // tidak filter grade
        }

        $qStockOptionList->limit(20);

        $out = ['results' => []];
        foreach ($qStockOptionList->asArray()->all() as $item) {
            $panjang = Yii::$app->formatter->asDecimal($item['panjang_m']);

            // Build full text
            $text = 'Greige: '.$item['greige']['nama_kain'].
                ' | Grade: '.TrnStockGreige::gradeOptions()[$item['grade']].
                ' | Lapak: '.$item['no_lapak'].
                ' | Panjang: '.$panjang.'M'.
                ' | No Doc.: '.$item['no_document'].
                ' | No. MC.: '.$item['no_set_lusi'].
                ' | Lot Lusi: '.$item['lot_lusi'].
                ' | Lot Pakan: '.$item['lot_pakan'].
                ' | Ket. Weaving: '.TrnStockGreige::tsdOptions()[$item['status_tsd']];

            if ($item['pfp_jenis_gudang'] == TrnStockGreige::PFP_JG_TWO && $item['jenis_printing'] !== null && isset(TrnStockGreige::jenisPrintingOptions()[$item['jenis_printing']])) {
                $text .= ' | Jenis Printing: ' . TrnStockGreige::jenisPrintingOptions()[$item['jenis_printing']];
            }

            // Tambah warna untuk seluruh baris
            switch ($item['status_tsd']) {
                case TrnStockGreige::STATUS_TSD_SM:
                    $text = '<span style="color:red;font-weight:bold;">'.$text.' &#9940;</span>';
                    break;
                case TrnStockGreige::STATUS_TSD_SA:
                    $text = '<span style="color:red;font-weight:bold;">'.$text.' &#9940;</span>';
                    break;
                case TrnStockGreige::STATUS_TSD_ST:
                    $text = '<span style="color:red;font-weight:bold;">'.$text.' &#9940;</span>';
                    break;
                case TrnStockGreige::STATUS_TSD_TSD:
                    $text = '<span style="color:brown;font-weight:bold;">'.$text.' &#9851;</span>';
                    break;
                case TrnStockGreige::STATUS_TSD_LAIN_LAIN:
                    $text = '<span style="color:brown;font-weight:bold;">'.$text.' &#8635;</span>';
                    break;
                case TrnStockGreige::STATUS_TSD_PUTIH:
                    $text = '<span style="color:green;font-weight:bold;">'.$text.' &#9851;</span>';
                    break;
                case TrnStockGreige::STATUS_GETAR_MESIN:
                    $text = '<span style="color:green;font-weight:bold;">'.$text.' &#9851;</span>';
                    break;
                default:
                    $text = '<span style="color:black;">'.$text.' &#9737;</span>';
            }

            $out['results'][] = [
                'id'   => $item['id'],
                'text' => $text,
                'data' => $item,
            ];
        }

        return $out;
    }
    public function actionGetExistingProsesData($nk, $prosesName, $mesinId, $tanggal, $wo_no = null, $tipe = null) {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['found' => false, 'data' => []];

        if (empty($prosesName) || empty($mesinId)) {
            return $out;
        }

        if ($tipe !== 'Percobaan' && empty($nk)) {
            return $out;
        }

        if ($tipe === 'Percobaan') {
            $existing = \common\models\ar\TrnRekapProsesMesinInput::find()
                ->where([
                    'nk_no' => $nk,
                    'nama_proses' => $prosesName,
                    'tanggal' => $tanggal,
                    'mst_mesin_proses_id' => $mesinId,
                ])->one();
            
            if ($existing) {
                $out['found'] = true;
                $out['data'] = [
                    'temp' => $existing->temp,
                    'panjang_jadi' => $existing->panjang_jadi,
                    'panjang_greige' => $existing->panjang_greige,
                    'keterangan' => $existing->keterangan
                ];
                return $out;
            }
        }

        $mesinModel = \common\models\ar\MstMesinProses::findOne($mesinId);
        $namaMesin = $mesinModel ? $mesinModel->nama_mesin : '';

        $queryDyeing = \common\models\ar\TrnKartuProsesDyeing::find()->where(['nomor_kartu' => $nk]);
        if (!empty($wo_no)) {
            $queryDyeing->joinWith('wo', false)->andWhere(['trn_wo.no' => $wo_no]);
        }
        $kpd = $queryDyeing->one();
        if ($kpd) {
            $mstProcess = \common\models\ar\MstProcessDyeing::findOne(['nama_proses' => $prosesName]);
            if ($mstProcess) {
                $kpProcesses = \common\models\ar\KartuProcessDyeingProcess::find()->where(['kartu_process_id' => $kpd->id, 'process_id' => $mstProcess->id])->all();
                foreach ($kpProcesses as $kpProcess) {
                    $vals = \yii\helpers\Json::decode($kpProcess->value);
                    if (true) {
                        $out['found'] = true;
                        $out['data'] = $vals;
                        return $out;
                    }
                }
            }
        }

        $queryPfp = \common\models\ar\TrnKartuProsesPfp::find()->where(['nomor_kartu' => $nk]);
        if (!empty($wo_no)) {
            $queryPfp->joinWith('orderPfp', false)->andWhere(['trn_order_pfp.no' => $wo_no]);
        }
        $kpp = $queryPfp->one();
        if ($kpp) {
            $mstProcess = \common\models\ar\MstProcessPfp::findOne(['nama_proses' => $prosesName]);
            if ($mstProcess) {
                $kpProcesses = \common\models\ar\KartuProcessPfpProcess::find()->where(['kartu_process_id' => $kpp->id, 'process_id' => $mstProcess->id])->all();
                foreach ($kpProcesses as $kpProcess) {
                    $vals = \yii\helpers\Json::decode($kpProcess->value);
                    if (true) {
                        $out['found'] = true;
                        $out['data'] = $vals;
                        return $out;
                    }
                }
            }
        }

        $queryPrinting = \common\models\ar\TrnKartuProsesPrinting::find()->where(['nomor_kartu' => $nk]);
        if (!empty($wo_no)) {
            $queryPrinting->joinWith('wo', false)->andWhere(['trn_wo.no' => $wo_no]);
        }
        $kppr = $queryPrinting->one();
        if ($kppr) {
            $mstProcess = \common\models\ar\MstProcessPrinting::findOne(['nama_proses' => $prosesName]);
            if ($mstProcess) {
                $kpProcesses = \common\models\ar\KartuProcessPrintingProcess::find()->where(['kartu_process_id' => $kppr->id, 'process_id' => $mstProcess->id])->all();
                foreach ($kpProcesses as $kpProcess) {
                    $vals = \yii\helpers\Json::decode($kpProcess->value);
                    if (true) {
                        $out['found'] = true;
                        $out['data'] = $vals;
                        return $out;
                    }
                }
            }
        }

        return $out;
    }

    public function actionLookupExistingNkPrinting($q = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $out = ['results' => []];
        $yearSuffix = '/' . date('y');

        $query = TrnKartuProsesPrinting::find()
            ->select(['id', 'nomor_kartu AS text'])
            ->where(['like', 'nomor_kartu', $yearSuffix]);

        if (!empty($q)) {
            $query->andWhere(['like', 'nomor_kartu', $q]);
        }

        $data = $query->limit(20)->asArray()->all();
        $out['results'] = $data;
        return $out;
    }

    public function actionGetNkDetailsPrinting($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $card = TrnKartuProsesPrinting::findOne($id);
        if ($card) {
            $nextNk = TrnKartuProsesPrinting::getNextNk($card->nomor_kartu);

            $colors = [];
            if ($card->wo) {
                foreach ($card->wo->trnWoColors as $wc) {
                    if ($wc->moColor) {
                        $colors[] = [
                            'id' => $wc->id,
                            'text' => $wc->moColor->color
                        ];
                    }
                }
            }

            return [
                'success' => true,
                'next_nk' => $nextNk,
                'wo_id' => $card->wo_id,
                'wo_no' => $card->wo ? $card->wo->no : '',
                'kartu_proses_id' => $card->kartu_proses_id,
                'kartu_proses_no' => $card->kartuProses ? $card->kartuProses->no : '',
                'wo_color_id' => $card->wo_color_id,
                'colors' => $colors,
                'asal_greige' => $card->asal_greige,
                'dikerjakan_oleh' => $card->dikerjakan_oleh,
                'jenis_printing' => $card->jenis_printing,
            ];
        }
        return ['success' => false];
    }

    public function actionLookupStockMutasi($q = null, $wo_no = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = TrnStockGreige::find()
            ->with('greige')
            ->where(['jenis_gudang' => TrnStockGreige::JG_MUTASI_GD_JADI, 'status' => TrnStockGreige::STATUS_VALID]);
        
        if (!empty($wo_no)) {
            $query->andWhere(['nomor_wo' => $wo_no]);
        }

        if (!empty($q)) {
            $query->andWhere([
                'or',
                ['ilike', 'nomor_wo', $q],
                ['ilike', 'no_document', $q],
                ['ilike', 'color', $q],
                new \yii\db\Expression("panjang_m::text ILIKE :q", [':q' => "%{$q}%"])
            ]);
        }

        $results = [];
        foreach ($query->limit(50)->all() as $item) {
            $results[] = [
                'id' => $item->id,
                'text' => "WO: {$item->nomor_wo} | Motif: {$item->greige->nama_kain} | Warna: {$item->color} | Qty: " . Yii::$app->formatter->asDecimal($item->panjang_m) . " M | Doc: {$item->no_document}",
                'wo' => $item->nomor_wo,
                'motif' => $item->greige->nama_kain,
                'color' => $item->color,
                'qty' => $item->panjang_m
            ];
        }
        return ['results' => $results];
    }

    public function actionLookupNoRefGreigeKeluar($q = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = TrnGreigeKeluar::find()
            ->select(['no_referensi'])
            ->where(['not', ['no_referensi' => null]])
            ->andWhere(['!=', 'no_referensi', ''])
            ->distinct();

        if (!empty($q)) {
            $query->andWhere(['ilike', 'no_referensi', $q]);
        }

        $results = [];
        foreach ($query->orderBy(['no_referensi' => SORT_ASC])->limit(50)->asArray()->all() as $row) {
            $results[] = [
                'id' => $row['no_referensi'],
                'text' => $row['no_referensi'],
            ];
        }

        return ['results' => $results];
    }

    /**
     * Daftar surat jalan (sudah posting) untuk WO, dipakai pada form retur buyer.
     * @param int $wo_id
     * @return array
     */
    public function actionReturKirimBuyerOptions($wo_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $results = [];
        foreach (TrnReturBuyerItem::kirimBuyerOptions($wo_id) as $id => $text) {
            $results[] = ['id' => $id, 'text' => $text];
        }
        return ['results' => $results];
    }

    /**
     * Daftar roll pada satu surat jalan, dipakai pada form retur buyer.
     * @param string|int $kirim_buyer_id
     * @param int|null $retur_id
     * @param int|null $wo_id
     * @return array
     */
    public function actionReturRollList($kirim_buyer_id, $retur_id = null, $wo_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return ['results' => TrnReturBuyerItem::rollList($kirim_buyer_id, $retur_id, $wo_id)];
    }

    /**
     * Cari roll yang sudah dikirim berdasarkan hasil scan QR / ID stock.
     * @param string $code
     * @param int|null $wo_id kosong = cari di semua WO
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionReturScanRoll($code, $wo_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $roll = TrnReturBuyerItem::findSentRoll($wo_id ?: null, $code);
        if ($roll === null) {
            throw new NotFoundHttpException("Roll \"{$code}\" tidak ditemukan pada pengiriman" . ($wo_id ? ' WO ini.' : '.'));
        }
        return $roll;
    }

    /**
     * Mendapatkan data pengiriman terakhir (nama_buyer dan alamat_buyer) berdasarkan customer_id
     * @param int|null $customerId
     * @param int|null $id
     * @param int|null $isExport
     * @return array
     */
    public function actionGetCustomerLastKirim($customerId = null, $id = null, $isExport = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $cid = !empty($customerId) ? $customerId : $id;

        if (empty($cid)) {
            return [
                'success' => false,
                'nama_buyer' => '',
                'alamat_buyer' => '',
            ];
        }

        $lastKirim = null;
        if ($isExport !== null && $isExport !== '') {
            $lastKirim = TrnKirimBuyerHeader::find()
                ->where(['customer_id' => $cid, 'is_export' => (bool)$isExport])
                ->andWhere(['and', ['not', ['nama_buyer' => null]], ['!=', 'nama_buyer', '']])
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
        }

        if ($lastKirim === null) {
            $lastKirim = TrnKirimBuyerHeader::find()
                ->where(['customer_id' => $cid])
                ->andWhere(['and', ['not', ['nama_buyer' => null]], ['!=', 'nama_buyer', '']])
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
        }

        if ($lastKirim === null) {
            $lastKirim = TrnKirimBuyerHeader::find()
                ->where(['customer_id' => $cid])
                ->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
        }

        $namaBuyer = '';
        $alamatBuyer = '';

        if ($lastKirim !== null) {
            $namaBuyer = (string)$lastKirim->nama_buyer;
            $alamatBuyer = (string)$lastKirim->alamat_buyer;
        }

        if (trim($namaBuyer) === '' || trim($alamatBuyer) === '') {
            $customer = MstCustomer::findOne($cid);
            if ($customer !== null) {
                if (trim($namaBuyer) === '') {
                    $namaBuyer = (string)$customer->name;
                }
                if (trim($alamatBuyer) === '') {
                    $alamatBuyer = (string)$customer->address;
                }
            }
        }

        return [
            'success' => true,
            'nama_buyer' => $namaBuyer,
            'alamat_buyer' => $alamatBuyer,
        ];
    }
}
