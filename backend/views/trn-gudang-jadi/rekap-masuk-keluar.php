<?php

use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadi;
use kartik\daterange\DateRangePicker;
use yii\data\ArrayDataProvider;
use kartik\grid\GridView;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $dateRange string */
/* @var $fromDate string */
/* @var $toDate string */
/* @var $woFilter string */
/* @var $motifFilter string */
/* @var $buyerFilter string */
/* @var $summaryMasuk array */
/* @var $summaryKeluar array */
/* @var $masukSourceRows array */
/* @var $masukDetails array */
/* @var $keluarDetails array */

$this->title = 'Rekap Penerimaan (Masuk) & Pengeluaran (Kirim) Gudang Jadi';
$this->params['breadcrumbs'][] = ['label' => 'Gudang Jadi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$unitOptions = MstGreigeGroup::unitOptions();
$sourceOptions = TrnGudangJadi::sourceOptions();

$diffRoll = $summaryMasuk['total_roll'] - $summaryKeluar['total_roll'];
$diffYard = $summaryMasuk['qty_yard'] - $summaryKeluar['qty_yard'];
$diffMeter = $summaryMasuk['qty_meter'] - $summaryKeluar['qty_meter'];
$diffPcs = $summaryMasuk['qty_pcs'] - $summaryKeluar['qty_pcs'];
$diffKg = $summaryMasuk['qty_kg'] - $summaryKeluar['qty_kg'];

$masukEqYard = $summaryMasuk['qty_yard'] + \backend\components\Converter::meterToYard($summaryMasuk['qty_meter']);
$keluarEqYard = $summaryKeluar['qty_yard'] + \backend\components\Converter::meterToYard($summaryKeluar['qty_meter']);
$diffEqYard = $masukEqYard - $keluarEqYard;

$masukProvider = new ArrayDataProvider([
    'allModels' => $masukDetails,
    'pagination' => ['pageSize' => 20, 'pageParam' => 'page-masuk'],
]);

$keluarProvider = new ArrayDataProvider([
    'allModels' => $keluarDetails,
    'pagination' => ['pageSize' => 20, 'pageParam' => 'page-keluar'],
]);
?>
<div class="trn-gudang-jadi-rekap-masuk-keluar">

    <div class="panel panel-default">
        <div class="panel-heading"><strong><i class="fa fa-filter"></i> Filter Rekap Masuk & Keluar Gudang Jadi</strong></div>
        <div class="panel-body">
            <?= Html::beginForm(['rekap-masuk-keluar'], 'get') ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="control-label">Rentang Tanggal (Maks. 1 Bulan)</label>
                        <?= DateRangePicker::widget([
                            'name' => 'dateRange',
                            'value' => $dateRange,
                            'convertFormat' => true,
                            'pluginOptions' => [
                                'maxSpan' => ['days' => 31],
                                'locale' => [
                                    'format' => 'Y-m-d',
                                    'separator' => ' to ',
                                ],
                            ],
                        ]) ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">No. WO</label>
                        <?= Html::textInput('wo_no', $woFilter, ['class' => 'form-control', 'placeholder' => 'Cari No. WO...']) ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Motif / Kain</label>
                        <?= Html::textInput('motif', $motifFilter, ['class' => 'form-control', 'placeholder' => 'Cari motif / kain...']) ?>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label class="control-label">Buyer</label>
                        <?= Html::textInput('buyer', $buyerFilter, ['class' => 'form-control', 'placeholder' => 'Cari buyer...']) ?>
                    </div>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <?= Html::submitButton('<i class="glyphicon glyphicon-search"></i> Search', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset', ['rekap-masuk-keluar'], ['class' => 'btn btn-default']) ?>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- Ringkasan Total Masuk, Keluar & Selisih -->
    <div class="row">
        <div class="col-md-4">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-arrow-circle-down text-green"></i> Total Penerimaan (Masuk)</h3>
                </div>
                <div class="box-body">
                    <div style="font-size: 24px; font-weight: 700; color: #00a65a;">
                        <?= number_format($summaryMasuk['total_roll'], 0, ',', '.') ?> <small>Roll / Pcs</small>
                    </div>
                    <hr style="margin: 10px 0;">
                    <div style="font-size: 14px; line-height: 1.8;">
                        <div>Yard: <strong><?= number_format($summaryMasuk['qty_yard'], 2, ',', '.') ?></strong></div>
                        <div>Meter: <strong><?= number_format($summaryMasuk['qty_meter'], 2, ',', '.') ?></strong></div>
                        <div style="margin-top: 4px; padding: 4px 8px; background: #e8f5e9; border-radius: 4px; color: #1b5e20;">
                            Total (Semua ke Yard): <strong><?= number_format($masukEqYard, 2, ',', '.') ?> Yard</strong>
                        </div>
                        <?php if ($summaryMasuk['qty_pcs'] > 0): ?>
                            <div>Pcs: <strong><?= number_format($summaryMasuk['qty_pcs'], 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                        <?php if ($summaryMasuk['qty_kg'] > 0): ?>
                            <div>Kg: <strong><?= number_format($summaryMasuk['qty_kg'], 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($masukSourceRows)): ?>
                        <hr style="margin: 10px 0;">
                        <div style="font-size: 12px; color: #555;">
                            <strong>Rincian Sumber Masuk:</strong><br>
                            <?php foreach ($masukSourceRows as $sr): ?>
                                <?php
                                $sName = $sourceOptions[$sr['source']] ?? 'Lainnya';
                                $tf = strtoupper(trim((string)($sr['trans_from'] ?? '')));
                                $tfLabel = $tf === 'INS' ? 'Inspecting Data' : ($tf === 'MKL' ? 'Inspecting MKLBJ' : ($tf !== '' ? $tf : ''));
                                $badgeTitle = $tfLabel !== '' ? ($sName . ' [' . $tfLabel . ']') : $sName;
                                ?>
                                <span class="label label-default" style="display:inline-block; margin: 2px 3px 2px 0;">
                                    <?= Html::encode($badgeTitle) ?>: <?= number_format((int)$sr['total_roll'], 0, ',', '.') ?> Roll (<?= number_format((float)$sr['total_qty'], 2, ',', '.') ?>)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="box box-danger">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-arrow-circle-up text-red"></i> Total Pengeluaran (Kirim)</h3>
                    <div class="box-tools pull-right">
                        <span class="label label-danger"><?= number_format($summaryKeluar['total_sj'], 0, ',', '.') ?> SJ / Dok</span>
                    </div>
                </div>
                <div class="box-body">
                    <div style="font-size: 24px; font-weight: 700; color: #dd4b39;">
                        <?= number_format($summaryKeluar['total_roll'], 0, ',', '.') ?> <small>Roll / Pcs</small>
                    </div>
                    <hr style="margin: 10px 0;">
                    <div style="font-size: 14px; line-height: 1.8;">
                        <div>Yard: <strong><?= number_format($summaryKeluar['qty_yard'], 2, ',', '.') ?></strong></div>
                        <div>Meter: <strong><?= number_format($summaryKeluar['qty_meter'], 2, ',', '.') ?></strong></div>
                        <div style="margin-top: 4px; padding: 4px 8px; background: #ffebee; border-radius: 4px; color: #b71c1c;">
                            Total (Semua ke Yard): <strong><?= number_format($keluarEqYard, 2, ',', '.') ?> Yard</strong>
                        </div>
                        <?php if ($summaryKeluar['qty_pcs'] > 0): ?>
                            <div>Pcs: <strong><?= number_format($summaryKeluar['qty_pcs'], 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                        <?php if ($summaryKeluar['qty_kg'] > 0): ?>
                            <div>Kg: <strong><?= number_format($summaryKeluar['qty_kg'], 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-balance-scale text-aqua"></i> Selisih (Masuk - Keluar)</h3>
                </div>
                <div class="box-body">
                    <div style="font-size: 24px; font-weight: 700; color: <?= $diffRoll >= 0 ? '#3c8dbc' : '#dd4b39' ?>;">
                        <?= ($diffRoll > 0 ? '+' : '') . number_format($diffRoll, 0, ',', '.') ?> <small>Roll / Pcs</small>
                    </div>
                    <hr style="margin: 10px 0;">
                    <div style="font-size: 14px; line-height: 1.8;">
                        <div>Yard: <strong><?= ($diffYard > 0 ? '+' : '') . number_format($diffYard, 2, ',', '.') ?></strong></div>
                        <div>Meter: <strong><?= ($diffMeter > 0 ? '+' : '') . number_format($diffMeter, 2, ',', '.') ?></strong></div>
                        <div style="margin-top: 4px; padding: 4px 8px; background: #e3f2fd; border-radius: 4px; color: #0d47a1;">
                            Total (Semua ke Yard): <strong><?= ($diffEqYard > 0 ? '+' : '') . number_format($diffEqYard, 2, ',', '.') ?> Yard</strong>
                        </div>
                        <?php if ($diffPcs != 0): ?>
                            <div>Pcs: <strong><?= ($diffPcs > 0 ? '+' : '') . number_format($diffPcs, 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                        <?php if ($diffKg != 0): ?>
                            <div>Kg: <strong><?= ($diffKg > 0 ? '+' : '') . number_format($diffKg, 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Penerimaan & Pengeluaran -->
    <div class="row">
        <div class="col-md-6">
            <?= GridView::widget([
                'dataProvider' => $masukProvider,
                'responsiveWrap' => false,
                'resizableColumns' => false,
                'pjax' => true,
                'toolbar' => ['{export}'],
                'panel' => [
                    'type' => GridView::TYPE_SUCCESS,
                    'heading' => '<i class="fa fa-arrow-down"></i> Rincian Penerimaan (Masuk) — ' . Html::encode($fromDate) . ' s/d ' . Html::encode($toDate),
                    'after' => false,
                ],
                'columns' => [
                    ['class' => 'kartik\grid\SerialColumn'],
                    'date:date',
                    [
                        'attribute' => 'source',
                        'label' => 'Sumber',
                        'value' => function ($row) use ($sourceOptions) {
                            $sName = $sourceOptions[$row['source']] ?? '-';
                            $tf = strtoupper(trim((string)($row['trans_from'] ?? '')));
                            if ($tf === 'INS') {
                                return $sName . ' (Inspecting Data)';
                            }
                            if ($tf === 'MKL') {
                                return $sName . ' (Inspecting MKLBJ)';
                            }
                            return $sName;
                        },
                    ],
                    [
                        'attribute' => 'wo_no',
                        'label' => 'No. WO',
                        'value' => function ($row) {
                            return $row['wo_no'] ?: '-';
                        },
                    ],
                    [
                        'attribute' => 'motif',
                        'label' => 'Motif / Kain',
                        'value' => function ($row) {
                            return $row['motif'] ?: '-';
                        },
                    ],
                    [
                        'attribute' => 'color',
                        'label' => 'Color',
                        'value' => function ($row) {
                            return $row['color'] ?: '-';
                        },
                    ],
                    [
                        'attribute' => 'total_roll',
                        'label' => 'Roll',
                        'hAlign' => 'center',
                        'format' => 'integer',
                    ],
                    [
                        'attribute' => 'total_qty',
                        'label' => 'Qty',
                        'hAlign' => 'right',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'attribute' => 'unit',
                        'label' => 'Satuan',
                        'value' => function ($row) use ($unitOptions) {
                            return $unitOptions[$row['unit']] ?? '-';
                        },
                    ],
                ],
            ]) ?>
        </div>

        <div class="col-md-6">
            <?= GridView::widget([
                'dataProvider' => $keluarProvider,
                'responsiveWrap' => false,
                'resizableColumns' => false,
                'pjax' => true,
                'toolbar' => ['{export}'],
                'panel' => [
                    'type' => GridView::TYPE_DANGER,
                    'heading' => '<i class="fa fa-arrow-up"></i> Rincian Pengeluaran (Kirim) — ' . Html::encode($fromDate) . ' s/d ' . Html::encode($toDate),
                    'after' => false,
                ],
                'columns' => [
                    ['class' => 'kartik\grid\SerialColumn'],
                    'date:date',
                    [
                        'attribute' => 'no_sj',
                        'label' => 'No. SJ / Dok',
                        'format' => 'raw',
                        'value' => function ($row) {
                            return Html::a(Html::encode($row['no_sj'] ?: '-'), $row['url'], ['target' => '_blank', 'data-pjax' => '0']);
                        },
                    ],
                    [
                        'attribute' => 'sumber',
                        'label' => 'Jenis',
                    ],
                    [
                        'attribute' => 'buyer',
                        'label' => 'Buyer',
                    ],
                    [
                        'attribute' => 'wo_nos',
                        'label' => 'No. WO',
                        'value' => function ($row) {
                            return $row['wo_nos'] ?: '-';
                        },
                    ],
                    [
                        'attribute' => 'total_roll',
                        'label' => 'Roll',
                        'hAlign' => 'center',
                        'format' => 'integer',
                    ],
                    [
                        'attribute' => 'total_qty',
                        'label' => 'Qty',
                        'hAlign' => 'right',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'attribute' => 'unit',
                        'label' => 'Satuan',
                        'value' => function ($row) use ($unitOptions) {
                            return $unitOptions[$row['unit']] ?? '-';
                        },
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>
