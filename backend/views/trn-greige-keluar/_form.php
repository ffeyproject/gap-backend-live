<?php

use backend\modules\user\models\User;
use common\models\ar\TrnStockGreige;
use common\models\ar\TrnGreigeKeluar;
use kartik\grid\GridView;
use kartik\widgets\Select2;
use yii\helpers\Html;
use kartik\widgets\ActiveForm;
use yii\web\View;
use yii\web\JsExpression;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\ar\TrnGreigeKeluar */
/* @var $form ActiveForm */
/* @var $searchModel common\models\ar\TrnStockGreigeSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $modelsItem \common\models\ar\TrnGreigeKeluarItem[] */

\backend\assets\DataTablesAsset::register($this);

$keluarItems = [];
if (!$model->isNewRecord) {
    foreach ($modelsItem as $modelItem) {
        $modelStock = $modelItem->stockGreige;

        $keluarItems[] = [
            'id' => $modelStock->id,
            'nama_greige' => $modelStock->greige->nama_kain,
            'grade' => $modelStock->grade,
            'grade_name' => $modelStock::gradeOptions()[$modelStock->grade],
            'qty' => $modelStock->panjang_m,
            'qty_fmt' => Yii::$app->formatter->asDecimal($modelStock->panjang_m),
            'lot_lusi' => $modelStock->lot_lusi,
            'lot_pakan' => $modelStock->lot_pakan,
            'asal_greige' => $modelStock->asal_greige,
            'asal_greige_name' => $modelStock::asalGreigeOptions()[$modelStock->asal_greige],
        ];
    }
}
?>

<div class="trn-greige-keluar-form">

    <?php $form = ActiveForm::begin(['id' => 'GreigeKeluarForm']); ?>

    <div class="row">
        <div class="col-md-6">
            <div class="box">
                <div class="box-body">

                    <?= $form->field($model, 'jenis')->widget(Select2::classname(), [
                        'data' => TrnGreigeKeluar::jenisOptions(),
                        'options' => ['placeholder' => 'Pilih ...', 'id' => 'trngreigekeluar-jenis'],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                    ]) ?>

                    <div id="field-wo-container" style="<?= $model->jenis == TrnGreigeKeluar::JENIS_INTERNAL ? '' : 'display: none;' ?>">
                        <?php
                        $wo = ($model->wo_id !== null && $model->wo) ? $model->wo->no : '';
                        echo $form->field($model, 'wo_id')->widget(Select2::class, [
                            'initValueText' => $wo, // set the initial display text
                            'options' => ['placeholder' => 'Cari WO...', 'id' => 'select-wo'],
                            'pluginOptions' => [
                                'allowClear' => true,
                                'minimumInputLength' => 3,
                                'language' => [
                                    'errorLoading' => new JsExpression("function () { return 'Waiting for results...'; }"),
                                ],
                                'ajax' => [
                                    'url' => Url::to(['ajax/lookup-wo-all']),
                                    'dataType' => 'json',
                                    'data' => new JsExpression('function(params) { return {q:params.term}; }')
                                ],
                                'escapeMarkup' => new JsExpression('function (markup) { return markup; }'),
                                'templateResult' => new JsExpression('function(wo) { return wo.text; }'),
                                'templateSelection' => new JsExpression('function (wo) { return wo.text; }'),
                            ],
                        ])->label('Nomor Referensi (Nomor WO)');
                        ?>
                    </div>

                    <div id="field-no-referensi-container" style="<?= $model->jenis == TrnGreigeKeluar::JENIS_INTERNAL ? 'display: none;' : '' ?>">
                        <?php
                        $refLabel = 'Nomor Referensi';
                        if ($model->jenis == TrnGreigeKeluar::JENIS_MAKLOON) {
                            $refLabel = 'Nomor Surat Jalan';
                        }
                        echo $form->field($model, 'no_referensi')->textInput([
                            'maxlength' => true,
                            'id' => 'trngreigekeluar-no_referensi',
                        ])->label($refLabel);
                        ?>
                    </div>

                    <?= $form->field($model, 'destinasi')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'approved_by')->widget(Select2::classname(), [
                        'options' => ['placeholder' => 'Pilih ...'],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                        'data' => User::getUsersByRoles(),
                    ])->label('Diperintahkan Oleh') ?>

                    <?= $form->field($model, 'note')->textarea(['rows' => 6]) ?>

                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Items</h3>
                    <div class="box-tools pull-right">
                        <span class="label label-info" id="items-total-roll" style="font-size: 12px; margin-right: 4px;">0 Roll</span>
                        <span class="label label-success" id="items-total-qty" style="font-size: 12px; margin-right: 6px;">0.00 M</span>
                        <button type="button" id="btn-clear-items" class="btn btn-xs btn-danger" title="Hapus semua item terpilih"><i class="fa fa-trash"></i> Hapus Semua</button>
                    </div>
                </div>
                <div class="box-body">
                    <table id="ItemsTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Greige</th>
                                <th>Grade</th>
                                <th>Qty</th>
                                <th>Lot Lusi</th>
                                <th>Lot Pakan</th>
                                <th>Asal Greige</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'id' => 'StockGreigeGrid',

        // ✅ BARIS KUNING JIKA STOCK SUDAH ADA DI STOCK OPNAME
        'rowOptions' => function ($model) {
            /* @var $model \common\models\ar\TrnStockGreige */
            return $model->isDuplicated
                ? ['style' => 'background-color:#fff3cd;']
                : [];
        },

        'responsiveWrap' => false,
        'pjax' => true,

        // ✅ MUNCUL TOMBOL "SEMUA" DAN EXPORT (seperti gambar)
        'toolbar' => [
            '{toggleData}',
            '{export}',
        ],

        'toggleDataContainer' => ['class' => 'btn-group mr-2'],
        'toggleDataOptions' => [
            'all' => [
                'label' => 'Semua',
                'class' => 'btn btn-default',
            ],
            'page' => [
                'label' => 'Halaman',
                'class' => 'btn btn-default',
            ],
        ],

        'panel' => [
            'type' => 'default',
            'heading' => 'Stocks <small class="text-muted">(Tips: Tahan Shift + Klik ceklis untuk memilih banyak baris sekaligus)</small>',
            'before' => Html::a('<i class="glyphicon glyphicon-refresh"></i>', ['create'], ['class' => 'btn btn-default', 'title' => 'Reset'])
                . ' ' . Html::button('<i class="glyphicon glyphicon-plus"></i> Tambahkan yang Diceklis (<span id="checked-roll-count">0</span>)', [
                    'type' => 'button',
                    'id' => 'btn-add-checked',
                    'class' => 'btn btn-primary',
                ])
                . ' ' . Html::button('<i class="glyphicon glyphicon-ok-circle"></i> Tambah Semua di Halaman Ini', [
                    'type' => 'button',
                    'id' => 'btn-add-all-page',
                    'class' => 'btn btn-info',
                ]),
            'after' => false,
        ],

        'showPageSummary' => true,

        'columns' => [
            [
                'class' => 'kartik\grid\CheckboxColumn',
                'checkboxOptions' => function ($model) {
                    /* @var $model TrnStockGreige */
                    $data = [
                        'id' => $model->id,
                        'nama_greige' => $model->greige ? $model->greige->nama_kain : '-',
                        'grade' => $model->grade,
                        'grade_name' => $model::gradeOptions()[$model->grade] ?? '-',
                        'qty' => $model->panjang_m,
                        'qty_fmt' => Yii::$app->formatter->asDecimal($model->panjang_m),
                        'lot_lusi' => $model->lot_lusi,
                        'lot_pakan' => $model->lot_pakan,
                        'asal_greige' => $model->asal_greige,
                        'asal_greige_name' => $model::asalGreigeOptions()[$model->asal_greige] ?? '-',
                    ];
                    return [
                        'class' => 'stock-check-item',
                        'data-item' => \yii\helpers\Json::encode($data),
                    ];
                },
            ],
            [
                'class' => 'kartik\grid\ActionColumn',
                'template' => '{view}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        /* @var $model TrnStockGreige */
                        $data = [
                            'id' => $model->id,
                            'nama_greige' => $model->greige->nama_kain,
                            'grade' => $model->grade,
                            'grade_name' => $model::gradeOptions()[$model->grade],
                            'qty' => $model->panjang_m,
                            'qty_fmt' => Yii::$app->formatter->asDecimal($model->panjang_m),
                            'lot_lusi' => $model->lot_lusi,
                            'lot_pakan' => $model->lot_pakan,
                            'asal_greige' => $model->asal_greige,
                            'asal_greige_name' => $model::asalGreigeOptions()[$model->asal_greige],
                        ];

                        $dataStr = \yii\helpers\Json::encode($data);

                        return Html::a(
                            '<span class="glyphicon glyphicon-plus-sign" aria-hidden="true"></span>',
                            '#',
                            ['onclick' => "addItem(event, {$dataStr})"]
                        );
                    },
                ],
            ],

            'id',
            [
                'attribute' => 'dateRange',
                'label' => 'TANGGAL',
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
            'no_document',
            'no_lapak',
            [
                'attribute' => 'status_tsd',
                'value' => function ($data) {
                    /* @var $data TrnStockGreige */
                    return $data::tsdOptions()[$data->status_tsd];
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnStockGreige::tsdOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ],
            ],
            [
                'label' => 'Greige',
                'attribute' => 'greigeNamaKain',
                'value' => 'greige.nama_kain',
            ],
            [
                'attribute' => 'grade',
                'value' => function ($data) {
                    /* @var $data TrnStockGreige */
                    return $data::gradeOptions()[$data->grade];
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnStockGreige::gradeOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ],
            ],
            'lot_lusi',
            'lot_pakan',
            'no_set_lusi',
            [
                'attribute' => 'panjang_m',
                'format' => 'decimal',
                'pageSummary' => true,
            ],
            [
                'label' => 'Status',
                'value' => function ($data) {
                    /* @var $data TrnStockGreige */
                    return $data::statusOptions()[$data->status];
                },
            ],
            [
                'attribute' => 'asal_greige',
                'value' => function ($data) {
                    /* @var $data TrnStockGreige */
                    return $data::asalGreigeOptions()[$data->asal_greige];
                },
                'filterType' => GridView::FILTER_SELECT2,
                'filterWidgetOptions' => [
                    'data' => TrnStockGreige::asalGreigeOptions(),
                    'options' => ['placeholder' => '...'],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ],
            ],
            'is_pemotongan:boolean',
            'is_hasil_mix:boolean',
        ],
    ]); ?>

</div>

<?php
$this->registerJsVar('keluarItems', $keluarItems);
$this->registerJs($this->render('js/form.js'), View::POS_END);
?>