<?php
use backend\components\GudangJadiActionHistory;
use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadi;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\LinkPager;
use kartik\select2\Select2Asset;

$this->title = 'Riwayat Aksi Gudang Jadi';
$this->params['breadcrumbs'][] = ['label'=>'Gudang Jadi', 'url'=>['index']];
$this->params['breadcrumbs'][] = $this->title;
$units = MstGreigeGroup::unitOptions();
$status = TrnGudangJadi::statusOptions();
$actions = GudangJadiActionHistory::LABELS;
Select2Asset::register($this);
$this->registerJs("$('#action-filter').select2({width:'100%'});");
?>
<div class="box box-primary">
    <div class="box-header with-border">
        <?= Html::a('← Kembali ke Stock', ['index'], ['class'=>'btn btn-default']) ?>
    </div>
    <div class="box-body">
        <?= Html::beginForm(['index'], 'get') ?>
        <?= Html::hiddenInput('history', '1') ?>
        <div class="row">
            <div class="form-group col-sm-3">
                <?= Html::label('ID stok', 'stock-filter') ?>
                <?= Html::input('number','stock',$filters['stock'],['id'=>'stock-filter','min'=>1,'class'=>'form-control']) ?>
            </div>
            <div class="form-group col-sm-3">
                <?= Html::label('Pengguna', 'user-filter') ?>
                <?= Html::textInput('username',$filters['username'],['id'=>'user-filter','class'=>'form-control']) ?>
            </div>
            <div class="form-group col-sm-4">
                <?= Html::label('Jenis aksi', 'action-filter') ?>
                <?= Html::dropDownList('action',$filters['action'],[''=>'Semua aksi']+$actions,['id'=>'action-filter','class'=>'form-control']) ?>
            </div>
            <div class="form-group col-sm-2" style="padding-top:25px">
                <?= Html::submitButton('Cari',['class'=>'btn btn-primary']) ?>
                <?= Html::a('Reset',['index','history'=>'1'],['class'=>'btn btn-default']) ?>
            </div>
        </div>
        <?= Html::endForm() ?>
        <p>Setiap baris mencatat satu aksi yang berhasil sejak fitur diaktifkan. Buka rincian untuk melihat semua ID yang diproses bersama.</p>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead><tr><th>Waktu (WIB)</th><th>Pengguna</th><th>Aksi</th><th>Referensi / Keterangan</th><th>PCS</th><th>ID stok dan perubahan status</th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="text-center">Belum ada riwayat yang sesuai.</td></tr>
                <?php endif ?>
                <?php foreach ($rows as $row):
                    $items = is_array($row['items']) ? $row['items'] : Json::decode($row['items']);
                    $time = (new DateTimeImmutable('@'.$row['created_at']))->setTimezone(new DateTimeZone('Asia/Jakarta'));
                ?>
                    <tr>
                        <td><?= $time->format('d-m-Y H:i:s') ?><br><small>Aksi #<?= (int)$row['id'] ?></small></td>
                        <td><?= Html::encode($row['username']) ?> (#<?= (int)$row['user_id'] ?>)</td>
                        <td><?= Html::encode($actions[$row['action']] ?? $row['action']) ?></td>
                        <td><?= Html::encode($row['reference'] ?: '—') ?></td>
                        <td><?= count($items) ?></td>
                        <td>
                            <details <?= $filters['stock'] !== '' ? 'open' : '' ?>>
                                <summary style="cursor:pointer;color:#2875a0">
                                    <?= Html::encode(implode(', ', array_slice(array_keys($items),0,4))) ?>
                                    <?= count($items)>4 ? ' +'.(count($items)-4).' lainnya' : '' ?> · Rincian
                                </summary>
                                <div style="max-height:300px;overflow:auto">
                                    <table class="table table-condensed">
                                        <thead><tr><th>ID stok</th><th>Lokasi</th><th>Qty</th><th>Sebelum → Sesudah</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($items as $id=>$item): ?>
                                            <tr class="<?= (string)$id === $filters['stock'] ? 'warning' : '' ?>">
                                                <td><?= Html::a('#'.(int)$id,['view','id'=>$id]) ?></td>
                                                <td><?= Html::encode($item['location'] ?? '—') ?></td>
                                                <td><?= Html::encode($item['qty'].' '.($units[$item['unit']] ?? $item['unit'])) ?></td>
                                                <td><?= Html::encode(($status[$item['from']] ?? $item['from']).' → '.($status[$item['to']] ?? $item['to'])) ?></td>
                                            </tr>
                                        <?php endforeach ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= LinkPager::widget(['pagination'=>$pages]) ?>
    </div>
</div>
