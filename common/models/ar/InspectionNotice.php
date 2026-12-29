<?php

namespace common\models\ar;

use Yii;
use yii\db\Query;

class InspectionNotice
{
    const INSPECTED = 'inspected';
    const READY_TO_SHIP = 'ready_to_ship';

    public static function isMarketing($userId)
    {
        return $userId && isset(Yii::$app->authManager->getRolesByUser($userId)['Marketing']);
    }

    /** @param TrnInspecting|InspectingMklBj $document */
    public static function record($document, $stage = self::INSPECTED)
    {
        $recipient = $document->wo->marketing_id ?? null;
        if (!self::isMarketing($recipient)) {
            return;
        }
        $mkl = $document instanceof InspectingMklBj;
        Yii::$app->db->createCommand()->upsert('inspection_notice', [
            'source' => $mkl ? 'MKL' : 'INS',
            'stage' => $stage,
            'inspection_id' => $document->id,
            'wo_id' => $document->wo_id,
            'marketing_id' => $recipient,
            'color' => $mkl ? $document->colorName : $document->kombinasi,
            'lot' => $document->no_lot,
            'created_at' => time(),
        ], false)->execute();
    }

    public static function details($userId, $id)
    {
        $notice = self::unread($userId)->addSelect(['n.inspection_id', 'n.wo_id'])
            ->andWhere(['n.id' => $id])->one();
        if (!$notice) {
            return null;
        }
        $mkl = $notice['source'] === 'MKL';
        $header = $mkl ? InspectingMklBj::class : TrnInspecting::class;
        $items = $mkl ? InspectingMklBjItems::class : InspectingItem::class;
        $document = $header::findOne(['id' => $notice['inspection_id'], 'wo_id' => $notice['wo_id']]);
        if (!$document) {
            return null;
        }
        $notice['unit'] = MstGreigeGroup::unitOptions()[$mkl ? $document->satuan : $document->unit] ?? 'Qty';
        $labels = $items::gradeOptions();
        $grades = [];
        $joined = [];
        $rows = $items::find()->select(['grade', 'grade_up', 'qty', 'join_piece'])
            ->where(['inspecting_id' => $document->id])->andWhere(['>', 'qty', 0])->asArray()->all();
        foreach ($rows as $row) {
            $grade = $row['grade_up'] ?: $row['grade'];
            if (!isset($grades[$grade])) {
                $grades[$grade] = ['label' => $labels[$grade] ?? 'Lainnya', 'pieces' => 0, 'rolls' => 0, 'qty' => 0];
            }
            $grades[$grade]['pieces']++;
            $grades[$grade]['qty'] += (float)$row['qty'];
            $join = $row['join_piece'];
            if (empty($join) || !isset($joined[$grade][$join])) {
                $grades[$grade]['rolls']++;
                $joined[$grade][$join] = true;
            }
        }
        ksort($grades);
        $notice['grades'] = array_values($grades);
        return $notice;
    }

    public static function unread($userId)
    {
        return (new Query())->from(['n' => 'inspection_notice'])
            ->innerJoin(['wo' => 'trn_wo'], 'wo.id = n.wo_id AND wo.marketing_id = n.marketing_id')
            ->leftJoin(['ins' => 'trn_inspecting'], "n.source = 'INS' AND ins.id = n.inspection_id AND ins.wo_id = n.wo_id")
            ->leftJoin(['dye' => 'trn_kartu_proses_dyeing'], 'dye.id = ins.kartu_process_dyeing_id')
            ->leftJoin(['print' => 'trn_kartu_proses_printing'], 'print.id = ins.kartu_process_printing_id')
            ->where(['n.marketing_id' => $userId, 'n.read_at' => null])
            ->select(['n.id', 'wo' => 'wo.no', 'n.color', 'n.lot', 'n.source', 'n.stage', 'n.created_at'])
            ->addSelect(['nk' => new \yii\db\Expression("COALESCE(NULLIF(dye.nomor_kartu, ''), NULLIF(print.nomor_kartu, ''), dye.no, print.no)")])
            ->orderBy(['n.id' => SORT_DESC]);
    }
}
