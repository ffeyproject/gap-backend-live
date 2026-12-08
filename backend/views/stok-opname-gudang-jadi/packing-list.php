<?php

use common\models\ar\TrnGudangJadiOpnamePcs;
use common\models\ar\TrnScGreige;
use kartik\widgets\Select2;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $motifOptions array */
/* @var $selectedMotifs array */
/* @var $statusFilter string */
/* @var $locsFilter string */
/* @var $jenisProsesFilter string */
/* @var $artikelFilter string */
/* @var $designFilter string */
/* @var $colorFilter string */
/* @var $buyerFilter string */
/* @var $isSearched bool */
/* @var $items TrnGudangJadiOpnamePcs[] */
/* @var $defectMap array */
/* @var $usedDefects array */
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
        <div class="panel-heading"><strong><i class="fa fa-filter"></i> Filter Packing List Stok Opname</strong></div>
        <div class="panel-body">
            <?= Html::beginForm(['packing-list'], 'get') ?>
            <?= Html::hiddenInput('search', '1') ?>
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        <label class="control-label">Motif / Kain</label>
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

                <div class="col-md-2">
                    <div class="form-group">
                        <label class="control-label">Jenis Proses</label>
                        <?= Select2::widget([
                            'name' => 'jenis_proses',
                            'value' => $jenisProsesFilter,
                            'data' => [
                                TrnScGreige::PROCESS_DYEING => 'Dyeing',
                                TrnScGreige::PROCESS_PRINTING => 'Printing',
                            ],
                            'options' => [
                                'placeholder' => 'Semua Proses ...',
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

                <div class="col-md-2">
                    <div class="form-group">
                        <label class="control-label">Kode Lokasi / Rak</label>
                        <?= Html::textInput('locs_code', $locsFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari lokasi / rak ...',
                        ]) ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Nama Artikel</label>
                        <?= Html::textInput('artikel', $artikelFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari nama artikel ...',
                        ]) ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Kode Design</label>
                        <?= Html::textInput('design', $designFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari kode design ...',
                        ]) ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Warna</label>
                        <?= Html::textInput('color', $colorFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari warna (boleh kosong) ...',
                        ]) ?>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="control-label">Nama Buyer</label>
                        <?= Html::textInput('buyer', $buyerFilter, [
                            'class' => 'form-control',
                            'placeholder' => 'Cari nama buyer (boleh kosong) ...',
                        ]) ?>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <?= Html::submitButton('<i class="glyphicon glyphicon-search"></i> Search', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset', ['packing-list'], ['class' => 'btn btn-default']) ?>
                <button type="button" class="btn btn-info pull-right" data-toggle="modal" data-target="#modalMasterDefect">
                    <i class="fa fa-info-circle"></i> Info Master Defect (<?= count($usedDefects) ?>)
                </button>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <?php if (!$isSearched): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Silakan isi filter pencarian (<strong>Motif / Kain</strong>, <strong>Nama Artikel</strong>, <strong>Kode Design</strong>, <strong>Warna</strong>, atau <strong>Nama Buyer</strong> — boleh dikosongkan sebagian) lalu klik <strong>Search</strong> untuk menampilkan data Packing List.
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
                    <i class="fa fa-list-alt"></i> Packing List Stok Opname
                    <?php
                    $titleParts = [];
                    if (!empty($selectedMotifs)) {
                        $titleParts[] = 'Motif: ' . implode(', ', $selectedMotifs);
                    }
                    if ($artikelFilter !== '') {
                        $titleParts[] = 'Artikel: ' . $artikelFilter;
                    }
                    if ($designFilter !== '') {
                        $titleParts[] = 'Design: ' . $designFilter;
                    }
                    if ($colorFilter !== '') {
                        $titleParts[] = 'Warna: ' . $colorFilter;
                    }
                    if ($buyerFilter !== '') {
                        $titleParts[] = 'Buyer: ' . $buyerFilter;
                    }
                    if (!empty($titleParts)) {
                        echo ' — <strong>' . Html::encode(implode(' | ', $titleParts)) . '</strong>';
                    }
                    ?>
                </h3>
                <div class="box-tools pull-right hidden-print">
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalMasterDefect">
                        <i class="fa fa-info-circle"></i> Info Master Defect (<?= count($usedDefects) ?>)
                    </button>
                    <?php if (!empty($items)): ?>
                        <?= Html::a(
                            '<i class="fa fa-file-excel-o"></i> Export Excel',
                            [
                                'packing-list-export',
                                'search' => 1,
                                'motif' => $selectedMotifs,
                                'artikel' => $artikelFilter,
                                'design' => $designFilter,
                                'color' => $colorFilter,
                                'buyer' => $buyerFilter,
                                'jenis_proses' => $jenisProsesFilter,
                                'status' => $statusFilter,
                                'locs_code' => $locsFilter,
                            ],
                            ['class' => 'btn btn-success btn-sm']
                        ) ?>
                        <button type="button" id="btn-print-packing-list-pdf" class="btn btn-primary btn-sm">
                            <i class="fa fa-print"></i> Print Packing List
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($items)): ?>
                <?= Html::beginForm([
                    'packing-list-pdf',
                    'search' => 1,
                    'motif' => $selectedMotifs,
                    'artikel' => $artikelFilter,
                    'design' => $designFilter,
                    'color' => $colorFilter,
                    'buyer' => $buyerFilter,
                    'jenis_proses' => $jenisProsesFilter,
                    'status' => $statusFilter,
                    'locs_code' => $locsFilter,
                ], 'post', ['id' => 'pl-pdf-print-form', 'target' => '_blank', 'style' => 'margin:0;padding:0;height:0;overflow:hidden;']) ?>
                    <input type="hidden" name="ids" id="pl-pdf-ids" value="">
                <?= Html::endForm() ?>
            <?php endif; ?>
            <div class="box-body table-responsive">
                <?php if (!empty($items)): ?>
                    <div class="row hidden-print" style="margin-bottom: 10px;">
                        <div class="col-md-5 col-sm-7">
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                <input type="text" id="pl-global-search" class="form-control" placeholder="Cari cepat di semua kolom tabel...">
                                <span class="input-group-btn">
                                    <button type="button" id="pl-reset-table-filter" class="btn btn-default" title="Reset pencarian tabel">
                                        <i class="fa fa-times"></i> Reset
                                    </button>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-7 col-sm-5 text-right" style="padding-top: 7px;">
                            <span id="pl-filter-count" class="text-muted" style="font-size: 14px; font-weight: 600;">
                                Menampilkan <?= count($items) ?> dari <?= count($items) ?> data
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                <table id="pl-packing-list-table" class="table table-bordered table-striped table-hover table-condensed pl-table-large">
                    <thead>
                        <tr class="bg-gray">
                            <th class="text-center" style="width: 45px;">#</th>
                            <th class="text-center">Kode Opname</th>
                            <th class="text-center">QR Code</th>
                            <th class="text-center">No. WO</th>
                            <th class="text-center">Code Customer</th>
                            <th>Nama Buyer</th>
                            <th>Motif / Kain</th>
                            <th>Artikel</th>
                            <th>Kode Design</th>
                            <th>Color</th>
                            <th class="text-center">Lokasi</th>
                            <th class="text-center">Grading</th>
                            <th class="text-center">Kode Defect</th>
                            <th class="text-center">Pcs</th>
                            <th class="text-right">Qty</th>
                            <th class="text-center">Satuan</th>
                            <th class="text-center">Status</th>
                        </tr>
                        <?php if (!empty($items)): ?>
                            <tr class="hidden-print" style="background: #f9fafc;">
                                <th></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="1" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="2" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="3" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="4" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="5" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="6" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="7" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="8" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="9" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="10" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="11" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="12" placeholder="Cari..."></th>
                                <th></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="14" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="15" placeholder="Cari..."></th>
                                <th><input type="text" class="form-control input-sm pl-col-filter" data-col="16" placeholder="Cari..."></th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="17" class="text-center text-muted" style="padding: 20px;">
                                    Tidak ada data stok opname untuk filter yang dipilih.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($items as $item): ?>
                                <?php /* @var $item TrnGudangJadiOpnamePcs */ ?>
                                <?php $unitLabel = $item->unitName ?: ($item->unit ?: '-'); ?>
                                <?php $defectInfo = $defectMap[$item->id] ?? null; ?>
                                <tr class="pl-data-row" data-id="<?= (int)$item->id ?>" data-matched="1" data-qty="<?= (float)$item->qty ?>" data-unit="<?= Html::encode($unitLabel) ?>">
                                    <td class="text-center pl-row-no"><?= $no++ ?></td>
                                    <td class="text-center"><?= Html::encode($item->opname_code ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->qr_code ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->woNo ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->customerCode ?: '-') ?></td>
                                    <td><?= Html::encode($item->customerName ?: '-') ?></td>
                                    <td><?= Html::encode($item->motif ?: '-') ?></td>
                                    <td><?= Html::encode($item->artikel ?: '-') ?></td>
                                    <td><?= Html::encode($item->design ?: '-') ?></td>
                                    <td><?= Html::encode($item->color ?: '-') ?></td>
                                    <td class="text-center"><?= Html::encode($item->locs_code ?: '-') ?></td>
                                    <td class="text-center"><span class="label label-info"><?= Html::encode($item->gradeName ?: '-') ?></span></td>
                                    <td class="text-center" title="<?= $defectInfo ? Html::encode($defectInfo['title']) : '' ?>">
                                        <?php if ($defectInfo): ?>
                                            <span class="label label-warning" style="font-size: 12px;"><?= Html::encode($defectInfo['codes']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">1</td>
                                    <td class="text-right"><strong><?= Yii::$app->formatter->asDecimal($item->qty, 2) ?></strong></td>
                                    <td class="text-center"><?= Html::encode($unitLabel) ?></td>
                                    <td class="text-center"><?= Html::encode($item->statusName ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="pl-no-match-row" style="display: none;">
                                <td colspan="17" class="text-center text-muted" style="padding: 20px;">
                                    Tidak ada data yang cocok dengan pencarian.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                        <tfoot>
                            <tr class="info" style="font-weight: bold; font-size: 16px;">
                                <td colspan="13" class="text-right">JUMLAH TOTAL:</td>
                                <td class="text-center" id="pl-total-pcs"><?= number_format($totalPcs, 0, ',', '.') ?> Pcs</td>
                                <td class="text-right" id="pl-total-qty"><?= number_format($totalQty, 2, ',', '.') ?></td>
                                <td colspan="2" id="pl-total-units">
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

<!-- Modal Info Master Kode Defect -->
<div class="modal fade hidden-print" id="modalMasterDefect" tabindex="-1" role="dialog" aria-labelledby="modalMasterDefectLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: #f4f8fa; border-bottom: 1px solid #e2e8f0;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalMasterDefectLabel">
                    <i class="fa fa-info-circle text-info"></i> Info Master Kode Defect (Hasil Pencarian)
                    <span class="badge bg-aqua" style="margin-left: 6px;"><?= count($usedDefects) ?></span>
                </h4>
            </div>
            <div class="modal-body">
                <div class="form-group" style="margin-bottom: 10px;">
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" id="pl-defect-modal-search" class="form-control" placeholder="Cari kode defect, nama defect, atau asal...">
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 420px; overflow-y: auto; border: 1px solid #e2e8f0;">
                    <table id="pl-defect-modal-table" class="table table-bordered table-striped table-condensed" style="margin-bottom: 0; font-size: 13px;">
                        <thead style="position: sticky; top: 0; background: #f9fafc; z-index: 1;">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th class="text-center" style="width: 110px;">Kode</th>
                                <th>Nama Defect</th>
                                <th class="text-center" style="width: 110px;">Asal</th>
                                <th class="text-center" style="width: 110px;">Jumlah Pcs</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$isSearched): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted" style="padding: 18px;">
                                        Silakan lakukan pencarian terlebih dahulu untuk melihat daftar kode defect yang muncul.
                                    </td>
                                </tr>
                            <?php elseif (empty($usedDefects)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted" style="padding: 18px;">
                                        Tidak ada kode defect pada data hasil pencarian ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $dNo = 1; foreach ($usedDefects as $def): ?>
                                    <tr class="pl-defect-row">
                                        <td class="text-center"><?= $dNo++ ?></td>
                                        <td class="text-center"><span class="label label-warning" style="font-size: 12px;"><?= Html::encode($def['kode']) ?></span></td>
                                        <td><?= Html::encode($def['nama_defect'] ?: '-') ?></td>
                                        <td class="text-center"><?= Html::encode($def['asal_defect'] ?: '-') ?></td>
                                        <td class="text-center"><strong><?= number_format($def['pcs_count'], 0, ',', '.') ?></strong> Pcs</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
$defectModalJs = <<<'JS'
$(document).on('input', '#pl-defect-modal-search', function() {
    var term = ($(this).val() || '').toLowerCase().trim();
    $('#pl-defect-modal-table tbody tr.pl-defect-row').each(function() {
        var text = $(this).text().toLowerCase();
        $(this).toggle(term === '' || text.indexOf(term) !== -1);
    });
});
$('#modalMasterDefect').on('shown.bs.modal', function() {
    $('#pl-defect-modal-search').trigger('focus');
});
JS;
$this->registerJs($defectModalJs);
?>

<?php if (!empty($items)): ?>
<?php
$js = <<<'JS'
(function() {
    var $table = $('#pl-packing-list-table');
    if (!$table.length) return;

    var $rows = $table.find('tbody tr.pl-data-row');
    var totalRows = $rows.length;

    function formatIdNumber(num, decimals) {
        var fixed = Number(num || 0).toFixed(decimals);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return decimals > 0 ? parts.join(',') : parts[0];
    }

    function applyTableFilter() {
        var globalTerm = ($('#pl-global-search').val() || '').toLowerCase().trim();
        var colFilters = {};
        $('.pl-col-filter').each(function() {
            var val = ($(this).val() || '').toLowerCase().trim();
            if (val !== '') {
                colFilters[$(this).data('col')] = val;
            }
        });

        var visibleCount = 0;
        var sumQty = 0;
        var unitTotals = {};

        $rows.each(function() {
            var $tr = $(this);
            var $cells = $tr.children('td');
            var match = true;

            if (globalTerm !== '') {
                var rowText = $tr.text().toLowerCase();
                if (rowText.indexOf(globalTerm) === -1) {
                    match = false;
                }
            }

            if (match) {
                for (var colIdx in colFilters) {
                    if (!Object.prototype.hasOwnProperty.call(colFilters, colIdx)) continue;
                    var cellText = ($cells.eq(colIdx).text() || '').toLowerCase();
                    if (cellText.indexOf(colFilters[colIdx]) === -1) {
                        match = false;
                        break;
                    }
                }
            }

            if (match) {
                visibleCount++;
                $tr.attr('data-matched', '1').show();
                $tr.find('.pl-row-no').text(visibleCount);
                var qty = parseFloat($tr.data('qty')) || 0;
                var unit = String($tr.data('unit') || '-');
                sumQty += qty;
                unitTotals[unit] = (unitTotals[unit] || 0) + qty;
            } else {
                $tr.attr('data-matched', '0').hide();
            }
        });

        $('#pl-no-match-row').toggle(visibleCount === 0);
        $('#pl-filter-count').text('Menampilkan ' + formatIdNumber(visibleCount, 0) + ' dari ' + formatIdNumber(totalRows, 0) + ' data');
        $('#pl-total-pcs').text(formatIdNumber(visibleCount, 0) + ' Pcs');
        $('#pl-total-qty').text(formatIdNumber(sumQty, 2));

        var unitParts = [];
        for (var u in unitTotals) {
            if (Object.prototype.hasOwnProperty.call(unitTotals, u)) {
                unitParts.push(formatIdNumber(unitTotals[u], 2) + ' ' + u);
            }
        }
        $('#pl-total-units').text(unitParts.join(' | '));
    }

    $('#pl-global-search, .pl-col-filter').on('input change', applyTableFilter);
    $('#pl-reset-table-filter').on('click', function() {
        $('#pl-global-search').val('');
        $('.pl-col-filter').val('');
        applyTableFilter();
    });

    $('#btn-print-packing-list-pdf').on('click', function() {
        var ids = [];
        $table.find('tbody tr.pl-data-row').each(function() {
            var $tr = $(this);
            if ($tr.attr('data-matched') === '1' && $tr.css('display') !== 'none') {
                var id = $tr.attr('data-id');
                if (id) {
                    ids.push(id);
                }
            }
        });
        if (!ids.length) {
            alert('Tidak ada data pada tabel untuk dicetak.');
            return;
        }
        $('#pl-pdf-ids').val(ids.join(','));
        var formEl = document.getElementById('pl-pdf-print-form');
        if (formEl) {
            formEl.submit();
        }
    });
})();
JS;
$this->registerJs($js);
?>
<?php endif; ?>
