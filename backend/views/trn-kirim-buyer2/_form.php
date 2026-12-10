<?php

use kartik\widgets\Select2;
use yii\helpers\Html;
use kartik\widgets\ActiveForm;
use yii\helpers\Url;
use yii\web\JsExpression;

/* @var $this yii\web\View */
/* @var $model common\models\ar\TrnKirimBuyerHeader */
/* @var $form ActiveForm */

$readonly = (!$model->isNewRecord && $model->status == 2);

if ($model->isNewRecord) {
    if (empty($model->pengirim) || empty($model->penerima) || empty($model->kepala_gudang)) {
        $lastRecord = \common\models\ar\TrnKirimBuyerHeader::find()->orderBy(['id' => SORT_DESC])->one();
        if ($lastRecord !== null) {
            if (empty($model->pengirim) && !empty($lastRecord->pengirim)) {
                $model->pengirim = trim($lastRecord->pengirim);
            }
            if (empty($model->penerima) && !empty($lastRecord->penerima)) {
                $model->penerima = trim($lastRecord->penerima);
            }
            if (empty($model->kepala_gudang) && !empty($lastRecord->kepala_gudang)) {
                $model->kepala_gudang = trim($lastRecord->kepala_gudang);
            }
        }
    }
}
?>

<div class="trn-kirim-buyer2-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="box">
        <div class="box-body">
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'date')->widget(\kartik\widgets\DatePicker::classname(), [
                        'options' => ['placeholder' => 'Pilih Tanggal ...'],
                        'readonly' => true,
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'yyyy-mm-dd',
                            'todayHighlight' => true,
                        ]
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?php
                    $ajaxUrl = Url::to(['/ajax/customer-search']);
                    $getLastKirimUrl = Url::to(['/ajax/get-customer-last-kirim']);
                    $namaBuyerId = Html::getInputId($model, 'nama_buyer');
                    $alamatBuyerId = Html::getInputId($model, 'alamat_buyer');
                    $isExportId = Html::getInputId($model, 'is_export');
                    $customer = empty($model->customer_id) || !$model->customer ? '' : $model->customer->name . ' (' . $model->customer->cust_no . ')';
                    echo $form->field($model, 'customer_id')->label('Customer Master (Opsional - hanya untuk kop SJ)')->widget(Select2::class, [
                        'initValueText' => $customer,
                        'options' => ['placeholder' => 'Opsional: cari customer untuk isi otomatis kop SJ ...'],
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
                        ],
                        'pluginEvents' => [
                            'select2:select' => new JsExpression('function(e) {
                                var customerId = e.params.data.id;
                                if (customerId) {
                                    var isExport = $("#' . $isExportId . '").is(":checked") ? 1 : 0;
                                    $.ajax({
                                        url: "' . $getLastKirimUrl . '",
                                        type: "GET",
                                        dataType: "json",
                                        data: {
                                            customerId: customerId,
                                            isExport: isExport
                                        },
                                        success: function(res) {
                                            if (res && res.success) {
                                                $("#' . $namaBuyerId . '").val(res.nama_buyer);
                                                $("#' . $alamatBuyerId . '").val(res.alamat_buyer);
                                            }
                                        }
                                    });
                                }
                            }'),
                        ],
                    ]);
                    ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6"><?= $form->field($model, 'nama_buyer')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'alamat_buyer')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
            </div>

            <div class="row">
                <div class="col-md-4"><?= $form->field($model, 'pengirim')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'penerima')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
                <div class="col-md-4"><?= $form->field($model, 'kepala_gudang')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
            </div>

            <div class="row">
                <div class="col-md-6"><?= $form->field($model, 'plat_nomor')->textInput(['maxlength' => true, 'disabled' => $readonly]) ?></div>
                <div class="col-md-6">
                    <?= $form->field($model, 'is_export')->checkbox(['disabled' => $readonly]) ?>
                    <?= $form->field($model, 'is_resmi')->checkbox(['disabled' => $readonly]) ?>
                </div>
            </div>

            <?= $form->field($model, 'note')->textarea(['rows' => 4]) ?>

            <?php if (!$model->isNewRecord): ?>
                <div class="row">
                    <div class="col-md-12">
                        <?= $form->field($model, 'no')->textInput(['maxlength' => true]) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="box-footer">
            <div class="form-group">
                <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>
