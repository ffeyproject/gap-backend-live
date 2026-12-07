<?php

use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnKirimBuyer;
use common\models\ar\TrnKirimBuyerHeader;
use common\models\ar\TrnSc;
use common\models\ar\TrnScGreige;
use kartik\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\TrnKirimBuyerSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $totalQty string */
/* @var $totalYard string */
/* @var $totalMeter string */
/* @var $totalMeterEq string */

$this->title = 'Rekap Pengiriman Ke Buyer';
$this->params['breadcrumbs'][] = $this->title;
?>

<?= $this->render('_rekap-total', [
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'totalQty' => $totalQty,
    'totalYard' => $totalYard ?? '0.00',
    'totalMeter' => $totalMeter ?? '0.00',
    'totalMeterEq' => $totalMeterEq ?? '0.00',
]) ?>

<div class="trn-kirim-buyer-index">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'resizableColumns' => false,
        'responsiveWrap' => false,
        'striped' => true,
        'hover' => true,
        'condensed' => true,
        'bordered' => true,
        'toolbar' => [
            '{toggleData}',
            '{export}',
        ],
        'panel' => [
            'type' => 'primary',
            'heading' => '<i class="fa fa-truck"></i> Rekap Pengiriman Ke Buyer',
            'before' => Html::a('<i class="glyphicon glyphicon-refresh"></i> Reset Filter', ['rekap'], ['class' => 'btn btn-default']),
            'after' => false,
        ],
        'beforeHeader' => [
            [
                'columns' => [
                    ['content' => '#', 'options' => ['colspan' => 1, 'class' => 'text-center bg-gray']],
                    ['content' => 'PENGIRIMAN', 'options' => ['colspan' => 7, 'class' => 'text-center bg-blue']],
                    ['content' => 'WORK ORDER & MO', 'options' => ['colspan' => 4, 'class' => 'text-center bg-teal']],
                    ['content' => 'SALES CONTRACT', 'options' => ['colspan' => 7, 'class' => 'text-center bg-navy']],
                ],
            ],
        ],
        'showPageSummary' => true,
        'columns' => [
            [
                'class' => 'kartik\grid\SerialColumn',
                'hAlign' => 'center',
                'vAlign' => 'middle',
            ],

            // === PENGIRIMAN (7 columns) ===
            [
                'attribute' => 'dateRange',
                'label' => 'Tgl. Kirim',
                'value' => 'header.date',
                'format' => 'date',
                'hAlign' => 'center',
                'filterType' => GridView::FILTER_DATE_RANGE,
                'filterWidgetOptions' => [
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'locale' => [
                            'format' => 'Y-m-d',
                            'separator' => ' to ',
                        ],
                    ],
                ],
                'contentOptions' => ['style' => 'white-space: nowrap;'],
            ],
            [
                'label' => 'No. SJ',
                'attribute' => 'headerNo',
                'format' => 'raw',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    if (!$data->header) {
                        return '-';
                    }
                    $no = $data->header->no ?: '(Draft)';
                    return Html::a(Html::encode($no), ['/trn-kirim-buyer-header/view', 'id' => $data->header_id], [
                        'target' => '_blank',
                        'data-pjax' => '0',
                        'title' => 'Lihat Detail SJ',
                    ]);
                },
                'contentOptions' => ['style' => 'white-space: nowrap; font-weight: bold;'],
            ],
            [
                'label' => 'Status',
                'attribute' => 'headerStatus',
                'format' => 'raw',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    if (!$data->header) {
                        return '-';
                    }
                    $status = $data->header->status;
                    $label = TrnKirimBuyerHeader::statusOptions()[$status] ?? $status;
                    $cls = ($status == TrnKirimBuyerHeader::STATUS_POSTED) ? 'label-success' : 'label-warning';
                    return '<span class="label ' . $cls . '">' . $label . '</span>';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnKirimBuyerHeader::statusOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],
            [
                'label' => 'Buyer',
                'attribute' => 'customerName',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    return ($data->wo && $data->wo->mo && $data->wo->mo->scGreige && $data->wo->mo->scGreige->sc)
                        ? $data->wo->mo->scGreige->sc->customerName
                        : '-';
                },
            ],
            [
                'attribute' => 'nama_kain_alias',
                'label' => 'Nama Kain (SJ)',
            ],
            [
                'label' => 'Qty Kirim',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    return (float)$data->getTrnKirimBuyerItems()->sum('qty');
                },
                'format' => ['decimal', 2],
                'hAlign' => 'right',
                'pageSummary' => true,
                'contentOptions' => ['style' => 'font-weight: bold;'],
            ],
            [
                'attribute' => 'unit',
                'label' => 'Unit',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    return MstGreigeGroup::unitOptions()[$data->unit] ?? '-';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => MstGreigeGroup::unitOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],

            // === WORK ORDER & MO (4 columns) ===
            [
                'label' => 'No. WO',
                'attribute' => 'woNo',
                'value' => 'wo.no',
                'hAlign' => 'center',
                'contentOptions' => ['style' => 'white-space: nowrap;'],
            ],
            [
                'label' => 'Tgl. WO',
                'value' => 'wo.date',
                'format' => 'date',
                'hAlign' => 'center',
                'contentOptions' => ['style' => 'white-space: nowrap;'],
            ],
            [
                'label' => 'No. MO',
                'attribute' => 'moNo',
                'value' => 'wo.mo.no',
                'hAlign' => 'center',
                'contentOptions' => ['style' => 'white-space: nowrap;'],
            ],
            [
                'label' => 'Marketing',
                'attribute' => 'marketingName',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    return ($data->wo && $data->wo->mo && $data->wo->mo->scGreige && $data->wo->mo->scGreige->sc)
                        ? $data->wo->mo->scGreige->sc->marketingName
                        : '-';
                },
            ],

            // === SALES CONTRACT (7 columns) ===
            [
                'label' => 'No. SC',
                'attribute' => 'scNo',
                'value' => 'wo.mo.scGreige.sc.no',
                'hAlign' => 'center',
                'contentOptions' => ['style' => 'white-space: nowrap;'],
            ],
            [
                'label' => 'Orientasi',
                'attribute' => 'scOrientasi',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    $sc = ($data->wo && $data->wo->mo && $data->wo->mo->scGreige) ? $data->wo->mo->scGreige->sc : null;
                    return $sc ? (TrnSc::tipeKontrakOptions()[$sc->tipe_kontrak] ?? '-') : '-';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnSc::tipeKontrakOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],
            [
                'label' => 'No. PO',
                'attribute' => 'scNoPo',
                'value' => 'wo.mo.scGreige.sc.no_po',
            ],
            [
                'label' => 'Proses',
                'attribute' => 'scGreigeProcessId',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    $sg = ($data->wo && $data->wo->mo) ? $data->wo->mo->scGreige : null;
                    return $sg ? (TrnScGreige::processOptions()[$sg->process] ?? '-') : '-';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnScGreige::processOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],
            [
                'label' => 'Grade',
                'attribute' => 'scGreigeGrade',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    $sg = ($data->wo && $data->wo->mo) ? $data->wo->mo->scGreige : null;
                    return $sg ? (TrnScGreige::gradeOptions()[$sg->grade] ?? '-') : '-';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnScGreige::gradeOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],
            [
                'label' => 'Harga',
                'value' => 'wo.mo.scGreige.unit_price',
                'format' => 'decimal',
                'hAlign' => 'right',
            ],
            [
                'label' => 'Mata Uang',
                'attribute' => 'scCurrencyId',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyer */
                    return ($data->wo && $data->wo->sc) ? (TrnSc::currencyOptions()[$data->wo->sc->currency] ?? '-') : '-';
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnSc::currencyOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => ['allowClear' => true],
                ],
            ],
        ],
    ]); ?>
</div>
