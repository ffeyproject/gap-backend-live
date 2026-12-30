<?php
use yii\helpers\Html;
use common\models\ar\MstGreigeGroup;

$units = MstGreigeGroup::unitOptions();
?>
<?php if ($check['count']): ?>
<div class="box box-warning hidden-print">
    <div class="box-header">
        <h3 class="box-title">Lacak selisih <?= Html::encode($location) ?> · <?= $check['count'] ?> PCS masih aktif setelah pengiriman</h3>
    </div>
    <div class="box-body">
        <p>Stok sistem saat ini <strong><?= $check['total'] ?> PCS</strong>.
        <?php if ($check['exclude']): ?>
            Jika <?= $check['exclude'] ?> PCS
            (<?php
            $amounts = [];
            foreach ($check['qty'] as $unit=>$qty) {
                $amounts[] = Yii::$app->formatter->asDecimal($qty, 2).' '.($units[$unit] ?? $unit);
            }
            echo Html::encode(implode(' / ', $amounts));
            ?>) yang tercatat dikirim penuh dikeluarkan, estimasi sisa
            <strong><?= $check['total'] - $check['exclude'] ?> PCS</strong>.
        <?php endif ?>
        </p>
        <p>Pemeriksaan ini mencakup semua tanggal. Estimasi hanya mengurangi roll dengan satu surat jalan yang sudah diposting sejak penerimaan, qty cocok, dan tanpa retur terkait. Cocokkan dengan fisik sebelum koreksi. Roll dengan lebih dari satu baris pengiriman atau data opname aktif yang tidak cocok harus diperiksa terpisah.</p>
        <div class="table-responsive">
            <table class="table table-bordered table-condensed">
                <thead><tr><th>ID stok</th><th>WO / Motif</th><th>Masuk / Referensi</th><th>Pengiriman / Surat jalan</th><th>Stok / Kirim</th><th>Opname</th><th>Retur terkait</th></tr></thead>
                <tbody>
                <?php foreach ($check['rows'] as $r): ?>
                    <tr>
                        <td><?= Html::a('#'.(int)$r['id'], ['/trn-gudang-jadi/view','id'=>$r['id']]) ?></td>
                        <td><?= Html::encode($r['wo'].' / '.$r['motif']) ?><br><?= Html::encode($r['color']) ?></td>
                        <td><?= Html::encode($r['date']) ?><br><?= Html::encode($r['source_ref']) ?></td>
                        <td><?= Html::encode($r['sent']) ?> · <?= Html::a(Html::encode($r['no'] ?: '#'.$r['sj_id']), ['/trn-kirim-buyer-header/view','id'=>$r['sj_id']]) ?><br><?= Html::encode($r['nama_buyer']) ?></td>
                        <td><?= Html::encode($r['qty'].' / '.$r['shipped'].' '.($units[$r['unit']] ?? $r['unit'])) ?></td>
                        <td><?= Html::encode($r['opname'] ?: '—') ?></td>
                        <td><?= (int)$r['returns'] ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($showSync) && $check['exclude']): ?>
            <?php if (!Yii::$app->user->isGuest && \mdm\admin\components\Helper::checkRoute('/trn-print-stock/sync-shipment')): ?>
                <?php
                $ids = '#'.implode(', #', array_keys($check['eligible']));
                $change = $check['total'].' → '.($check['total'] - $check['exclude']).' PCS';
                ?>
                <?= Html::beginForm(['/trn-print-stock/sync-shipment'], 'post') ?>
                <?= Html::hiddenInput('location', $location) ?>
                <?= Html::hiddenInput('snapshot', \backend\models\search\PalletShipmentCheck::snapshot($check)) ?>
                <div class="checkbox">
                    <label><?= Html::checkbox('confirmed', false, ['required'=>true]) ?>
                        Saya sudah memeriksa surat jalan dan memastikan roll <?= Html::encode($ids) ?> tidak ada di palet ini.
                    </label>
                </div>
                <?= Html::submitButton('Sinkronkan stok dan opname · '.$change, [
                    'class'=>'btn btn-warning',
                    'onclick'=>'return window.confirm('.\yii\helpers\Json::htmlEncode(
                        "Ubah stok dan opname aktif {$ids} di {$location} menjadi OUT? Stok sistem {$change}."
                    ).');',
                ]) ?>
                <?= Html::endForm() ?>
            <?php else: ?>
                <p>Sinkronisasi memerlukan hak akses koreksi pengiriman di Print Stock.</p>
            <?php endif ?>
        <?php endif ?>
    </div>
</div>
<?php endif ?>
