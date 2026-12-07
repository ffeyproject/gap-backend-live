<?php

use common\models\ar\TrnScGreige;
use common\models\ar\TrnWo;
use common\models\rekap\RekapWoLabelSearch;
use kartik\daterange\DateRangePicker;
use kartik\grid\GridView;
use kartik\widgets\ActiveForm;
use kartik\widgets\Select2;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel RekapWoLabelSearch */
/* @var $dataProviderWithNpwp yii\data\ActiveDataProvider */
/* @var $dataProviderWithoutNpwp yii\data\ActiveDataProvider */

$this->title = 'Rekap Label Working Order';
$this->params['breadcrumbs'][] = ['label' => 'Working Order', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$hasSearched = !empty($searchModel->month) || !empty($searchModel->dateRange);
$canExportWithNpwp = $hasSearched && $dataProviderWithNpwp->getTotalCount() > 0;
$canExportWithoutNpwp = $hasSearched && $dataProviderWithoutNpwp->getTotalCount() > 0;

$columns = [
    [
        'class' => 'kartik\grid\SerialColumn',
        'hAlign' => 'center',
        'vAlign' => 'middle',
    ],
    [
        'label' => 'Tanggal WO',
        'attribute' => 'wo_date',
        'format' => 'date',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; white-space: nowrap;'],
    ],
    [
        'label' => 'No. WO',
        'attribute' => 'wo_no',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@"; white-space: nowrap;'],
    ],
    [
        'label' => 'Registrasi K3L',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@"; white-space: nowrap;'],
        'value' => function ($data) {
            return !empty($data['k3l_code']) ? $data['k3l_code'] : '-';
        },
    ],
    [
        'label' => 'Artikel / Design',
        'hAlign' => 'left',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: left; mso-number-format:"\@";'],
        'value' => function ($data) {
            if ((int)$data['mo_process'] === TrnScGreige::PROCESS_DYEING) {
                return !empty($data['article']) ? $data['article'] : '-';
            }
            $sep = (!empty($data['article']) && !empty($data['design'])) ? '/' : '';
            $val = trim(($data['article'] ?? '') . $sep . ($data['design'] ?? ''));
            return $val !== '' ? $val : '-';
        },
    ],
    [
        'label' => 'Greige',
        'hAlign' => 'left',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: left; mso-number-format:"\@";'],
        'value' => function ($data) {
            return !empty($data['nama_kain']) ? $data['nama_kain'] : '-';
        },
    ],
    [
        'label' => 'Color',
        'hAlign' => 'left',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: left; mso-number-format:"\@";'],
        'value' => function ($data) {
            return !empty($data['color']) ? $data['color'] : '-';
        },
    ],
    [
        'label' => 'No. Lot',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@";'],
        'value' => function ($data) {
            return !empty($data['no_lot']) ? $data['no_lot'] : '-';
        },
    ],
    [
        'label' => 'Lebar Kain',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@"; white-space: nowrap;'],
        'value' => function ($data) {
            $lk = $data['lebar_kain'];
            if ($lk !== null && isset(TrnScGreige::lebarKainOptions()[$lk])) {
                return TrnScGreige::lebarKainOptions()[$lk] . '"';
            }
            return '-';
        },
    ],
    [
        'label' => 'Piece Length',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@";'],
        'value' => function ($data) {
            return !empty($data['piece_length']) ? $data['piece_length'] : '-';
        },
    ],
    [
        'label' => 'Qty (Batch)',
        'attribute' => 'qty',
        'format' => ['decimal', 2],
        'hAlign' => 'right',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: right;'],
    ],
    [
        'label' => 'Buyer',
        'hAlign' => 'left',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: left; mso-number-format:"\@";'],
        'value' => function ($data) {
            return !empty($data['cust_name']) ? $data['cust_name'] : '-';
        },
    ],
    [
        'label' => 'NPWP',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center; mso-number-format:"\@"; white-space: nowrap;'],
        'value' => function ($data) {
            return !empty($data['cust_npwp']) ? $data['cust_npwp'] : '-';
        },
    ],
    [
        'label' => 'Status WO',
        'hAlign' => 'center',
        'vAlign' => 'middle',
        'contentOptions' => ['style' => 'text-align: center;'],
        'value' => function ($data) {
            $st = $data['wo_status'];
            if ($st !== null && isset(TrnWo::statusOptions()[$st])) {
                return TrnWo::statusOptions()[$st];
            }
            return '-';
        },
    ],
];
?>
<div class="trn-wo-rekap-label">
    <div class="panel panel-default">
        <div class="panel-heading"><strong>Filter Pencarian (Wajib Isi Bulan WO atau Tanggal WO)</strong></div>
        <div class="panel-body">
            <?php $form = ActiveForm::begin([
                'action' => ['rekap-label'],
                'method' => 'get',
            ]); ?>

            <div class="row">
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'month')->widget(Select2::class, [
                        'data' => RekapWoLabelSearch::getMonthOptions(),
                        'options' => ['placeholder' => 'Pilih Bulan WO ...'],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                    ])->label('Bulan WO') ?>
                </div>

                <div class="col-md-3">
                    <?= $form->field($searchModel, 'dateRange')->widget(DateRangePicker::className(), [
                        'convertFormat' => true,
                        'pluginOptions' => [
                            'locale' => [
                                'format' => 'Y-m-d',
                                'separator' => ' to ',
                            ],
                        ],
                    ])->label('Tanggal WO') ?>
                </div>

                <div class="col-md-3">
                    <?= $form->field($searchModel, 'wo_no')->textInput([
                        'placeholder' => 'Cari No. WO ...',
                    ])->label('No. WO') ?>
                </div>

                <div class="col-md-3">
                    <?= $form->field($searchModel, 'wo_status')->widget(Select2::class, [
                        'data' => TrnWo::statusOptions(),
                        'options' => ['placeholder' => 'Semua Status ...'],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                    ])->label('Status WO') ?>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <?= Html::submitButton('<i class="glyphicon glyphicon-search"></i> Search', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset', ['rekap-label'], ['class' => 'btn btn-default']) ?>
                <?php if ($canExportWithNpwp || $canExportWithoutNpwp): ?>
                    <?= Html::a(
                        '<i class="fa fa-cloud-upload"></i> Kirim Semua ke Google Spreadsheet',
                        array_merge(['rekap-label-send-gsheets'], Yii::$app->request->queryParams),
                        [
                            'class' => 'btn btn-info pull-right btn-send-gsheets',
                            'data-pjax' => '0',
                            'data-confirm-msg' => 'Kirim semua hasil pencarian WO & Packing List ke Google Spreadsheet (wo-qr-code-{tahun})?',
                        ]
                    ) ?>
                <?php endif; ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <?php if (!$hasSearched): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Silakan pilih <strong>Bulan WO</strong> atau <strong>Tanggal WO</strong> terlebih dahulu lalu klik <strong>Search</strong> untuk menampilkan data dan mengaktifkan tombol <strong>Export Excel</strong>.
        </div>
    <?php endif; ?>

    <?= GridView::widget([
        'id' => 'rekap-label-with-npwp',
        'dataProvider' => $dataProviderWithNpwp,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'toolbar' => $canExportWithNpwp ? [
            [
                'content' => Html::a(
                    '<i class="fa fa-file-excel-o"></i> Export Excel (Ada NPWP)',
                    array_merge(['rekap-label-export', 'npwp_type' => 'has_npwp'], Yii::$app->request->queryParams),
                    ['class' => 'btn btn-success', 'data-pjax' => '0']
                ) . ' ' . Html::a(
                    '<i class="fa fa-cloud-upload"></i> Kirim ke Google Spreadsheet (Ada NPWP)',
                    array_merge(['rekap-label-send-gsheets', 'npwp_type' => 'has_npwp'], Yii::$app->request->queryParams),
                    [
                        'class' => 'btn btn-info btn-send-gsheets',
                        'data-pjax' => '0',
                        'data-confirm-msg' => 'Kirim data WO (Ada NPWP) & Packing List ke Google Spreadsheet? Sheet bulan terkait akan diperbarui.',
                    ]
                ),
            ],
        ] : [],
        'panel' => [
            'type' => GridView::TYPE_SUCCESS,
            'heading' => '<i class="fa fa-check-circle"></i> Data Label Working Order — Customer Ada NPWP',
            'before' => $canExportWithNpwp ? '<span class="text-success"><i class="fa fa-info-circle"></i> Data siap diexport ke Excel (otomatis dipisah per sheet per bulan).</span>' : false,
        ],
        'columns' => $columns,
    ]); ?>

    <?= GridView::widget([
        'id' => 'rekap-label-without-npwp',
        'dataProvider' => $dataProviderWithoutNpwp,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'toolbar' => $canExportWithoutNpwp ? [
            [
                'content' => Html::a(
                    '<i class="fa fa-file-excel-o"></i> Export Excel (Tidak Ada NPWP)',
                    array_merge(['rekap-label-export', 'npwp_type' => 'no_npwp'], Yii::$app->request->queryParams),
                    ['class' => 'btn btn-warning', 'data-pjax' => '0']
                ) . ' ' . Html::a(
                    '<i class="fa fa-cloud-upload"></i> Kirim ke Google Spreadsheet (Tidak Ada NPWP)',
                    array_merge(['rekap-label-send-gsheets', 'npwp_type' => 'no_npwp'], Yii::$app->request->queryParams),
                    [
                        'class' => 'btn btn-info btn-send-gsheets',
                        'data-pjax' => '0',
                        'data-confirm-msg' => 'Kirim data WO (Tidak Ada NPWP) & Packing List ke Google Spreadsheet? Sheet bulan terkait akan diperbarui.',
                    ]
                ),
            ],
        ] : [],
        'panel' => [
            'type' => GridView::TYPE_WARNING,
            'heading' => '<i class="fa fa-exclamation-triangle"></i> Data Label Working Order — Customer Tidak Ada NPWP',
            'before' => $canExportWithoutNpwp ? '<span class="text-warning"><i class="fa fa-info-circle"></i> Data siap diexport ke Excel (otomatis dipisah per sheet per bulan).</span>' : false,
        ],
        'columns' => $columns,
    ]); ?>
</div>

<div id="gsheets-loading-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:99999;">
    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:28px 34px; border-radius:8px; width:420px; max-width:92%; text-align:center; box-shadow:0 8px 30px rgba(0,0,0,0.3);">
        <i class="fa fa-spinner fa-spin fa-3x text-info" style="margin-bottom:14px;"></i>
        <h4 style="margin:0 0 8px 0; font-weight:bold;">Mengirim ke Google Spreadsheet</h4>
        <p id="gsheets-loading-text" class="text-muted" style="margin-bottom:14px;">Menyiapkan data WO &amp; Inspecting...</p>
        <div class="progress progress-striped active" style="margin-bottom:6px; height:18px;">
            <div id="gsheets-progress-bar" class="progress-bar progress-bar-info" role="progressbar" style="width:15%; transition:width 0.5s ease;">
                <span id="gsheets-progress-pct">15%</span>
            </div>
        </div>
        <small class="text-muted">Mohon tunggu, jangan tutup atau refresh halaman ini.</small>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
(function() {
    var steps = [
        { pct: 25, text: 'Menghubungkan ke Google Drive & Sheets API...' },
        { pct: 50, text: 'Mengirim data WO per bulan & tahun (anti-duplikat)...' },
        { pct: 75, text: 'Menyinkronkan data Inspecting ke sheet Packing_List...' },
        { pct: 90, text: 'Menyelesaikan penulisan ke Google Spreadsheet...' }
    ];

    $(document).on('click', '.btn-send-gsheets', function(e) {
        var $btn = $(this);
        var confirmMsg = $btn.data('confirm-msg');
        if (confirmMsg && !window.confirm(confirmMsg)) {
            e.preventDefault();
            return false;
        }

        $('.btn-send-gsheets').addClass('disabled').css('pointer-events', 'none');
        $btn.html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');
        $('#gsheets-loading-overlay').fadeIn(150);

        var idx = 0;
        var timer = setInterval(function() {
            if (idx < steps.length) {
                $('#gsheets-progress-bar').css('width', steps[idx].pct + '%');
                $('#gsheets-progress-pct').text(steps[idx].pct + '%');
                $('#gsheets-loading-text').text(steps[idx].text);
                idx++;
            } else {
                clearInterval(timer);
            }
        }, 1200);
    });
})();
JS
);
?>
