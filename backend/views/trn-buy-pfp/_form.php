<?php
use common\models\ar\MstGreige;
use common\models\ar\TrnBuyPfp;
use common\models\ar\TrnBuyPfpItem;
use common\widgets\dynamicform\DynamicFormWidget;
use kartik\widgets\Select2;
use yii\helpers\Html;
use kartik\widgets\ActiveForm;
use yii\helpers\Url;
use yii\web\JsExpression;
use yii\web\View;

/* @var $this yii\web\View */
/* @var $model TrnBuyPfp */
/* @var $modelsItem TrnBuyPfpItem*/
/* @var $form ActiveForm */
?>

<div class="trn-buy-pfp-form">

    <?php $form = ActiveForm::begin(['id'=>'dynamic-form']); ?>

    <div class="row">
        <div class="col-md-8">
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-8">
                            <?php
                            $ajaxUrl = Url::to(['ajax/lookup-greige']);
                            $greige = empty($model->greige_id) ? '' : MstGreige::findOne($model->greige_id)->nama_kain;
                            echo $form->field($model, 'greige_id')->widget(Select2::class, [
                                'initValueText' => $greige, // set the initial display text
                                'options' => ['placeholder' => 'Cari greige...'],
                                'pluginOptions' => [
                                    'allowClear' => true,
                                    'minimumInputLength' => 3,
                                    'language' => [
                                        'errorLoading' => new JsExpression("function () { return 'Waiting for results...'; }"),
                                    ],
                                    'ajax' => [
                                        'url' => $ajaxUrl,
                                        'dataType' => 'json',
                                        'data' => new JsExpression('function(params) { return {q:params.term}; }')
                                    ],
                                    'escapeMarkup' => new JsExpression('function (markup) { return markup; }'),
                                    'templateResult' => new JsExpression('function(greige) { return greige.text; }'),
                                    'templateSelection' => new JsExpression('function (greige) { return greige.text; }'),
                                ]
                            ]);?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'no_document')->textInput(['maxlength' => true]) ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <?= $form->field($model, 'jenis')->widget(Select2::class, [
                                'data' => $model::jenisOptions(),
                                'options' => ['placeholder' => 'Pilih ...'],
                                'pluginOptions' => [
                                    'allowClear' => true
                                ],
                            ]) ?>
                        </div>

                        <div class="col-md-4">
                            <?= $form->field($model, 'kategori')->widget(Select2::class, [
                                'data' => $model::kategoriOptions(),
                                'options' => ['placeholder' => 'Pilih kategori ...'],
                                'pluginOptions' => [
                                    'allowClear' => true
                                ],
                            ]) ?>
                        </div>

                        <div class="col-md-4"><?= $form->field($model, 'no_referensi')->textInput(['maxlength' => true]) ?></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6"><?= $form->field($model, 'vendor')->textInput(['maxlength' => true]) ?></div>

                        <div class="col-md-6"><?= $form->field($model, 'color')->textInput(['maxlength' => true]) ?></div>
                    </div>

                    <?= $form->field($model, 'note')->textarea(['rows' => 6]) ?>

                    <div class="form-group">
                        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
                    </div>
                </div>
            </div>

            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Calculator</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="number" step="any" class="form-control" id="inputYard" placeholder="Panjang Dalam Yard">
                                    <div class="input-group-addon">Yard</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <?=Html::button('Konveresi <span class="glyphicon glyphicon-transfer" aria-hidden="true"></span>', ['id'=>'BtnKonversi', 'class'=>'btn btn-success btn-flat btn-block'])?>
                        </div>

                        <div class="col-md-5">
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="inMeterRes" placeholder="Panjang Dalam Meter" disabled>
                                    <div class="input-group-addon">Meter</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <?php $itemLimit = 999; ?>
            <?php if ($model->isNewRecord): ?>
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Add Multiple Items</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-4">
                                <label for="qty-add-multiple">Qty (Meter)</label>
                                <input type="text" inputmode="decimal" id="qty-add-multiple" class="form-control">
                            </div>
                            <div class="col-xs-4">
                                <label for="pcs-add-multiple">Pcs</label>
                                <input type="text" inputmode="numeric" id="pcs-add-multiple" class="form-control">
                            </div>
                            <div class="col-xs-4">
                                <label class="invisible" aria-hidden="true">Add</label>
                                <?= Html::button('Add', [
                                    'class' => 'btn btn-success btn-flat btn-block',
                                    'id' => 'BtnAddMultiple',
                                    'data-item-limit' => $itemLimit,
                                ]) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Items</h3>
                </div>
                <div class="box-body">
                    <?php
                    DynamicFormWidget::begin([
                        'widgetContainer' => 'dynamicform_wrapper', // required: only alphanumeric characters plus "_" [A-Za-z0-9_]
                        'widgetBody' => '.container-items', // required: css class selector
                        'widgetItem' => '.item', // required: css class
                        'limit' => $itemLimit,
                        //'min' => 0, // 0 or 1 (default 1)
                        'insertButton' => '.add-item', // css class
                        'deleteButton' => '.remove-item', // css class
                        'model' => $modelsItem[0],
                        'formId' => 'dynamic-form',
                        'formFields' => [
                            'panjang_m',
                        ],
                    ]);
                    ?>

                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Qty</th>
                            <th><button type="button" class="pull-right add-item btn btn-success btn-xs"><i class="fa fa-plus"></i></button></th>
                        </tr>
                        </thead>
                        <tbody class="container-items">
                        <?php foreach ($modelsItem as $index => $modelItem): ?>
                            <tr class="item">
                                <?php
                                // necessary for update action.
                                if (!$modelItem->isNewRecord) {
                                    echo Html::activeHiddenInput($modelItem, "[{$index}]id");
                                }
                                ?>
                                <td><span class="panel-title-address"><?= ($index + 1) ?></span></td>
                                <td><?= $form->field($modelItem, "[{$index}]panjang_m")->textInput()->label(false) ?></td>
                                <td><button type="button" class="pull-right remove-item btn btn-danger btn-xs"><i class="fa fa-minus"></i></button></td>
                            </tr>
                        <?php endforeach;?>
                        </tbody>
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Qty</th>
                            <th><button type="button" class="pull-right add-item btn btn-success btn-xs"><i class="fa fa-plus"></i></button></th>
                        </tr>
                        </thead>
                    </table>

                    <?php DynamicFormWidget::end();?>
                </div>
            </div>
        </div>
    </div>

    <?php //echo $form->field($model, 'greige_group_id')->textInput(); ?>

    <?php //echo $form->field($model, 'status')->textInput(); ?>

    <?php //echo $form->field($model, 'date')->textInput(); ?>

    <?php //echo $form->field($model, 'created_at')->textInput(); ?>

    <?php //echo $form->field($model, 'created_by')->textInput();; ?>

    <?php //echo $form->field($model, 'updated_at')->textInput(); ?>

    <?php //echo $form->field($model, 'updated_by')->textInput(); ?>

    <?php //echo $form->field($model, 'approval_id')->textInput(['maxlength' => true]); ?>

    <?php //echo $form->field($model, 'approval_time')->textInput(); ?>

    <?php //echo $form->field($model, 'reject_note')->textarea(['rows' => 6]); ?>

    <?php ActiveForm::end(); ?>

</div>

<?php
$href = Url::to(['/ajax/converter-yard-to-meter']);
$yToM = Yii::$app->params['yardToMeter'];
$js = <<<JS
var hrefConvert = "{$href}"; 
var yToM = "{$yToM}";
JS;

$this->registerJs($js.$this->renderFile(__DIR__.'/js/form.js'), View::POS_END);
