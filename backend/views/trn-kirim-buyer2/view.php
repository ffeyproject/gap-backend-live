<?php

use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadi;
use common\models\ar\TrnKirimBuyer;
use common\models\ar\TrnKirimBuyerItem;
use kartik\dialog\Dialog;
use kartik\grid\GridView;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\ar\TrnKirimBuyerHeader */
/* @var $providerStock \yii\data\ActiveDataProvider */
/* @var $dataProviderKirimBuyer \yii\data\ActiveDataProvider */
/* @var $siapKirimBy string */
/* @var $preparerOptions array */

$this->title = 'Pengiriman 2 #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Pengiriman 2 (Bebas)', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

echo Dialog::widget(['overrideYiiConfirm' => true]);

$formatter = Yii::$app->formatter;
?>
<div class="trn-kirim-buyer2-view">
    <p>
        <?php if ($model->status == $model::STATUS_DRAFT): ?>
            <?= Html::a('Ubah', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>

            <?= Html::a('Hapus', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'post',
                ],
            ]) ?>
            <?= Html::a('Posting', ['posting', 'id' => $model->id], [
                'class' => 'btn btn-warning',
                'data' => [
                    'confirm' => 'Anda yakin akan memposting pengiriman ini?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php elseif ($model->status == $model::STATUS_POSTED): ?>
            <?= Html::a('<i class="fa fa-undo"></i> Unposting', ['unposting', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => 'Anda yakin akan membatalkan posting (Unpost) untuk pengiriman ini? Stok akan dikembalikan ke status surat jalan.',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>

        <?= Html::a('Buat Baru', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <div class="box">
        <div class="box-body">
            <div class="row">
                <div class="col-md-6">
                    <?= DetailView::widget([
                        'model' => $model,
                        'attributes' => [
                            'id',
                            [
                                'label' => 'Customer (Master)',
                                'value' => $model->customer ? $model->customer->name : '-'
                            ],
                            'date:date',
                            'no_urut',
                            'no',
                            'pengirim',
                            'penerima',
                            'kepala_gudang',
                            [
                                'attribute' => 'status',
                                'value' => $model::statusOptions()[$model->status]
                            ],
                            'plat_nomor',
                            'is_export:boolean',
                            'is_resmi:boolean'
                        ],
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= DetailView::widget([
                        'model' => $model,
                        'attributes' => [
                            'nama_buyer',
                            'alamat_buyer',
                            'created_at:datetime',
                            'created_by',
                            'updated_at:datetime',
                            'updated_by',
                            'note:ntext',
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?php if ($model->status == $model::STATUS_DRAFT): ?>
                <div class="box box-info" style="margin-bottom: 10px;">
                    <div class="box-body" style="padding: 10px;">
                        <div class="row">
                            <div class="col-md-7">
                                <label style="font-size: 12px;">Scan QR Code / ID Stock (Langsung Masuk Draft)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="scan-qr-input" class="form-control" placeholder="Scan QR atau ketik ID Stock lalu Enter...">
                                    <span class="input-group-btn">
                                        <button type="button" id="btn-scan-qr" class="btn btn-info"><i class="fa fa-qrcode"></i> Scan</button>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label style="font-size: 12px;">Filter Disiapkan Oleh</label>
                                <?= Html::dropDownList('siap_kirim_by', $siapKirimBy, $preparerOptions, [
                                    'id' => 'filter-siap-kirim-by',
                                    'class' => 'form-control input-sm',
                                    'prompt' => '-- Semua User --',
                                ]) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?= GridView::widget([
                'dataProvider' => $providerStock,
                'id' => 'GdJadiGrid',
                'resizableColumns' => false,
                'responsiveWrap' => false,
                'toolbar' => false,
                'panel' => [
                    'type' => 'default',
                    'heading' => '<h3 class="panel-title">Stok Siap Kirim (Pengiriman 2 — Lintas Buyer)</h3>',
                    'before' => false,
                    'after' => Html::a('Ambil', ['ambil', 'id' => $model->id], [
                        'class' => 'btn btn-info',
                        'onclick' => 'ambil(event);',
                        'title' => 'Ambil'
                    ]),
                    'footer' => false
                ],
                'columns' => [
                    ['class' => 'kartik\grid\SerialColumn'],
                    [
                        'class' => 'kartik\grid\ActionColumn',
                        'template' => '{view}',
                        'buttons' => [
                            'view' => function ($url, $model, $key) {
                                /* @var $model TrnGudangJadi */
                                return Html::a('<span class="glyphicon glyphicon-eye-open" aria-hidden="true"></span>', ['/trn-gudang-jadi/view', 'id' => $model->id], ['title' => 'Detail Stock', 'target' => '_blank']);
                            },
                        ]
                    ],
                    [
                        'class' => 'kartik\grid\CheckboxColumn',
                    ],
                    [
                        'attribute' => 'id',
                        'label' => 'ID Stock',
                    ],
                    [
                        'label' => 'Buyer',
                        'value' => function ($data) {
                            /* @var $data TrnGudangJadi */
                            return ($data->wo && $data->wo->sc && $data->wo->sc->cust) ? $data->wo->sc->cust->name : '-';
                        }
                    ],
                    [
                        'label' => 'Nomor WO',
                        'value' => function ($data) {
                            /* @var $data TrnGudangJadi */
                            return $data->wo ? $data->wo->no : '-';
                        }
                    ],
                    [
                        'label' => 'Color',
                        'value' => 'color',
                    ],
                    [
                        'label' => 'Disiapkan Oleh',
                        'value' => function ($data) {
                            /* @var $data TrnGudangJadi */
                            return $data->siapKirimByName;
                        }
                    ],
                    'qty:decimal',
                    [
                        'attribute' => 'unit',
                        'value' => function ($data) {
                            /* @var $data TrnGudangJadi */
                            return MstGreigeGroup::unitOptions()[$data->unit] ?? '-';
                        },
                    ],
                ],
            ]); ?>
        </div>

        <div class="col-md-6">
            <?php
            $kirimBuyerGroups = [];
            foreach ($dataProviderKirimBuyer->models as $kb) {
                /* @var $kb TrnKirimBuyer */
                $groupKey = $kb->wo_id ?: ('id_' . $kb->id);
                if (!isset($kirimBuyerGroups[$groupKey])) {
                    $kirimBuyerGroups[$groupKey] = [
                        'model' => $kb,
                        'kirimBuyerIds' => [$kb->id],
                    ];
                } else {
                    $kirimBuyerGroups[$groupKey]['kirimBuyerIds'][] = $kb->id;
                }
            }
            ?>
            <?php foreach ($kirimBuyerGroups as $group): ?>
                <?php
                /* @var $kirimBuyerModel TrnKirimBuyer */
                $kirimBuyerModel = $group['model'];
                $kirimBuyerIds = $group['kirimBuyerIds'];
                $itemQuery = TrnKirimBuyerItem::find()->where(['kirim_buyer_id' => $kirimBuyerIds]);
                $totalItemsCount = (clone $itemQuery)->count();
                ?>
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            WO: <?= ($kirimBuyerModel->wo ? $kirimBuyerModel->wo->no : '-') ?>
                            <?php if ($kirimBuyerModel->sc && $kirimBuyerModel->sc->cust): ?>
                                <small class="text-muted">(<?= Html::encode($kirimBuyerModel->sc->cust->name) ?>)</small>
                            <?php endif; ?>
                        </h3>
                        <div class="box-tools pull-right">
                            <span class="label label-primary"><?= $totalItemsCount ?></span>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <?= DetailView::widget([
                                    'model' => $kirimBuyerModel,
                                    'attributes' => [
                                        [
                                            'label' => 'NOMOR SC',
                                            'value' => $kirimBuyerModel->sc ? $kirimBuyerModel->sc->no : '-'
                                        ],
                                        [
                                            'label' => 'GREIGE',
                                            'value' => ($kirimBuyerModel->wo && $kirimBuyerModel->wo->greige) ? $kirimBuyerModel->wo->greige->nama_kain : '-'
                                        ],
                                        [
                                            'label' => 'ALIAS',
                                            'value' => $model->status === $model::STATUS_DRAFT ? $kirimBuyerModel->nama_kain_alias . ' ' .
                                                Html::a('<span class="glyphicon glyphicon-pencil" aria-hidden="true"></span>',
                                                    ['/trn-kirim-buyer/edit-alias', 'id' => $kirimBuyerModel->id],
                                                    ['onclick' => 'changeAlias(event);', 'title' => 'Ganti Alias']
                                                ) : $kirimBuyerModel->nama_kain_alias,
                                            'format' => 'raw'
                                        ],
                                        [
                                            'label' => 'Keterangan',
                                            'value' => $kirimBuyerModel->note . ' ' .
                                                Html::a('<span class="glyphicon glyphicon-pencil" aria-hidden="true"></span>',
                                                    ['/trn-kirim-buyer/edit-note', 'id' => $kirimBuyerModel->id],
                                                    ['onclick' => 'changeNote(event);', 'title' => 'Ganti Keterangan']
                                                ),
                                            'format' => 'raw'
                                        ],
                                    ],
                                ]) ?>
                            </div>
                            <div class="col-md-6">
                                <?= DetailView::widget([
                                    'model' => $kirimBuyerModel,
                                    'attributes' => [
                                        [
                                            'label' => 'NOMOR MO',
                                            'value' => $kirimBuyerModel->mo ? $kirimBuyerModel->mo->no : '-'
                                        ],
                                        [
                                            'label' => 'NOMOR WO',
                                            'value' => $kirimBuyerModel->wo ? $kirimBuyerModel->wo->no : '-'
                                        ],
                                        [
                                            'label' => 'UNIT',
                                            'value' => MstGreigeGroup::unitOptions()[$kirimBuyerModel->unit] ?? '-'
                                        ],
                                    ],
                                ]) ?>
                            </div>
                        </div>

                        <?php
                        $providerStockSiapKirim = new ActiveDataProvider([
                            'query' => $itemQuery,
                            'pagination' => false,
                            'sort' => false,
                        ]);

                        echo GridView::widget([
                            'dataProvider' => $providerStockSiapKirim,
                            'id' => 'SiapKirimGrid-' . $kirimBuyerModel->id,
                            'resizableColumns' => false,
                            'responsiveWrap' => false,
                            'toolbar' => false,
                            'panel' => [
                                'type' => 'default',
                                'before' => false,
                                'after' => Html::a('Kembalikan', ['kembalikan', 'id' => $model->id], [
                                    'class' => 'btn btn-danger',
                                    'onclick' => 'kembalikan(event);',
                                    'title' => 'Kembalikan',
                                    'data-grid-id' => 'SiapKirimGrid-' . $kirimBuyerModel->id,
                                ]) . ($model->is_export ? ' ' . Html::a('Input No. Bal', ['set-no-bal', 'id' => $model->id], [
                                    'class' => 'btn btn-primary',
                                    'onclick' => 'setNoBal(event);',
                                    'title' => 'Input No. Bal untuk item yang diceklis',
                                    'data-grid-id' => 'SiapKirimGrid-' . $kirimBuyerModel->id,
                                ]) . ' ' . Html::a('Hapus No. Bal', ['set-no-bal', 'id' => $model->id], [
                                    'class' => 'btn btn-warning',
                                    'onclick' => 'clearNoBal(event);',
                                    'title' => 'Hapus No. Bal untuk item yang diceklis',
                                    'data-grid-id' => 'SiapKirimGrid-' . $kirimBuyerModel->id,
                                ]) : ''),
                                'footer' => false
                            ],
                            'columns' => [
                                ['class' => 'kartik\grid\SerialColumn'],
                                ['class' => 'kartik\grid\CheckboxColumn'],
                                [
                                    'attribute' => 'stock_id',
                                    'label' => 'ID Stock',
                                ],
                                [
                                    'attribute' => 'no_bal',
                                    'label' => 'No. Bal',
                                    'visible' => (bool)$model->is_export,
                                    'value' => function ($data) {
                                        /* @var $data TrnKirimBuyerItem */
                                        return $data->no_bal ?: '-';
                                    }
                                ],
                                [
                                    'label' => 'Batch',
                                    'value' => function ($data) {
                                        /* @var $data TrnKirimBuyerItem */
                                        return $data->getBatchNo();
                                    }
                                ],
                                [
                                    'label' => 'No. Lot',
                                    'value' => function ($data) {
                                        /* @var $data TrnKirimBuyerItem */
                                        return $data->getLotNo();
                                    }
                                ],
                                'qty:decimal',
                                [
                                    'label' => 'Unit',
                                    'value' => function ($data) use ($kirimBuyerModel) {
                                        return MstGreigeGroup::unitOptions()[$kirimBuyerModel->unit] ?? '-';
                                    }
                                ],
                            ]
                        ]);
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    if (!empty($dataProviderKirimBuyer->models)) {
        echo '<div class="text-right" style="margin-bottom: 10px;">
            <span style="margin-right: 15px;">Ukuran Font Teks: <input type="number" id="SizeText" min="8" max="24" step="1" value="12" style="width: 55px; display: inline-block;"> px</span>
            <span>Ukuran Font Qty Piece: <input type="number" id="SizePieceText" min="10" max="40" step="1" value="18" style="width: 55px; display: inline-block;"> px</span>
        </div>';

        if ($model->is_export) {
            echo $this->render('@backend/views/trn-kirim-buyer-header/child/_sj_export', ['model' => $model, 'dataProviderKirimBuyer' => $dataProviderKirimBuyer, 'formatter' => $formatter]);
        } else {
            if ($model->is_resmi) {
                echo $this->render('@backend/views/trn-kirim-buyer-header/child/_sj_resmi', ['model' => $model, 'dataProviderKirimBuyer' => $dataProviderKirimBuyer, 'formatter' => $formatter]);
            } else {
                echo $this->render('@backend/views/trn-kirim-buyer-header/child/_sj_non_resmi', ['model' => $model, 'dataProviderKirimBuyer' => $dataProviderKirimBuyer, 'formatter' => $formatter]);
            }
        }

        echo $this->render('@backend/views/trn-kirim-buyer-header/child/_sj_packing_list', ['model' => $model, 'dataProviderKirimBuyer' => $dataProviderKirimBuyer, 'formatter' => $formatter]);
    }
    ?>
</div>

<?php
$JGForm = [
    '<form action="" class="formName">',
    '<div class="form-group">',
    '<label>Ubah Nama Kain Untuk Buyer:</label>',
    '<input type="text" class="JGudang form-control" maxlength="255">'
];
$JGForm[] = '<div class="err-block text-danger"></div></div></form>';
$inputNamaKain = implode(' ', $JGForm);
$scanUrl = Url::to(['scan-ambil', 'id' => $model->id]);
$viewBaseUrl = Url::to(['view', 'id' => $model->id]);

$js = <<<JS
var inputNamaKain = '{$inputNamaKain}';
$('#filter-siap-kirim-by').on('change', function() {
    var val = $(this).val();
    window.location.href = '{$viewBaseUrl}' + (val ? '&siap_kirim_by=' + encodeURIComponent(val) : '');
});
function submitScanQr() {
    var code = ($('#scan-qr-input').val() || '').trim();
    if (!code) return;
    $.post('{$scanUrl}', {code: code}, function(res) {
        if (res && res.success) {
            location.reload();
        } else {
            $.alert({title: 'Gagal', content: (res && res.message) ? res.message : 'Gagal scan item.'});
        }
    }, 'json').fail(function(xhr) {
        $.alert({title: 'Error', content: xhr.responseText || 'Terjadi kesalahan.'});
    });
}
$('#btn-scan-qr').on('click', submitScanQr);
$('#scan-qr-input').on('keypress', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        submitScanQr();
    }
});
JS;

$this->registerJs($js . $this->renderFile(Yii::getAlias('@backend/views/trn-kirim-buyer-header/js/view.js')), View::POS_END);
?>
