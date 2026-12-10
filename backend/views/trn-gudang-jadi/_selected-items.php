<?php
use common\models\ar\TrnStockGreige;
use kartik\widgets\Select2;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\JsExpression;

/* @var $this yii\web\View */

?>

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Items</h3>
        <div class="box-tools pull-right"></div>
    </div>
    <div class="box-body">
        <table id="ItemsTable" class="table table-bordered">
            <thead>
            <tr>
                <th>#</th>
                <th>ID</th>
                <th>Jenis Gudang</th>
                <th>Marketing</th>
                <th>Buyer</th>
                <th>No. SC</th>
                <th>No. WO</th>
                <th>Color</th>
                <th>Source</th>
                <th>Source Ref.</th>
                <th>Unit</th>
                <th>Qty</th>
                <th>Grade</th>
                <th>Motif</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <div class="box-footer">
        <p>
            <?=Html::a('Set Siap Kirim (Pengiriman 1)', ['set-siap-kirim', 'type' => 1], [
                'class' => 'btn btn-info',
                'onclick' => 'readyForSend(event);',
                'title' => 'Set Sebagai Siap Kirim (Pengiriman 1)'
            ])
            .' '.Html::a('Set Siap Kirim (Pengiriman 2)', ['set-siap-kirim', 'type' => 2], [
                'class' => 'btn btn-primary',
                'onclick' => 'readyForSend(event);',
                'title' => 'Set Sebagai Siap Kirim (Pengiriman 2 / Bebas)'
            ])
            .' '.Html::a('Set Sebagai Stock', ['set-stock'], [
                'class' => 'btn btn-default',
                'onclick' => 'setAsStock(event);',
                'title' => 'Set Sebagai Stock'
            ])
            /*.' '.Html::a('Kirim', ['kirim'], [
                'class' => 'btn btn-default',
                'onclick' => 'readyForSend(event);',
                'title' => 'Kirim'
            ])*/
            .' '.Html::a('Mutasi Ke GD Ex Finish', ['mutasi-ex-finish'], [
                'class' => 'btn btn-default',
                'onclick' => 'mutasikanKeExFinish(event);',
                'title' => 'Mutasi Ke GD Ex Finish'
            ])
            .' '.Html::a('Mutasi Ke Processing', ['mutasi-processing'], [
                'class' => 'btn btn-primary',
                'onclick' => 'mutasikanKeProcessing(event);',
                'title' => 'Mutasi Ke Processing'
            ])
            .' '.Html::a('Set Sebagai Stock Keluar', ['set-stock-keluar-batch'], [
                'class' => 'btn btn-danger',
                'onclick' => 'openModalStockKeluarBatch(event);',
                'title' => 'Set Sebagai Stock Keluar'
            ])?>
        </p>

        <hr>

        <div class="row">
            <div class="col-md-5">
                <div class="form-group">
                    <label class="control-label">Pindah Gudang</label>
                    <div style="display: flex; align-items: stretch; gap: 6px;">
                        <div style="flex: 1; min-width: 0;">
                            <?=Select2::widget([
                                'name' => 'jenis_gudang_selection',
                                'id' => 'JenisGudangSelect',
                                'data' => \common\models\ar\TrnGudangJadi::jenisGudangOptions(),
                                'options' => [
                                    'placeholder' => 'Pilih jenis gudang ...',
                                ],
                                'pluginOptions' => [
                                    'allowClear' => true,
                                    'width' => '100%',
                                ],
                            ])?>
                        </div>
                        <div>
                            <?=Html::a('Pindahkan', ['pindah-gudang'], ['class'=>'btn btn-warning', 'onclick' => 'pindahGudang(event);'])?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-1"></div>
            <div class="col-md-5">
                <div class="form-group">
                    <label class="control-label">Print Label Palet</label>
                    <div style="display: flex; align-items: stretch; gap: 6px;">
                        <div style="flex: 1; min-width: 0;">
                            <?=Select2::widget([
                                'name' => 'locs_code',
                                'id' => 'JenisLocationSelect',
                                'data' => \common\models\ar\TrnGudangJadi::getLocationAreas(),
                                'options' => [
                                    'placeholder' => 'Pilih kode lokasi ...',
                                ],
                                'pluginOptions' => [
                                    'allowClear' => true,
                                    'width' => '100%',
                                ],
                            ])?>
                        </div>
                        <div>
                            <?=Html::a('Print Label', ['print-label'], ['class'=>'btn btn-warning', 'onclick' => 'printLabel(event);'])?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-1"></div>
        </div>

    </div>
</div>
