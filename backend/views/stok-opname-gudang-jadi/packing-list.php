<?php

use common\models\ar\TrnGudangJadiOpnamePcs;
use kartik\widgets\Select2;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $motifOptions array */
/* @var $selectedMotifs array */
/* @var $statusFilter string */
/* @var $locsFilter string */
/* @var $items TrnGudangJadiOpnamePcs[] */
/* @var $totalPcs int */
/* @var $totalQty float */
/* @var $qtyByUnit array */
/* @var $gradeSummary array */

$this->title = 'Packing List Stok Opname';
$this->params['breadcrumbs'][] = ['label' => 'Stok Opname Gudang Jadi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<style>
    @media print {
        .hidden-print, .main-footer, .content-header { display: none !important; }
        .box { border: none !important; box-shadow: none !important; }
    }
    .pl-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .pl-card {
        background: #fff;
        border: 1px solid #e3e8ee;
        border-radius: 6px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    }
    .pl-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .pl-card-label {
        font-size: 13px;
        color: #7f8c8d;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.3px;
    }
    .pl-card-val {
        font-size: 26px;
        font-weight: 700;
        color: #2c3e50;
        line-height: 1.25;
        margin-top: 3px;
    }
    .pl-grade-pill {
        background: #f8f9fa;
        border: 1px solid #d0d7de;
        border-radius: 6px;
        padding: 6px 14px;
        font-size: 17px;
        color: #2c3e50;
    }
    .pl-table-large {
        font-size: 14px;
    }
    .pl-table-large th {
        font-size: 14px;
    }
</style>

<div class="stok-opname-packing-list">
    <div class="panel panel-default hidden-print">
        <div class="panel-heading"><strong><i class="fa fa-filter"></i> Filter Packing List Stok Opname (Pilih Motif)</strong></div>
        <div class="panel-body">
            <?= Html::beginForm(['packing-list'], 'get') ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="control-label">Motif / Kain <span class="text-danger">*</span></label>
                        <?= Select2::widget([
                            'name' => 'motif',
                            'value' => $selectedMotifs,
                            'data' => $motifOptions,
                            'options' => [
                                'placeholder' => 'Pilih satu atau beberapa motif ...',
                                'multiple' => true,
                            ],
                            'pluginOptions' => [
                                'allowClear' => true,
                            ],
                        ]) ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Status Opname</label>
                        <?= Select2::widget([
                            'name' => 'status',
                            'value' => $statusFilter,
                            'data' => TrnGudangJadiOpnamePcs::statusOptions(),
                            'options' => [
                                'placeholder' => 'Semua Status ...',
                            ],
                            'pluginOptions' => [
                                'allowClear' => true,
                            ],
                        ]) ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Kode Lokasi / Rak</label>
                        <?= Html::textInput('locs_code', $locsFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari lokasi / rak ...',
                        ]) ?>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <?= Html::submitButton('<i class="glyphicon glyphicon-search"></i> Search', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset', ['packing-list'], ['class' => 'btn btn-default']) ?>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <?php if (empty($selectedMotifs)): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Silakan pilih <strong>Motif / Kain</strong> terlebih dahulu lalu klik <strong>Search</strong> untuk menampilkan data Packing List (Pcs, Qty, Grading, dan Jumlah Total).
        </div>
    <?php else: ?>
        <!-- Ringkasan Pcs, Qty & Grading -->
        <div class="pl-summary-grid">
            <div class="pl-card" style="border-left: 4px solid #00a65a;">
                <div class="pl-card-icon" style="background: #e6f7ef; color: #00a65a;">
                    <i class="fa fa-cubes"></i>
                </div>
                <div>
                    <div class="pl-card-label">Jumlah Total Pcs</div>
                    <div class="pl-card-val"><?= number_format($totalPcs, 0, ',', '.') ?> <small style="color:#00a65a; font-size:15px;">Pcs</small></div>
                </div>
            </div>

            <div class="pl-card" style="border-left: 4px solid #3c8dbc;">
                <div class="pl-card-icon" style="background: #e8f3fa; color: #3c8dbc;">
                    <i class="fa fa-tachometer"></i>
                </div>
                <div>
                    <div class="pl-card-label">Jumlah Total Qty</div>
                    <div class="pl-card-val">
                        <?php if (!empty($qtyByUnit)): ?>
                            <?php
                            $uParts = [];
                            foreach ($qtyByUnit as $uName => $uVal) {
                                $uParts[] = number_format($uVal, 2, ',', '.') . ' <small style="color:#3c8dbc; font-size:15px;">' . Html::encode($uName) . '</small>';
                            }
                            echo implode(' + ', $uParts);
                            ?>
                        <?php else: ?>
                            0.00
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="pl-card" style="border-left: 4px solid #f39c12; grid-column: span 2;">
                <div class="pl-card-icon" style="background: #fef5e6; color: #f39c12;">
                    <i class="fa fa-tags"></i>
                </div>
                <div style="width: 100%;">
                    <div class="pl-card-label">Rekap Per Grading</div>
                    <div style="display:flex; flex-wrap:wrap; gap:10px; margin-top:6px;">
                        <?php if (!empty($gradeSummary)): ?>
                            <?php foreach ($gradeSummary as $gName => $gInfo): ?>
                                <span class="pl-grade-pill">
                                    <strong><?= Html::encode($gName) ?></strong>:
                                    <?= number_format($gInfo['pcs'], 0, ',', '.') ?> Pcs /
                                    <strong><?= number_format($gInfo['qty'], 2, ',', '.') ?></strong>
                                </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-list-alt"></i> Packing List Stok Opname — Motif:
                    <strong><?= Html::encode(implode(', ', $selectedMotifs)) ?></strong>
                </h3>
                <div class="box-tools pull-right hidden-print">
                    <?php if (!empty($items)): ?>
                        <?= Html::a(
                            '<i class="fa fa-file-excel-o"></i> Export Excel',
                            ['packing-list-export', 'motif' => $selectedMotifs, 'status' => $statusFilter, 'locs_code' => $locsFilter],
                            ['class' => 'btn btn-success btn-sm']
                        ) ?>
                        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                            <i class="fa fa-print"></i> Print Packing List
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover table-condensed pl-table-large">
                    <thead>
                        <tr class="bg-gray">
                            <th class="text-center" style="width: 45px;">#</th>
                            <th class="text-center">Kode Opname</th>
                            <th class="text-center">QR Code</th>
                            <th class="text-center">No. WO</th>
                            <th>Motif / Kain</th>
                            <th>Color</th>
                            <th class="text-center">Lokasi</th>
                            <th class="text-center">Grading</th>
                            <th class="text-center">Pcs</th>
                            <th class="text-right">Qty</th>
                            <th class="text-center">Satuan</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted" style="padding: 20px;">
                                    Tidak ada data stok opname untuk motif yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($items as $item): ?>
                                <?php /* @var $item TrnGudangJadiOpnamePcs */ ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td class="text-center"><?= Html::encode($item->opname_code ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->qr_code ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->woNo ?: '-') ?></td>
                                    <td><?= Html::encode($item->motif ?: '-') ?></td>
                                    <td><?= Html::encode($item->color ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->locs_code ?: '-') ?></td>
                                    <td class="text-center"><span class="label label-info"><?= Html::encode($item->gradeName ?: '-') ?></span></td>
                                    <td class="text-center">1</td>
                                    <td class="text-right"><strong><?= Yii::$app->formatter->asDecimal($item->qty, 2) ?></strong></td>
                                    <td class="text-center"><?= Html::encode($item->unitName ?: ($item->unit ?: '-')) ?></td>
                                    <td class="text-center"><?= Html::encode($item->statusName ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                        <tfoot>
                            <tr class="info" style="font-weight: bold; font-size: 16px;">
                                <td colspan="8" class="text-right">JUMLAH TOTAL:</td>
                                <td class="text-center"><?= number_format($totalPcs, 0, ',', '.') ?> Pcs</td>
                                <td class="text-right"><?= number_format($totalQty, 2, ',', '.') ?></td>
                                <td colspan="2">
                                    <?php
                                    $uStr = [];
                                    foreach ($qtyByUnit as $uName => $uVal) {
                                        $uStr[] = number_format($uVal, 2, ',', '.') . ' ' . $uName;
                                    }
                                    echo Html::encode(implode(' | ', $uStr));
                                    ?>
                                </td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
