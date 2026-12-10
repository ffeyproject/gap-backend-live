<?php

use common\models\ar\TrnKirimBuyerHeader;
use yii\helpers\Html;
use kartik\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel common\models\ar\TrnKirimBuyerHeaderSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $summary array */
/* @var $startDate string */
/* @var $endDate string */

$this->title = 'Pengiriman 2 (Bebas)';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="trn-kirim-buyer2-index">

    <div class="box box-solid" style="margin-bottom: 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
        <div class="box-header with-border" style="background-color: #f8fafc; border-top: 3px solid #3c8dbc; padding: 10px 15px;">
            <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
                <div class="col-md-8 col-sm-12">
                    <h4 style="margin: 0; font-weight: bold; color: #333; font-size: 16px;">
                        <i class="fa fa-truck text-blue"></i> Total Pengiriman 2 Posted Bulan Ini
                        <span class="label label-success" style="font-size: 11px; margin-left: 5px;">STATUS POSTED</span>
                    </h4>
                    <div style="color: #666; font-size: 13px; margin-top: 3px;">
                        <i class="fa fa-calendar text-muted"></i> Periode: <strong><?= Yii::$app->formatter->asDate($startDate, 'php:d F Y') ?></strong> s/d <strong><?= Yii::$app->formatter->asDate($endDate, 'php:d F Y') ?></strong>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12 text-right" style="margin-top: 5px;">
                    <span class="label label-primary" style="font-size: 12px; padding: 5px 10px;">
                        Bebas Lokal / Export & Lintas Buyer
                    </span>
                </div>
            </div>
        </div>
        <div class="box-body" style="padding: 15px 15px 0 15px; background: #fff;">
            <div class="row">
                <div class="col-lg-3 col-sm-6 col-xs-12">
                    <div class="info-box bg-aqua">
                        <span class="info-box-icon"><i class="fa fa-file-text-o"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total SJ</span>
                            <span class="info-box-number" style="font-size: 22px;">
                                <?= number_format($summary['total_sj'], 0, ',', '.') ?> <small style="color: #fff; font-size: 14px;">SJ</small>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-xs-12">
                    <div class="info-box bg-green">
                        <span class="info-box-icon"><i class="fa fa-cubes"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Roll / Pcs</span>
                            <span class="info-box-number" style="font-size: 22px;">
                                <?= number_format($summary['total_roll'], 0, ',', '.') ?> <small style="color: #fff; font-size: 14px;">Roll</small>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-xs-12">
                    <div class="info-box bg-yellow">
                        <span class="info-box-icon"><i class="fa fa-arrows-h"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Yard</span>
                            <span class="info-box-number" style="font-size: 22px;">
                                <?= number_format($summary['qty_yard'], 2, ',', '.') ?> <small style="color: #fff; font-size: 14px;">Yard</small>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-xs-12">
                    <div class="info-box bg-purple">
                        <span class="info-box-icon"><i class="fa fa-tachometer"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Meter</span>
                            <span class="info-box-number" style="font-size: 22px;">
                                <?= number_format($summary['qty_meter'], 2, ',', '.') ?> <small style="color: #fff; font-size: 14px;">Meter</small>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'responsiveWrap' => false,
        'resizableColumns' => false,
        'toolbar' => [
            [
                'content' =>
                    Html::a('<i class="glyphicon glyphicon-plus"></i> Buat Pengiriman 2', ['create'], [
                        'class' => 'btn btn-success',
                        'title' => 'Buat Surat Jalan Pengiriman 2'
                    ]) . ' ' .
                    Html::a('<i class="glyphicon glyphicon-refresh"></i>', ['index'], [
                        'class' => 'btn btn-default',
                        'title' => 'Refresh data'
                    ])
            ],
            '{toggleData}',
        ],
        'panel' => [
            'type' => GridView::TYPE_PRIMARY,
            'heading' => '<i class="fa fa-list"></i> Daftar Pengiriman 2 (Gabungan Lokal & Export, Bebas Lintas Buyer)',
        ],
        'columns' => [
            ['class' => 'kartik\grid\SerialColumn'],
            ['class' => 'kartik\grid\ActionColumn', 'template' => '{view}'],
            'id',
            [
                'attribute' => 'dateRange',
                'label' => 'Tanggal',
                'value' => 'date',
                'format' => 'date',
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
            ],
            'no',
            [
                'attribute' => 'custName',
                'label' => 'Customer (Master)',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyerHeader */
                    return $data->customer ? $data->customer->name : '-';
                },
            ],
            'nama_buyer',
            [
                'attribute' => 'is_export',
                'label' => 'Tipe',
                'format' => 'raw',
                'value' => function ($data) {
                    return $data->is_export
                        ? '<span class="label label-primary">Export</span>'
                        : '<span class="label label-info">Lokal</span>';
                },
                'filter' => [0 => 'Lokal', 1 => 'Export'],
            ],
            [
                'attribute' => 'is_resmi',
                'label' => 'Resmi',
                'format' => 'boolean',
                'filter' => [0 => 'Tidak', 1 => 'Ya'],
            ],
            [
                'label' => 'Total Roll',
                'hAlign' => 'center',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyerHeader */
                    $total = 0;
                    foreach ($data->trnKirimBuyers as $kb) {
                        $total += count($kb->trnKirimBuyerItems);
                    }
                    return $total;
                },
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => function ($data) {
                    /* @var $data TrnKirimBuyerHeader */
                    $label = TrnKirimBuyerHeader::statusOptions()[$data->status] ?? '-';
                    $cls = $data->status == TrnKirimBuyerHeader::STATUS_POSTED ? 'label-success' : 'label-warning';
                    return '<span class="label ' . $cls . '">' . Html::encode($label) . '</span>';
                },
                'filter' => TrnKirimBuyerHeader::statusOptions(),
            ],
        ],
    ]); ?>
</div>
