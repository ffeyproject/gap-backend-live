<?php

use common\models\ar\MstGreigeGroup;
use common\models\ar\SuratJalanExFinish;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\rekap\RekapPengirimanGudangJadiSearch;
use kartik\daterange\DateRangePicker;
use kartik\grid\GridView;
use kartik\widgets\ActiveForm;
use kartik\widgets\Select2;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel RekapPengirimanGudangJadiSearch */
/* @var $dataProviderLokal yii\data\ActiveDataProvider */
/* @var $summaryLokal array */
/* @var $dataProviderExport yii\data\ActiveDataProvider */
/* @var $summaryExport array */
/* @var $dataProviderExFinish yii\data\ActiveDataProvider */
/* @var $summaryExFinish array */
/* @var $summaryAll array */

$this->title = 'Rekap Pengiriman Gudang Jadi';
$this->params['breadcrumbs'][] = ['label' => 'Gudang Jadi', 'url' => ['/trn-gudang-jadi/index']];
$this->params['breadcrumbs'][] = $this->title;

$buildColumns = function ($showJenisSj = true) {
    return [
        ['class' => 'kartik\grid\SerialColumn'],
        [
            'class' => 'kartik\grid\ActionColumn',
            'template' => '{view}',
            'buttons' => [
                'view' => function ($url, $model) {
                    return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', ['view', 'id' => $model->id], [
                        'title' => 'Detail Pengiriman',
                        'target' => '_blank',
                        'data-pjax' => '0',
                    ]);
                },
            ],
        ],
        [
            'attribute' => 'no',
            'label' => 'No. SJ',
            'hAlign' => 'center',
        ],
        [
            'attribute' => 'date',
            'label' => 'Tanggal Kirim',
            'format' => 'date',
            'hAlign' => 'center',
        ],
        [
            'label' => 'Jenis SJ',
            'format' => 'raw',
            'hAlign' => 'center',
            'visible' => $showJenisSj,
            'value' => function ($data) {
                /* @var $data TrnKirimBuyerHeader */
                return $data->is_resmi
                    ? '<span class="label label-info">Resmi</span>'
                    : '<span class="label label-warning">Non Resmi</span>';
            },
        ],
        [
            'label' => 'Buyer',
            'value' => 'customer.name',
        ],
        [
            'attribute' => 'nama_buyer',
            'label' => 'Nama Buyer (SJ)',
        ],
        [
            'label' => 'No. WO',
            'value' => function ($data) {
                /* @var $data TrnKirimBuyerHeader */
                $wos = [];
                foreach ($data->trnKirimBuyers as $kb) {
                    if ($kb->wo && !empty($kb->wo->no)) {
                        $wos[$kb->wo->no] = $kb->wo->no;
                    }
                }
                return !empty($wos) ? implode(', ', $wos) : '-';
            },
        ],
        [
            'label' => 'Total Roll',
            'format' => 'raw',
            'hAlign' => 'center',
            'value' => function ($data) {
                /* @var $data TrnKirimBuyerHeader */
                $roll = $data->totalRoll;
                return $roll > 0 ? '<strong>' . Yii::$app->formatter->asDecimal($roll, 0) . '</strong> <small class="text-muted">Roll</small>' : '-';
            },
        ],
        [
            'label' => 'Total Qty',
            'format' => 'raw',
            'hAlign' => 'right',
            'value' => function ($data) {
                /* @var $data TrnKirimBuyerHeader */
                return $data->totalQtyFormatted;
            },
        ],
        [
            'attribute' => 'status',
            'hAlign' => 'center',
            'format' => 'raw',
            'value' => function ($data) {
                /* @var $data TrnKirimBuyerHeader */
                $label = TrnKirimBuyerHeader::statusOptions()[$data->status] ?? $data->status;
                return '<span class="label label-success">' . $label . '</span>';
            },
        ],
    ];
};

$renderSummaryBar = function ($title, $summary, $theme = 'lokal') {
    $accent = '#00a65a';
    $bgTint = '#f2fbf6';
    $borderColor = '#c7ebd7';
    $icon = 'fa-truck';

    if ($theme === 'export') {
        $accent = '#3c8dbc';
        $bgTint = '#f3f8fc';
        $borderColor = '#cfe2f3';
        $icon = 'fa-plane';
    } elseif ($theme === 'ex_finish') {
        $accent = '#f39c12';
        $bgTint = '#fefaf2';
        $borderColor = '#f5dfb8';
        $icon = 'fa-archive';
    } elseif ($theme === 'all') {
        $accent = '#605ca8';
        $bgTint = '#f5f4fb';
        $borderColor = '#d8d6ee';
        $icon = 'fa-bar-chart';
    }

    $cards = [
        [
            'label' => 'Total Surat Jalan',
            'value' => number_format($summary['total_sj'], 0, ',', '.'),
            'unit' => 'SJ',
            'icon' => 'fa-file-text-o',
            'color' => '#00c0ef',
            'softBg' => '#e8f9fd',
        ],
        [
            'label' => 'Total Roll / Pcs',
            'value' => number_format($summary['total_roll'], 0, ',', '.'),
            'unit' => 'Roll',
            'icon' => 'fa-cubes',
            'color' => '#00a65a',
            'softBg' => '#e6f7ef',
        ],
        [
            'label' => 'Total Panjang (Yard)',
            'value' => number_format($summary['qty_yard'], 2, ',', '.'),
            'unit' => 'Yard',
            'icon' => 'fa-arrows-h',
            'color' => '#f39c12',
            'softBg' => '#fef5e6',
        ],
        [
            'label' => 'Total Panjang (Meter)',
            'value' => number_format($summary['qty_meter'], 2, ',', '.'),
            'unit' => 'Meter',
            'icon' => 'fa-tachometer',
            'color' => '#605ca8',
            'softBg' => '#f0eff8',
        ],
    ];

    $html = '<div style="background:' . $bgTint . '; border:1px solid ' . $borderColor . '; border-left:4px solid ' . $accent . '; border-radius:6px; padding:12px 14px;">';
    $html .= '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">'
        . '<span style="font-weight:700; font-size:13px; color:#2c3e50; text-transform:uppercase; letter-spacing:0.4px;">'
        . '<i class="fa ' . $icon . '" style="color:' . $accent . '; margin-right:6px;"></i>' . $title
        . '</span>';

    if ($summary['qty_pcs'] > 0 || $summary['qty_kg'] > 0) {
        $extras = [];
        if ($summary['qty_pcs'] > 0) {
            $extras[] = 'Pcs: <strong>' . number_format($summary['qty_pcs'], 2, ',', '.') . '</strong>';
        }
        if ($summary['qty_kg'] > 0) {
            $extras[] = 'Kg: <strong>' . number_format($summary['qty_kg'], 2, ',', '.') . '</strong>';
        }
        $html .= '<span style="font-size:12px; background:#fff; border:1px solid ' . $borderColor . '; border-radius:12px; padding:2px 10px; color:#333;">'
            . implode(' &nbsp;|&nbsp; ', $extras)
            . '</span>';
    }
    $html .= '</div>';

    $html .= '<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:10px;">';
    foreach ($cards as $c) {
        $html .= '<div style="background:#fff; border:1px solid #e6ebf1; border-radius:6px; padding:10px 12px; display:flex; align-items:center; gap:12px; box-shadow:0 1px 2px rgba(0,0,0,0.04);">'
            . '<div style="width:40px; height:40px; border-radius:8px; background:' . $c['softBg'] . '; color:' . $c['color'] . '; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">'
            . '<i class="fa ' . $c['icon'] . '"></i>'
            . '</div>'
            . '<div style="min-width:0;">'
            . '<div style="font-size:11px; color:#7f8c8d; text-transform:uppercase; font-weight:600; letter-spacing:0.3px;">' . $c['label'] . '</div>'
            . '<div style="font-size:18px; font-weight:700; color:#2c3e50; line-height:1.2; margin-top:2px;">'
            . $c['value'] . ' <span style="font-size:11px; font-weight:600; color:' . $c['color'] . ';">' . $c['unit'] . '</span>'
            . '</div>'
            . '</div>'
            . '</div>';
    }
    $html .= '</div></div>';

    return $html;
};
?>
<div class="trn-kirim-buyer-header-rekap-pengiriman">

    <div class="panel panel-default">
        <div class="panel-heading"><strong><i class="fa fa-filter"></i> Filter Pencarian Pengiriman (Status Posted)</strong></div>
        <div class="panel-body">
            <?php $form = ActiveForm::begin([
                'action' => ['rekap-pengiriman'],
                'method' => 'get',
            ]); ?>

            <div class="row">
                <div class="col-md-4">
                    <?= $form->field($searchModel, 'dateRange')->widget(DateRangePicker::className(), [
                        'convertFormat' => true,
                        'pluginOptions' => [
                            'maxSpan' => ['days' => 31],
                            'locale' => [
                                'format' => 'Y-m-d',
                                'separator' => ' to ',
                            ],
                        ],
                    ])->label('Tanggal Pengiriman (Maks. 1 Bulan)') ?>
                </div>

                <div class="col-md-2">
                    <?= $form->field($searchModel, 'no')->textInput([
                        'placeholder' => 'Cari No. SJ ...',
                    ])->label('No. SJ') ?>
                </div>

                <div class="col-md-3">
                    <?= $form->field($searchModel, 'custName')->textInput([
                        'placeholder' => 'Cari Nama Buyer ...',
                    ])->label('Buyer') ?>
                </div>

                <div class="col-md-3">
                    <?= $form->field($searchModel, 'is_resmi')->widget(Select2::class, [
                        'data' => [1 => 'Resmi', 0 => 'Non Resmi'],
                        'options' => ['placeholder' => 'Semua ...'],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                    ])->label('Jenis SJ (Lokal)') ?>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <?= Html::submitButton('<i class="glyphicon glyphicon-search"></i> Search', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset', ['rekap-pengiriman'], ['class' => 'btn btn-default']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <div style="margin-bottom: 18px;">
        <?= $renderSummaryBar('Ringkasan Gabungan (Lokal + Export + Ex Finish)', $summaryAll, 'all') ?>
    </div>

    <?= GridView::widget([
        'id' => 'rekap-pengiriman-lokal-grid',
        'dataProvider' => $dataProviderLokal,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'striped' => true,
        'hover' => true,
        'toolbar' => [
            [
                'content' => Html::a(
                    '<i class="fa fa-file-excel-o"></i> Export Excel (Lokal)',
                    array_merge(['rekap-pengiriman-export', 'type' => 'lokal'], Yii::$app->request->queryParams),
                    ['class' => 'btn btn-success', 'data-pjax' => '0']
                ),
            ],
        ],
        'panel' => [
            'type' => GridView::TYPE_SUCCESS,
            'heading' => '<i class="fa fa-truck"></i> Rekap Pengiriman Lokal (Status Posted)',
            'before' => $renderSummaryBar('Ringkasan Lokal', $summaryLokal, 'lokal'),
        ],
        'columns' => $buildColumns(true),
    ]); ?>

    <?= GridView::widget([
        'id' => 'rekap-pengiriman-export-grid',
        'dataProvider' => $dataProviderExport,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'striped' => true,
        'hover' => true,
        'toolbar' => [
            [
                'content' => Html::a(
                    '<i class="fa fa-file-excel-o"></i> Export Excel (Export)',
                    array_merge(['rekap-pengiriman-export', 'type' => 'export'], Yii::$app->request->queryParams),
                    ['class' => 'btn btn-primary', 'data-pjax' => '0']
                ),
            ],
        ],
        'panel' => [
            'type' => GridView::TYPE_PRIMARY,
            'heading' => '<i class="fa fa-plane"></i> Rekap Pengiriman Export (Status Posted)',
            'before' => $renderSummaryBar('Ringkasan Export', $summaryExport, 'export'),
        ],
        'columns' => $buildColumns(false),
    ]); ?>

    <?= GridView::widget([
        'id' => 'rekap-pengiriman-ex-finish-grid',
        'dataProvider' => $dataProviderExFinish,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'striped' => true,
        'hover' => true,
        'toolbar' => [
            [
                'content' => Html::a(
                    '<i class="fa fa-file-excel-o"></i> Export Excel (Ex Finish)',
                    array_merge(['rekap-pengiriman-export', 'type' => 'ex_finish'], Yii::$app->request->queryParams),
                    ['class' => 'btn btn-warning', 'data-pjax' => '0']
                ),
            ],
        ],
        'panel' => [
            'type' => GridView::TYPE_WARNING,
            'heading' => '<i class="fa fa-archive"></i> Rekap Pengiriman Gudang Ex Finish (Penjualan Ex Finish)',
            'before' => $renderSummaryBar('Ringkasan Ex Finish', $summaryExFinish, 'ex_finish'),
        ],
        'columns' => [
            ['class' => 'kartik\grid\SerialColumn'],
            [
                'class' => 'kartik\grid\ActionColumn',
                'template' => '{view}',
                'buttons' => [
                    'view' => function ($url, $model) {
                        /* @var $model \common\models\ar\JualExFinish */
                        $targetUrl = $model->pengiriman
                            ? ['/surat-jalan-ex-finish/view', 'id' => $model->pengiriman->id]
                            : ['/jual-ex-finish/view', 'id' => $model->id];
                        $title = $model->pengiriman ? 'Detail Surat Jalan Ex Finish' : 'Detail Penjualan Ex Finish';
                        return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', $targetUrl, [
                            'title' => $title,
                            'target' => '_blank',
                            'data-pjax' => '0',
                        ]);
                    },
                ],
            ],
            [
                'label' => 'No. SJ / No. Jual',
                'format' => 'raw',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    if ($data->pengiriman && $data->pengiriman->no) {
                        $sub = $data->no ? '<br><small class="text-muted">' . Html::encode($data->no) . '</small>' : '';
                        return '<strong>' . Html::encode($data->pengiriman->no) . '</strong>' . $sub;
                    }
                    return $data->no ? Html::encode($data->no) : '-';
                },
            ],
            [
                'label' => 'Tanggal Kirim',
                'hAlign' => 'center',
                'format' => 'date',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    return $data->tanggal_pengiriman ?: null;
                },
            ],
            [
                'label' => 'Jenis Gudang',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    return $data->jenisGudangName ?: '-';
                },
            ],
            [
                'label' => 'Jenis SJ',
                'format' => 'raw',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    return $data->is_resmi
                        ? '<span class="label label-info">Resmi</span>'
                        : '<span class="label label-warning">Non Resmi</span>';
                },
            ],
            [
                'label' => 'Buyer',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    return $data->customerName ?: '-';
                },
            ],
            [
                'label' => 'No. PO',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    return $data->no_po ?: '-';
                },
            ],
            [
                'label' => 'Total Roll',
                'format' => 'raw',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    $items = $data->jualExFinishItems;
                    $roll = count($items);
                    return $roll > 0 ? '<strong>' . Yii::$app->formatter->asDecimal($roll, 0) . '</strong> <small class="text-muted">Roll</small>' : '-';
                },
            ],
            [
                'label' => 'Total Qty',
                'format' => 'raw',
                'hAlign' => 'right',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    $items = $data->jualExFinishItems;
                    if (empty($items)) {
                        return '-';
                    }
                    $unitOptions = MstGreigeGroup::unitOptions();
                    $qtyPerUnit = [];
                    foreach ($items as $it) {
                        $uName = $unitOptions[$it->unit] ?? '-';
                        $qtyPerUnit[$uName] = ($qtyPerUnit[$uName] ?? 0) + (float)$it->qty;
                    }
                    $parts = [];
                    foreach ($qtyPerUnit as $uName => $qVal) {
                        $parts[] = '<strong>' . Yii::$app->formatter->asDecimal($qVal, 2) . '</strong> <small class="text-muted">' . $uName . '</small>';
                    }
                    return implode('<br>', $parts);
                },
            ],
            [
                'label' => 'Status',
                'hAlign' => 'center',
                'format' => 'raw',
                'value' => function ($data) {
                    /* @var $data \common\models\ar\JualExFinish */
                    if ($data->pengiriman) {
                        return '<span class="label label-warning">Ex Finish (SJ)</span>';
                    }
                    return '<span class="label label-info">Jual Ex Finish</span>';
                },
            ],
        ],
    ]); ?>

</div>
