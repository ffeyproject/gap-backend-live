<?php
use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadiOpnamePcs;
use common\models\ar\TrnScGreige;
use common\models\ar\TrnStockGreige;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $items TrnGudangJadiOpnamePcs[] */
/* @var $selectedMotifs array */
/* @var $artikelFilter string */
/* @var $designFilter string */
/* @var $colorFilter string */
/* @var $buyerFilter string */
/* @var $locsFilter string */

$unitOptions = MstGreigeGroup::unitOptions();
$gradeOptions = TrnStockGreige::gradeOptions();

// Grouping: No. WO -> Color -> Grade -> Pieces
$grouped = [];
foreach ($items as $item) {
    /* @var $item TrnGudangJadiOpnamePcs */
    $woNo = $item->woNo ?: '-';
    $color = $item->color ?: '-';
    $gradeId = (int)$item->grade;
    if ($gradeId === TrnStockGreige::GRADE_A_ASTERISK || $gradeId === TrnStockGreige::GRADE_A_PLUS) {
        $gradeId = TrnStockGreige::GRADE_A;
    }
    $gradeLabel = $gradeOptions[$gradeId] ?? ($item->gradeName ?: '-');

    $unitId = (int)$item->unit;
    $unitName = $item->unitName ?: ($unitOptions[$unitId] ?? 'Yard');

    $wo = $item->getWo();
    $jenisProcess = ($wo && $wo->mo) ? (int)$wo->mo->process : null;
    $artikel = $item->artikel ?: '-';
    $design = $item->design ?: '';

    if (!isset($grouped[$woNo])) {
        $grouped[$woNo] = [
            'artikel' => $artikel,
            'design' => $design,
            'jenis_process' => $jenisProcess,
            'unit_id' => $unitId,
            'unit_name' => $unitName,
            'colors' => [],
        ];
    }

    if (!isset($grouped[$woNo]['colors'][$color])) {
        $grouped[$woNo]['colors'][$color] = [
            'total_pcs' => 0,
            'total_qty' => 0.0,
            'grade_pcs' => [],
            'grade_qty' => [],
            'grades' => [],
        ];
    }

    $grouped[$woNo]['colors'][$color]['total_pcs']++;
    $grouped[$woNo]['colors'][$color]['total_qty'] += (float)$item->qty;
    $grouped[$woNo]['colors'][$color]['grade_pcs'][$gradeLabel] = ($grouped[$woNo]['colors'][$color]['grade_pcs'][$gradeLabel] ?? 0) + 1;
    $grouped[$woNo]['colors'][$color]['grade_qty'][$gradeLabel] = ($grouped[$woNo]['colors'][$color]['grade_qty'][$gradeLabel] ?? 0.0) + (float)$item->qty;
    $grouped[$woNo]['colors'][$color]['grades'][$gradeId]['label'] = $gradeLabel;
    $grouped[$woNo]['colors'][$color]['grades'][$gradeId]['pieces'][] = (float)$item->qty;
}
ksort($grouped);

$filterParts = [];
if (!empty($selectedMotifs)) {
    $filterParts[] = 'Motif: ' . implode(', ', $selectedMotifs);
}
if ($artikelFilter !== '') {
    $filterParts[] = 'Artikel: ' . $artikelFilter;
}
if ($designFilter !== '') {
    $filterParts[] = 'Design: ' . $designFilter;
}
if ($colorFilter !== '') {
    $filterParts[] = 'Warna: ' . $colorFilter;
}
if ($locsFilter !== '') {
    $filterParts[] = 'Lokasi: ' . $locsFilter;
}

$totalSatuan1 = 0;
$totalSatuan2 = [];
?>

<table class="pl-header-table" style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
    <tr>
        <td width="35%" style="text-align: left; font-size: 9px; color: #333; border: none;">
            <?= !empty($filterParts) ? Html::encode(implode(' | ', $filterParts)) : 'STOK OPNAME GUDANG JADI' ?>
        </td>
        <td width="30%" style="text-align: center; font-size: 13px; font-weight: bold; border: none;">PACKING LIST</td>
        <td width="35%" style="text-align: right; font-size: 10px; font-weight: bold; border: none;">GAP-FRM-GDJ-02</td>
    </tr>
</table>

<table class="pl-header-table" style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
    <tr>
        <td width="70%" style="text-align: left; vertical-align: top; font-size: 10px; border: none;">
            <strong>MOTIF / KAIN :</strong> <?= !empty($selectedMotifs) ? Html::encode(implode(', ', $selectedMotifs)) : '-' ?>
        </td>
        <td width="30%" style="text-align: right; vertical-align: top; font-size: 10px; border: none;">
            <strong>TANGGAL CETAK :</strong> <?= date('d M Y') ?>
        </td>
    </tr>
</table>

<table class="pl-table" style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr>
            <th width="10%" rowspan="2">NO WO</th>
            <th width="12%" rowspan="2">DESIGN</th>
            <th colspan="3">JUMLAH</th>
            <th width="49%" rowspan="2" colspan="11">PIECE LENGTH</th>
        </tr>
        <tr>
            <th width="10%">COLOR</th>
            <th width="9%">SATUAN 1</th>
            <th width="10%">SATUAN 2</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($grouped)): ?>
            <tr>
                <td colspan="16" style="text-align: center; padding: 15px;">Tidak ada data stok opname.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($grouped as $woNo => $woData): ?>
                <?php
                $designText = Html::encode($woData['artikel']);
                if (!empty($woData['design']) && $woData['design'] !== '-') {
                    $designText .= '<br>' . Html::encode($woData['design']);
                }
                ?>
                <?php foreach ($woData['colors'] as $color => $colorData): ?>
                    <?php
                    $totalSatuan1 += $colorData['total_pcs'];
                    $uName = $woData['unit_name'];
                    $totalSatuan2[$uName] = ($totalSatuan2[$uName] ?? 0.0) + $colorData['total_qty'];

                    $pcsBreakdown = [];
                    foreach ($colorData['grade_pcs'] as $gLbl => $gCnt) {
                        $pcsBreakdown[] = '- ' . Html::encode($gLbl) . ' = ' . $gCnt . ' PCS';
                    }
                    $qtyBreakdown = [];
                    foreach ($colorData['grade_qty'] as $gLbl => $gSum) {
                        $qtyFmt = (floor($gSum) == $gSum) ? number_format($gSum, 0, '.', ',') : number_format($gSum, 2, '.', ',');
                        $qtyBreakdown[] = '- ' . Html::encode($gLbl) . ' = ' . $qtyFmt . ' ' . Html::encode($uName);
                    }
                    $totalColorQtyFmt = (floor($colorData['total_qty']) == $colorData['total_qty'])
                        ? number_format($colorData['total_qty'], 0, '.', ',')
                        : number_format($colorData['total_qty'], 2, '.', ',');
                    ?>
                    <?php $showSummary = true; ?>
                    <?php foreach ($colorData['grades'] as $gradeInfo): ?>
                        <?php foreach (array_chunk($gradeInfo['pieces'], 10) as $pieces): ?>
                            <tr>
                                <td class="pl-identity"><?= Html::encode($woNo) ?></td>
                                <td class="pl-identity"><?= $designText ?></td>
                                <td class="pl-identity"><?= Html::encode($color) ?></td>
                                <td class="pl-summary-col">
                                    <?php if ($showSummary): ?>
                                        <strong><?= $colorData['total_pcs'] ?> PCS</strong><br>
                                        <?= implode('<br>', $pcsBreakdown) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="pl-summary-col">
                                    <?php if ($showSummary): ?>
                                        <strong><?= $totalColorQtyFmt ?> <?= Html::encode($uName) ?></strong><br>
                                        <?= implode('<br>', $qtyBreakdown) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="pl-grade"><?= Html::encode($gradeInfo['label']) ?></td>
                                <?php foreach (array_pad($pieces, 10, null) as $piece): ?>
                                    <td class="pl-piece"><?= $piece ?? '&nbsp;' ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php $showSummary = false; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <tr>
                <td><strong>TOTAL</strong></td>
                <td></td>
                <td></td>
                <td class="pl-summary-col"><strong><?= number_format($totalSatuan1, 0, '.', ',') ?> PCS</strong></td>
                <td class="pl-summary-col">
                    <strong>
                        <?php
                        $tParts = [];
                        foreach ($totalSatuan2 as $uName => $uVal) {
                            $uFmt = (floor($uVal) == $uVal) ? number_format($uVal, 0, '.', ',') : number_format($uVal, 2, '.', ',');
                            $tParts[] = $uFmt . ' ' . Html::encode($uName);
                        }
                        echo implode('<br>', $tParts);
                        ?>
                    </strong>
                </td>
                <td colspan="11"></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<div style="text-align: right; margin-right: 80px; margin-top: 12px; font-weight: bold; font-size: 10px;">Admin : </div>
