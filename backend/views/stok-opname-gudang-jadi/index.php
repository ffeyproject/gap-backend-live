<?php

use common\models\ar\MstGreigeGroup;
use common\models\ar\MstSubLocation;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnGudangJadiOpnamePcs;
use common\models\ar\TrnStockGreige;
use kartik\grid\GridView;
use kartik\select2\Select2;
use mdm\admin\components\Helper;
use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\TrnGudangJadiOpnamePcsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $totalPcs int */
/* @var $totalQty float */
/* @var $totalRak int */
/* @var $listRak array */
/* @var $totalStock int */
/* @var $totalQtyStock float */
/* @var $totalOut int */
/* @var $totalQtyOut float */

$this->title = 'Stok Opname Gudang Jadi';
$this->params['breadcrumbs'][] = ['label' => 'Gudang Jadi', 'url' => ['/trn-gudang-jadi/index']];
$this->params['breadcrumbs'][] = $this->title;

$panelButtons = [];
$canUseAction = static function ($action) {
    $user = Yii::$app->user;
    return $user->can('/*') || $user->can('/stok-opname-gudang-jadi/' . $action);
};
$canMove = $canUseAction('move-location');
$canDeleteBatch = $canUseAction('delete-batch');
$canSyncColor = $canUseAction('sync-color');

if (Helper::checkRoute('index')) {
    $panelButtons[] = Html::a('<i class="glyphicon glyphicon-refresh"></i> Refresh', ['index'], ['class' => 'btn btn-default']);
}

if ($canMove) {
    $panelButtons[] = Html::button('<i class="fa fa-arrows"></i> Move Location <span class="badge bg-green" id="badge-move-count" style="display: none; margin-left: 5px;">0</span>', [
        'class' => 'btn btn-warning',
        'id' => 'btn-move-location',
        'onclick' => 'openModalMoveLocation(event);',
        'title' => 'Pindahkan lokasi untuk item yang dipilih'
    ]);
}

if ($canDeleteBatch) {
    $panelButtons[] = Html::button('<i class="fa fa-trash"></i> Hapus Terpilih <span class="badge bg-red" id="badge-delete-count" style="display: none; margin-left: 5px;">0</span>', [
        'class' => 'btn btn-danger',
        'id' => 'btn-delete-batch',
        'onclick' => 'submitDeleteBatch(event);',
        'title' => 'Hapus item terpilih yang berstatus Stock'
    ]);
}

if ($canSyncColor) {
    $panelButtons[] = Html::button('<i class="fa fa-paint-brush"></i> Sync Color / Warna <span class="badge bg-purple" id="badge-color-count" style="display: none; margin-left: 5px;">0</span>', [
        'class' => 'btn btn-info',
        'id' => 'btn-sync-color',
        'onclick' => 'submitSyncColor(event);',
        'title' => 'Sinkronkan Warna / Color item terpilih ke Stock Gudang Jadi'
    ]);
}

if ($canUseAction('sync-status-out')) {
    $panelButtons[] = Html::a('<i class="fa fa-refresh"></i> Sync Status Out', ['sync-status-out'], [
        'class' => 'btn btn-default',
        'data-confirm' => 'Apakah Anda yakin ingin menyinkronkan status stok opname dengan status fisik Gudang Jadi saat ini?',
        'title' => 'Ubah status opname menjadi OUT jika stok di Gudang Jadi sudah bukan Stock',
    ]);
}

if ($canUseAction('sync-status-stock-gudang-jadi')) {
    $panelButtons[] = Html::a('<i class="fa fa-cubes"></i> Sync Status Stock ke Gudang Jadi', ['sync-status-stock-gudang-jadi'], [
        'class' => 'btn btn-primary',
        'data-confirm' => 'Apakah Anda yakin ingin menyinkronkan status Gudang Jadi menjadi Stock untuk semua data opname yang berstatus Stock/Verified?',
        'title' => 'Ubah status Gudang Jadi menjadi Stock jika pada Stok Opname berstatus Stock/Verified',
    ]);
}

if ($canUseAction('sync-stock-gudang-jadi')) {
    $panelButtons[] = Html::a('<i class="fa fa-plus-circle"></i> Sync & Tambah Stock Gudang Jadi', ['sync-stock-gudang-jadi'], [
        'class' => 'btn btn-success',
        'data-confirm' => 'Apakah Anda yakin ingin menyinkronkan data opname dan menambahkan stock ke Gudang Jadi yang belum memiliki ID Gudang Jadi?',
        'title' => 'Buat & sinkronkan stock Gudang Jadi dari data opname yang ID Gudang Jadi-nya masih kosong',
    ]);
}

if ($canUseAction('rekap')) {
    $panelButtons[] = Html::a('<i class="fa fa-pie-chart"></i> Rekap Stok Opname', ['rekap'], ['class' => 'btn btn-info']);
}

$gridColumns = [];

if ($canMove || $canDeleteBatch || $canSyncColor) {
    $gridColumns[] = [
        'class' => 'kartik\grid\CheckboxColumn',
        'headerOptions' => ['class' => 'kartik-sheet-style'],
    ];
}

$gridColumns[] = ['class' => 'kartik\grid\SerialColumn'];

$gridColumns[] = [
    'class' => 'kartik\grid\ActionColumn',
    'template' => '{view} {delete}',
    'buttons' => [
        'delete' => function($url, $model, $key) {
            if ($model->status === TrnGudangJadiOpnamePcs::STATUS_STOCK) {
                return Html::a('<span class="glyphicon glyphicon-trash text-danger"></span>', ['delete', 'id' => $model->id], [
                    'title' => 'Hapus Opname (Status Stock)',
                    'data-confirm' => 'Apakah Anda yakin ingin menghapus data opname #' . $model->id . ' (' . $model->qr_code . ')?',
                    'data-method' => 'post',
                    'style' => 'margin-left: 5px;',
                ]);
            }
            return '';
        }
    ]
];

$gridColumns[] = [
    'attribute' => 'id',
    'label' => 'ID Opname',
    'format' => 'raw',
    'value' => function($model) {
        return Html::a('<strong>#' . $model->id . '</strong>', ['view', 'id' => $model->id], [
            'title' => 'Lihat Detail',
            'data-pjax' => '0',
        ]);
    },
    'pageSummary' => 'TOTAL Halaman Ini',
];
?>
<div class="stok-opname-gudang-jadi-index">

    <!-- Summary Info Box Cards -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="info-box bg-aqua">
                <span class="info-box-icon"><i class="fa fa-cubes"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Roll / Pcs</span>
                    <span class="info-box-number"><?= Yii::$app->formatter->asInteger($totalPcs) ?> Roll (<?= Yii::$app->formatter->asDecimal($totalQty, 2) ?>)</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="info-box bg-green">
                <span class="info-box-icon"><i class="fa fa-dashboard"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Kuantitas</span>
                    <span class="info-box-number"><?= Yii::$app->formatter->asDecimal($totalQty, 2) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-6 col-xs-12">
            <div class="info-box bg-teal" style="cursor: pointer;" data-toggle="collapse" data-target="#listRakCollapse" title="Klik untuk melihat/menyembunyikan daftar nama rak">
                <span class="info-box-icon"><i class="fa fa-map-marker"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Rak / Lokasi</span>
                    <span class="info-box-number"><?= Yii::$app->formatter->asInteger($totalRak) ?> Rak</span>
                    <span class="progress-description" style="font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= Html::encode(implode(', ', $listRak)) ?>">
                        <?= !empty($listRak) ? Html::encode(implode(', ', $listRak)) : '-' ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-6 col-xs-12">
            <div class="info-box bg-yellow">
                <span class="info-box-icon"><i class="fa fa-cubes"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Stock</span>
                    <span class="info-box-number"><?= Yii::$app->formatter->asInteger($totalStock) ?> Roll (<?= Yii::$app->formatter->asDecimal($totalQtyStock, 2) ?>)</span>
                </div>
            </div>
        </div>

        <div class="col-md-2 col-sm-6 col-xs-12">
            <div class="info-box bg-red">
                <span class="info-box-icon"><i class="fa fa-times-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Out / Keluar</span>
                    <span class="info-box-number"><?= Yii::$app->formatter->asInteger($totalOut) ?> Roll (<?= Yii::$app->formatter->asDecimal($totalQtyOut, 2) ?>)</span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($listRak)): ?>
        <?php
        $rakGroups = [];
        $rakGroupMap = [];
        foreach ($listRak as $rak) {
            $rakUpper = strtoupper(trim($rak));
            if (strpos($rakUpper, 'DEPAN') === 0) {
                $grp = 'DEPAN';
            } elseif (strpos($rakUpper, 'SAMPING') === 0) {
                $grp = 'SAMPING';
            } elseif (strpos($rakUpper, 'T-') === 0) {
                $grp = 'T-';
            } elseif (preg_match('/^([A-Z]{2})/', $rakUpper, $m)) {
                $grp = $m[1];
            } else {
                $grp = 'Lainnya';
            }
            $rakGroups[$grp] = ($rakGroups[$grp] ?? 0) + 1;
            $rakGroupMap[$rak] = $grp;
        }
        $activeLocFilter = trim((string)$searchModel->locs_code);
        ?>
        <style>
            .rak-panel {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-top: 3px solid #00a65a;
                border-radius: 8px;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
                overflow: hidden;
            }
            .rak-panel-header {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 10px 14px;
                background: #ffffff;
                border-bottom: 1px solid #eef2f6;
            }
            .rak-panel-title {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 14px;
                font-weight: 700;
                color: #1e293b;
                margin: 0;
            }
            .rak-count-badge {
                background: #e6f7f5;
                color: #0f766e;
                border: 1px solid #99f6e4;
                border-radius: 999px;
                padding: 2px 10px;
                font-size: 12px;
                font-weight: 700;
            }
            .rak-toolbar {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .rak-search-wrap {
                position: relative;
                width: 220px;
            }
            .rak-search-wrap i {
                position: absolute;
                left: 10px;
                top: 50%;
                transform: translateY(-50%);
                color: #94a3b8;
                font-size: 12px;
            }
            .rak-search-input {
                width: 100%;
                height: 30px;
                padding: 4px 10px 4px 28px;
                font-size: 12px;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                outline: none;
                transition: border-color 0.15s ease, box-shadow 0.15s ease;
            }
            .rak-search-input:focus {
                border-color: #0d9488;
                box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.12);
            }
            .rak-group-tabs {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
                padding: 8px 14px;
                background: #f8fafc;
                border-bottom: 1px solid #eef2f6;
            }
            .rak-group-btn {
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #475569;
                border-radius: 6px;
                padding: 3px 9px;
                font-size: 11px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.15s ease;
            }
            .rak-group-btn:hover {
                border-color: #14b8a6;
                color: #0f766e;
                background: #f0fdfa;
            }
            .rak-group-btn.active {
                background: #0d9488;
                border-color: #0d9488;
                color: #ffffff;
            }
            .rak-grid-scroll {
                max-height: 220px;
                overflow-y: auto;
                padding: 12px 14px;
                background: #fafbfc;
            }
            .rak-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(132px, 1fr));
                gap: 7px;
            }
            .rak-chip {
                display: flex;
                align-items: center;
                gap: 6px;
                padding: 6px 10px;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 6px;
                color: #334155;
                font-size: 12px;
                font-weight: 600;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                cursor: pointer;
                transition: all 0.15s ease;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .rak-chip i {
                color: #14b8a6;
                font-size: 11px;
                flex-shrink: 0;
            }
            .rak-chip span {
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .rak-chip:hover {
                background: #f0fdfa;
                border-color: #14b8a6;
                color: #0f766e;
                transform: translateY(-1px);
                box-shadow: 0 2px 4px rgba(13, 148, 136, 0.12);
            }
            .rak-chip.active {
                background: #0d9488;
                border-color: #0d9488;
                color: #ffffff;
            }
            .rak-chip.active i {
                color: #ffffff;
            }
        </style>
        <div class="collapse in" id="listRakCollapse" style="margin-bottom: 15px;">
            <div class="rak-panel">
                <div class="rak-panel-header">
                    <h3 class="rak-panel-title">
                        <i class="fa fa-map-marker" style="color: #0d9488;"></i>
                        <span>Daftar Nama Rak / Lokasi</span>
                        <span class="rak-count-badge" id="rak-visible-count"><?= count($listRak) ?> Rak</span>
                    </h3>
                    <div class="rak-toolbar">
                        <div class="rak-search-wrap">
                            <i class="fa fa-search"></i>
                            <input type="text" id="rak-quick-search" class="rak-search-input" placeholder="Cari kode rak...">
                        </div>
                        <button type="button" class="btn btn-default btn-xs" data-toggle="collapse" data-target="#listRakCollapse" title="Sembunyikan / Tampilkan" style="height: 30px; padding: 0 9px;">
                            <i class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="rak-group-tabs">
                    <button type="button" class="rak-group-btn active" data-group="ALL">Semua (<?= count($listRak) ?>)</button>
                    <?php foreach ($rakGroups as $grpName => $grpCount): ?>
                        <button type="button" class="rak-group-btn" data-group="<?= Html::encode($grpName) ?>">
                            <?= Html::encode($grpName) ?> (<?= $grpCount ?>)
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="rak-grid-scroll">
                    <div class="rak-grid" id="rak-chip-grid">
                        <?php foreach ($listRak as $rak): ?>
                            <?php $isActiveRak = ($activeLocFilter !== '' && strcasecmp($activeLocFilter, $rak) === 0); ?>
                            <div class="rak-chip<?= $isActiveRak ? ' active' : '' ?>"
                                 data-rak="<?= Html::encode($rak) ?>"
                                 data-group="<?= Html::encode($rakGroupMap[$rak]) ?>"
                                 title="Klik untuk filter tabel berdasarkan rak <?= Html::encode($rak) ?>">
                                <i class="fa fa-archive"></i>
                                <span><?= Html::encode($rak) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="rak-empty-msg" class="text-center text-muted" style="display: none; padding: 16px; font-size: 12px;">
                        Tidak ada rak yang cocok dengan pencarian.
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'id' => 'StokOpnameGdJadiGrid',
        'resizableColumns' => false,
        'responsiveWrap' => false,
        'pjax' => true,
        'showPageSummary' => true,
        'toolbar' => [
            '{toggleData}',
            '{export}'
        ],
        'panel' => [
            'type' => 'primary',
            'heading' => '<h3 class="panel-title"><i class="fa fa-list"></i> Data Stok Opname Gudang Jadi</h3>',
            'before' => implode(' ', $panelButtons),
            'after' => false,
        ],
        'columns' => array_merge($gridColumns, [
            [
                'attribute' => 'id_trn_gudang_jadi',
                'label' => 'ID Gudang Jadi',
                'format' => 'raw',
                'value' => function($model) {
                    if ($model->id_trn_gudang_jadi) {
                        return Html::a('<span class="label label-info">#' . $model->id_trn_gudang_jadi . '</span>', ['/trn-gudang-jadi/view', 'id' => $model->id_trn_gudang_jadi], [
                            'title' => 'Lihat Stok Gudang Jadi',
                            'target' => '_blank',
                            'data-pjax' => '0',
                        ]);
                    }
                    return '<span class="label label-default">Kosong</span> ' .
                        Html::a('<i class="fa fa-plus"></i> Buat Stock', ['create-stock', 'id' => $model->id], [
                            'class' => 'btn btn-xs btn-success',
                            'data-confirm' => 'Buat dan sinkronkan stock gudang jadi untuk item opname #' . $model->id . ' ini?',
                            'title' => 'Buat & Hubungkan ke Stock Gudang Jadi',
                            'data-pjax' => '0',
                        ]);
                }
            ],
            'opname_code',
            'qr_code',
            [
                'attribute' => 'woNo',
                'label' => 'No. WO',
                'value' => function($model) {
                    return $model->woNo;
                }
            ],
            [
                'attribute' => 'scNo',
                'label' => 'No. SC',
                'value' => function($model) {
                    return $model->scNo;
                }
            ],
            [
                'attribute' => 'marketingName',
                'label' => 'Marketing',
                'value' => function($model) {
                    return $model->marketingName;
                }
            ],
            [
                'attribute' => 'customerName',
                'label' => 'Buyer',
                'value' => function($model) {
                    return $model->customerName;
                }
            ],
            [
                'attribute' => 'motif',
                'label' => 'Motif / Kain',
                'value' => function($model) {
                    return $model->motif;
                }
            ],
            [
                'attribute' => 'article',
                'label' => 'Article',
                'value' => function($model) {
                    /* @var $model TrnGudangJadiOpnamePcs */
                    return $model->artikel;
                }
            ],
            [
                'attribute' => 'jenis_proses',
                'label' => 'Jenis Proses',
                'value' => function($model) {
                    /* @var $model TrnGudangJadiOpnamePcs */
                    return $model->jenisProsesName;
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => [
                        \common\models\ar\TrnScGreige::PROCESS_DYEING => 'Dyeing',
                        \common\models\ar\TrnScGreige::PROCESS_PRINTING => 'Printing',
                    ],
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ],
            ],
            [
                'attribute' => 'color',
                'label' => 'Color / Warna',
                'value' => function($model) {
                    return $model->color;
                }
            ],
            [
                'attribute' => 'qty',
                'value' => function($model) {
                    return Yii::$app->formatter->asDecimal($model->qty);
                },
                'pageSummary' => true,
                'pageSummaryFunc' => GridView::F_SUM,
            ],
            [
                'attribute' => 'unit',
                'label' => 'Satuan',
                'value' => function($model) {
                    return $model->unitName;
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => MstGreigeGroup::unitOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ],
            ],
            [
                'attribute' => 'grade',
                'value' => function($model) {
                    return $model->gradeName;
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnStockGreige::gradeOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ],
            ],
            'locs_code',
            [
                'attribute' => 'status',
                'label' => 'Status Opname',
                'value' => function($model) {
                    if ($model->status === TrnGudangJadiOpnamePcs::STATUS_VERIFIED) {
                        return '<span class="label label-success"><i class="fa fa-check"></i> ' . Html::encode($model->statusName) . '</span>';
                    } elseif ($model->status === TrnGudangJadiOpnamePcs::STATUS_OUT) {
                        return '<span class="label label-danger"><i class="fa fa-times-circle"></i> ' . Html::encode($model->statusName) . '</span>';
                    }
                    return '<span class="label label-warning"><i class="fa fa-cubes"></i> ' . Html::encode($model->statusName) . '</span>';
                },
                'format' => 'raw',
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnGudangJadiOpnamePcs::statusOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ],
            ],
            [
                'contentOptions' => ['style' => 'white-space: nowrap;'],
                'attribute' => 'status_stock',
                'label' => 'Status Stock',
                'format' => 'raw',
                'value' => function($model) {
                    /* @var $model TrnGudangJadiOpnamePcs */
                    if (!$model->id_trn_gudang_jadi || !$model->gudangJadi) {
                        return '<span class="text-muted">-</span>';
                    }
                    $status = $model->gudangJadi->status;
                    $statusOptions = TrnGudangJadi::statusOptions();
                    $statusName = isset($statusOptions[$status]) ? $statusOptions[$status] : 'Unknown';

                    switch ($status) {
                        case TrnGudangJadi::STATUS_STOCK:
                            return '<span class="label label-success"><i class="fa fa-cubes"></i> ' . Html::encode($statusName) . '</span>';
                        case TrnGudangJadi::STATUS_OUT:
                            return '<span class="label label-danger"><i class="fa fa-times-circle"></i> ' . Html::encode($statusName) . '</span>';
                        case TrnGudangJadi::STATUS_SIAP_KIRIM:
                            return '<span class="label label-primary"><i class="fa fa-truck"></i> ' . Html::encode($statusName) . '</span>';
                        case TrnGudangJadi::STATUS_SURAT_JALAN:
                            return '<span class="label label-info"><i class="fa fa-file-text-o"></i> ' . Html::encode($statusName) . '</span>';
                        case TrnGudangJadi::STATUS_MUTASI_EF:
                        case TrnGudangJadi::STATUS_PINDAH_GUDANG:
                        case TrnGudangJadi::STATUS_MUTASI_PROCESSING:
                            return '<span class="label label-warning"><i class="fa fa-exchange"></i> ' . Html::encode($statusName) . '</span>';
                        default:
                            return '<span class="label label-default">' . Html::encode($statusName) . '</span>';
                    }
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnGudangJadi::statusOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ],
            ],
            [
                'attribute' => 'dateRange',
                'label' => 'Tgl. Opname',
                'value' => 'created_at',
                'format' => 'datetime',
                'filterType' => GridView::FILTER_DATE_RANGE,
                'filterWidgetOptions' => [
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'locale' => [
                            'format' => 'Y-m-d',
                            'separator' => ' to ',
                        ]
                    ]
                ]
            ],

            [
                'class' => 'kartik\grid\ActionColumn',
                'template' => '{view} {create-stock} {delete}',
                'buttons' => [
                    'view' => function($url, $model, $key) {
                        if (!Helper::checkRoute('view')) {
                            return '';
                        }
                        return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', ['view', 'id' => $model->id], [
                            'title' => 'Detail Stok Opname Pcs',
                            'class' => 'btn btn-xs btn-default',
                        ]);
                    },
                    'create-stock' => function($url, $model, $key) {
                        if (!$model->id_trn_gudang_jadi && Helper::checkRoute('create-stock')) {
                            return Html::a('<span class="glyphicon glyphicon-plus"></span>', ['create-stock', 'id' => $model->id], [
                                'title' => 'Buat & Hubungkan ke Stock Gudang Jadi',
                                'class' => 'btn btn-xs btn-success',
                                'data-confirm' => 'Buat stock gudang jadi untuk item opname #' . $model->id . ' ini?',
                                'data-pjax' => '0',
                            ]);
                        }
                        return '';
                    },
                    'delete' => function($url, $model, $key) {
                        if (!Helper::checkRoute('delete')) {
                            return '';
                        }
                        return Html::a('<span class="glyphicon glyphicon-trash"></span>', ['delete', 'id' => $model->id], [
                            'title' => 'Hapus Stok Opname Pcs',
                            'class' => 'btn btn-xs btn-danger',
                            'data-confirm' => 'Apakah Anda yakin ingin menghapus data stok opname #' . $model->id . ' (' . $model->qr_code . ') ini?',
                            'data-method' => 'post',
                        ]);
                    },
                ]
            ]
        ]),
    ]); ?>
</div>

<?php if ($canMove): ?>
<!-- Modal Move Location -->
<div class="modal fade" id="modal-move-location" tabindex="-1" role="dialog" aria-labelledby="modalMoveLocationLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-yellow">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalMoveLocationLabel"><i class="fa fa-arrows"></i> Pindahkan Lokasi Barang</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    Jumlah item terpilih: <strong><span id="count-selected-items">0</span> item</strong>
                </div>
                <div class="form-group">
                    <label class="control-label" for="target-locs-code">Pilih Lokasi Tujuan: <span class="text-danger">*</span></label>
                    <select id="target-locs-code" name="target_locs_code" class="form-control" style="width: 100%;">
                        <option value="">-- Pilih Lokasi Tujuan --</option>
                        <?php foreach (MstSubLocation::optionList() as $locCode => $locDesc): ?>
                            <option value="<?= Html::encode($locCode) ?>"><?= Html::encode($locDesc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-warning" id="btn-submit-move-location" onclick="submitMoveLocation(event);"><i class="fa fa-check"></i> Simpan Perpindahan</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$moveLocationUrl = Url::to(['move-location']);
$deleteBatchUrl = Url::to(['delete-batch']);
$syncColorUrl = Url::to(['sync-color']);
$js = <<<JS
window.getSelectedOpnameIds = function() {
    var ids = [];
    $('input[name="selection[]"]:checked').each(function() {
        var v = $(this).val();
        if (v) {
            ids.push(v);
        }
    });
    return ids;
};

window.syncMoveButtonBadge = function() {
    var ids = window.getSelectedOpnameIds();
    var count = ids.length;
    var \$badgeMove = $('#badge-move-count');
    var \$badgeDelete = $('#badge-delete-count');
    var \$badgeColor = $('#badge-color-count');
    
    if (count > 0) {
        \$badgeMove.text(count).show();
        \$badgeDelete.text(count).show();
        \$badgeColor.text(count).show();
    } else {
        \$badgeMove.text('0').hide();
        \$badgeDelete.text('0').hide();
        \$badgeColor.text('0').hide();
    }
};

window.openModalMoveLocation = function(e) {
    if (e) e.preventDefault();
    var ids = window.getSelectedOpnameIds();

    if (ids.length === 0) {
        alert('Harap pilih / centang minimal 1 data terlebih dahulu pada kotak pilihan tabel.');
        return false;
    }

    $('#count-selected-items').text(ids.length);
    $('#target-locs-code').val('');
    if ($.fn.select2) {
        $('#target-locs-code').select2({
            dropdownParent: $('#modal-move-location'),
            width: '100%'
        });
    }
    $('#modal-move-location').modal('show');
    return false;
};

window.submitMoveLocation = function(e) {
    if (e) e.preventDefault();
    var ids = window.getSelectedOpnameIds();
    if (ids.length === 0) {
        alert('Tidak ada data yang dipilih.');
        $('#modal-move-location').modal('hide');
        window.syncMoveButtonBadge();
        return false;
    }

    var targetLoc = $('#target-locs-code').val();
    if (!targetLoc) {
        alert('Harap pilih lokasi tujuan terlebih dahulu.');
        return false;
    }

    if (!confirm('Apakah Anda yakin ingin memindahkan ' + ids.length + ' item ke lokasi "' + targetLoc + '"?')) {
        return false;
    }

    var \$btn = $('#btn-submit-move-location');
    var oldText = \$btn.html();
    \$btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

    $.ajax({
        url: '{$moveLocationUrl}',
        type: 'POST',
        dataType: 'json',
        data: {
            ids: ids,
            target_locs_code: targetLoc
        },
        success: function(res) {
            if (res.success) {
                $('#modal-move-location').modal('hide');
                alert(res.message);
                $.pjax.reload({container: '#StokOpnameGdJadiGrid-pjax'});
            } else {
                alert(res.message || 'Gagal memindahkan lokasi.');
            }
        },
        error: function(xhr, status, error) {
            alert('Terjadi kesalahan pada server: ' + (xhr.responseText || error));
        },
        complete: function() {
            \$btn.prop('disabled', false).html(oldText);
            setTimeout(window.syncMoveButtonBadge, 300);
        }
    });
    return false;
};

window.submitDeleteBatch = function(e) {
    if (e) e.preventDefault();
    var ids = window.getSelectedOpnameIds();
    if (ids.length === 0) {
        alert('Harap pilih / centang minimal 1 data terlebih dahulu pada kotak pilihan tabel.');
        return false;
    }

    if (!confirm('Apakah Anda yakin ingin menghapus ' + ids.length + ' data terpilih yang berstatus Stock?')) {
        return false;
    }

    var \$btn = $('#btn-delete-batch');
    var oldText = \$btn.html();
    \$btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menghapus...');

    $.ajax({
        url: '{$deleteBatchUrl}',
        type: 'POST',
        dataType: 'json',
        data: {
            ids: ids
        },
        success: function(res) {
            if (res.success) {
                alert(res.message);
                $.pjax.reload({container: '#StokOpnameGdJadiGrid-pjax'});
            } else {
                alert(res.message || 'Gagal menghapus data.');
            }
        },
        error: function(xhr, status, error) {
            alert('Terjadi kesalahan pada server: ' + (xhr.responseText || error));
        },
        complete: function() {
            \$btn.prop('disabled', false).html(oldText);
            setTimeout(window.syncMoveButtonBadge, 300);
        }
    });
    return false;
};

window.submitSyncColor = function(e) {
    if (e) e.preventDefault();
    var ids = window.getSelectedOpnameIds();
    if (ids.length === 0) {
        alert('Harap pilih / centang minimal 1 data terlebih dahulu pada kotak pilihan tabel.');
        return false;
    }

    if (!confirm('Apakah Anda yakin ingin menyinkronkan Warna / Color untuk ' + ids.length + ' item terpilih ke Stok Gudang Jadi?')) {
        return false;
    }

    var \$btn = $('#btn-sync-color');
    var oldText = \$btn.html();
    \$btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyinkronkan...');

    $.ajax({
        url: '{$syncColorUrl}',
        type: 'POST',
        dataType: 'json',
        data: {
            ids: ids
        },
        success: function(res) {
            if (res.success) {
                alert(res.message);
                $.pjax.reload({container: '#StokOpnameGdJadiGrid-pjax'});
            } else {
                alert(res.message || 'Gagal menyinkronkan warna.');
            }
        },
        error: function(xhr, status, error) {
            alert('Terjadi kesalahan pada server: ' + (xhr.responseText || error));
        },
        complete: function() {
            \$btn.prop('disabled', false).html(oldText);
            setTimeout(window.syncMoveButtonBadge, 300);
        }
    });
    return false;
};

$(document).on('change', 'input[name="selection[]"], input[name="selection_all"], .select-on-check-all, .kv-all-select', function() {
    setTimeout(window.syncMoveButtonBadge, 50);
});

$(document).on('pjax:success pjax:complete pjax:end', function() {
    setTimeout(window.syncMoveButtonBadge, 50);
});

$(document).on('click', '#btn-move-location', function(e) {
    window.openModalMoveLocation(e);
});

$(document).on('click', '#btn-delete-batch', function(e) {
    window.submitDeleteBatch(e);
});

$(document).on('click', '#btn-sync-color', function(e) {
    window.submitSyncColor(e);
});

window.syncMoveButtonBadge();

var currentRakGroup = 'ALL';
function filterRakChips() {
    var term = ($('#rak-quick-search').val() || '').toLowerCase().trim();
    var visible = 0;
    $('#rak-chip-grid .rak-chip').each(function() {
        var \$chip = $(this);
        var rakName = String(\$chip.data('rak') || '').toLowerCase();
        var grp = String(\$chip.data('group') || '');
        var matchGroup = (currentRakGroup === 'ALL' || grp === currentRakGroup);
        var matchTerm = (term === '' || rakName.indexOf(term) !== -1);
        if (matchGroup && matchTerm) {
            \$chip.show();
            visible++;
        } else {
            \$chip.hide();
        }
    });
    $('#rak-empty-msg').toggle(visible === 0);
    $('#rak-visible-count').text(visible + ' Rak');
}

$(document).on('input', '#rak-quick-search', filterRakChips);
$(document).on('click', '.rak-group-btn', function() {
    $('.rak-group-btn').removeClass('active');
    $(this).addClass('active');
    currentRakGroup = String($(this).data('group') || 'ALL');
    filterRakChips();
});
$(document).on('click', '#rak-chip-grid .rak-chip', function() {
    var \$chip = $(this);
    var rak = String(\$chip.data('rak') || '');
    var \$locInput = $('input[name="TrnGudangJadiOpnamePcsSearch[locs_code]"]');
    if (\$locInput.length) {
        var newVal = \$chip.hasClass('active') ? '' : rak;
        $('#rak-chip-grid .rak-chip').removeClass('active');
        if (newVal !== '') {
            \$chip.addClass('active');
        }
        \$locInput.val(newVal).trigger('change');
    }
});
JS;
$this->registerJs($js, \yii\web\View::POS_END);
?>

