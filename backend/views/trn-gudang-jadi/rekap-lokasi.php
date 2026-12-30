<?php
use common\models\ar\MstGreigeGroup;
use common\models\ar\TrnGudangJadi;
use kartik\select2\Select2Asset;
use yii\helpers\Html;
use yii\widgets\LinkPager;

Select2Asset::register($this);
$this->registerJs(<<<'JS'
$('#loc, #kind').select2({
    width: '100%',
    minimumResultsForSearch: 0
});
$('.toggle-jenis').on('click', function () {
    const open = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!open));
    $(this).text((open ? '+ ' : '− ') + this.dataset.label);
    $(this).closest('tr').nextUntil(':not(.jenis-row)').toggle(!open);
});
JS
);
$this->title = 'Rekap Data per Lokasi';
$this->params['breadcrumbs'][] = $this->title;
$units = MstGreigeGroup::unitOptions();
$statuses = TrnGudangJadi::statusOptions();
$num = static function ($value) {
    return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
};
?>
<div class="box box-primary">
    <div class="box-header"><h3 class="box-title">Neraca harian Gudang Jadi</h3></div>
    <div class="box-body">
        <?= Html::beginForm(['rekap-lokasi'], 'get') ?>
        <div class="row">
        <?php foreach (['loc'=>'Lokasi','start'=>'Dari','end'=>'Sampai','kind'=>'Jenis rincian','wo'=>'No. WO','roll'=>'ID stok'] as $key=>$label): ?>
            <div class="col-sm-4 col-md-2 form-group">
                <?= Html::label($label, $key) ?>
                <?php
                $opts = ['class'=>'form-control','id'=>$key,'required'=>in_array($key,['loc','start','end'])];
                echo in_array($key,['loc','kind'])
                    ? Html::dropDownList($key,$filters[$key],$key==='loc' ? $locations : $kinds,$opts)
                    : Html::input(in_array($key,['start','end']) ? 'date' : ($key==='roll' ? 'number' : 'text'),$key,$filters[$key],$opts);
                ?>
            </div>
        <?php endforeach ?>
        </div>
        <?= Html::submitButton('Tampilkan', ['class'=>'btn btn-primary']) ?>
        <?= Html::a('Reset', ['rekap-lokasi'], ['class'=>'btn btn-default']) ?>
        <?= Html::endForm() ?>
    </div>
</div>
<?php if (!$error && $filters['loc'] !== '' && $filters['loc'] !== '__empty'): ?>
    <?= $this->render('_shipment-check', [
        'location'=>$filters['loc'], 'check'=>\backend\models\search\PalletShipmentCheck::inspect($filters['loc']),
    ]) ?>
<?php endif ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php elseif (!$daily): ?>
    <p><?= $filters['loc'] !== '' ? 'Tidak ada riwayat stok hingga tanggal akhir.' : 'Pilih lokasi dan periode untuk melihat neraca harian.' ?></p>
<?php else: ?>
<div class="box">
    <div class="box-body">
        <h4>Lokasi <?= Html::encode($locations[$filters['loc']]) ?></h4>
        <p>1 PCS dihitung per roll. Potong sebagian tetap menyisakan roll asal. Saldo akhir = saldo awal + masuk − keluar. Klik + Jenis untuk melihat rincian per jenis, atau tanggal untuk melihat semua satuan. Filter jenis hanya berlaku untuk rincian.</p>
        <?php foreach (\yii\helpers\ArrayHelper::index($daily, null, 'unit') as $unit => $days): ?>
        <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <caption><strong><?= Html::encode($units[$unit] ?? $unit) ?></strong></caption>
            <thead><tr class="active">
                <th>Tanggal</th><th class="text-right">Saldo awal</th><th class="text-right">Masuk</th>
                <th class="text-right">Keluar</th><th class="text-right">Saldo akhir</th>
            </tr></thead>
            <tbody>
            <?php foreach ($days as $day):
                $items = json_decode($day['breakdown'] ?? '[]', true);
                $label = Yii::$app->formatter->asDate($day['day'], 'php:d-m-Y');
                $url = ['rekap-lokasi', 'detail'=>$day['day'], '#'=>'rincian'] + $filters;
            ?>
                <tr class="<?= $detail === $day['day'] ? 'info' : '' ?>">
                    <td><?= $day['transactions'] ? Html::a($label, $url) : $label ?>
                        <?php if ($items): ?>
                            <br><button type="button" class="btn btn-xs btn-default toggle-jenis" aria-expanded="false"
                                data-label="Jenis (<?= count($items) ?>)">+ Jenis (<?= count($items) ?>)</button>
                        <?php endif ?>
                    </td>
                    <td class="text-right"><?= $num($day['opening']) ?><br><small><?= $num($day['opening_pcs']) ?> PCS</small></td>
                    <td class="text-right text-success"><?= $num($day['masuk']) ?><br><small><?= $num($day['masuk_pcs']) ?> PCS</small></td>
                    <td class="text-right text-danger"><?= $num($day['keluar']) ?><br><small><?= $num($day['keluar_pcs']) ?> PCS</small>
                        <?php foreach ($items as $out): ?>
                            <?php if (empty($out['out_rolls'])) continue; ?>
                            <details <?= count($out['out_rolls']) <= 5 ? 'open' : '' ?> style="margin-top:6px">
                                <summary style="cursor:pointer">
                                    <?= Html::encode($out['kind']) ?> · <?= $num($out['keluar']) ?>
                                    <?= Html::encode($units[$unit] ?? $unit) ?> (<?= $num($out['keluar_pcs']) ?> PCS)
                                </summary>
                                <div style="max-height:200px;overflow:auto">
                                    <?php foreach ($out['out_rolls'] as $roll): ?>
                                        <div>
                                            <?= Html::a('#'.(int)$roll['id'], ['view','id'=>$roll['id']]) ?>
                                            · <?= $num($roll['qty']) ?> <?= Html::encode($units[$unit] ?? $unit) ?>
                                            · <?= $num($roll['pcs']) ?> PCS
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            </details>
                        <?php endforeach ?>
                    </td>
                    <th class="text-right <?= $day['closing'] < 0 || $day['closing_pcs'] < 0 ? 'danger' : '' ?>"><?= $num($day['closing']) ?><br><small><?= $num($day['closing_pcs']) ?> PCS</small></th>
                </tr>
                <?php foreach ($items as $item):
                    $link = ['kind'=>$item['kind'], 'detailUnit'=>$unit] + $url;
                ?>
                    <tr class="jenis-row" style="display:none;background:#f4f9fc">
                        <td colspan="2" style="padding-left:24px">
                            <?= Html::a(Html::encode($item['kind']), $link) ?>
                        </td>
                        <?php foreach (['masuk'=>'success','keluar'=>'danger'] as $field=>$color): ?>
                            <td class="text-right text-<?= $color ?>">
                                <?php if ($item[$field] || $item[$field.'_pcs']): ?>
                                    <?= $num($item[$field]) ?><br><small><?= $num($item[$field.'_pcs']) ?> PCS</small>
                                <?php else: ?>–<?php endif ?>
                            </td>
                        <?php endforeach ?>
                        <td class="text-right"><?= Html::a($item['transactions'].' transaksi', $link) ?></td>
                    </tr>
                <?php endforeach ?>
            <?php endforeach ?>
            </tbody>
            <tfoot><tr class="info">
                <th>Periode</th>
                <th class="text-right"><?= $num($days[0]['opening']) ?><br><small><?= $num($days[0]['opening_pcs']) ?> PCS</small></th>
                <th class="text-right"><?= $num(array_sum(array_column($days,'masuk'))) ?><br><small><?= $num(array_sum(array_column($days,'masuk_pcs'))) ?> PCS</small></th>
                <th class="text-right"><?= $num(array_sum(array_column($days,'keluar'))) ?><br><small><?= $num(array_sum(array_column($days,'keluar_pcs'))) ?> PCS</small></th>
                <th class="text-right"><?= $num(end($days)['closing']) ?><br><small><?= $num(end($days)['closing_pcs']) ?> PCS</small></th>
            </tr></tfoot>
        </table>
        </div>
        <?php endforeach ?>
        <div class="callout callout-warning">
            <strong>Riwayat perkiraan.</strong> Lokasi mengikuti catatan pindah rak atau lokasi terakhir. Transaksi pada hari perpindahan dianggap terjadi setelah perpindahan.
            Jumlah awal dihitung dari sisa dan potongan yang diposting. Untuk stok keluar tanpa dokumen, tanggal mengikuti pembaruan terakhir.
            Koreksi langsung dan transaksi yang dihapus bisa tidak terlihat.
        </div>
        <?php if ($pages): ?>
        <h4 id="rincian">Rincian <?= $detail ? Yii::$app->formatter->asDate($detail,'php:d-m-Y') : 'periode' ?> · <?= $pages->totalCount ?> transaksi</h4>
        <?php if (!$rows): ?><p>Tidak ada transaksi sesuai jenis yang dipilih.</p><?php endif ?>
        <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead><tr><th>Tanggal</th><th>Transaksi</th><th>ID stok</th><th>WO / Warna</th><th>Referensi</th>
                <th class="text-right">Masuk</th><th class="text-right">Keluar</th><th>Δ PCS</th><th>Satuan</th><th>Status / lokasi kini</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td style="white-space:nowrap"><?= Yii::$app->formatter->asDate($r['day'],'php:d-m-Y') ?></td>
                <td><?= Html::encode($r['kind']) ?></td>
                <td><?= Html::a((int)$r['id'], ['view','id'=>$r['id']]) ?></td>
                <td><?= Html::encode($r['wo']) ?><br><?= Html::encode($r['color']) ?></td>
                <td><?= Html::encode($r['ref']) ?></td>
                <td class="text-right text-success"><?= $r['delta']>0 ? $num($r['delta']) : '–' ?></td>
                <td class="text-right text-danger"><?= $r['delta']<0 ? $num(-$r['delta']) : '–' ?></td>
                <td class="text-right"><?= sprintf('%+d', $r['pcs']) ?></td>
                <td><?= Html::encode($units[$r['unit']] ?? $r['unit']) ?></td>
                <td><?= Html::encode($statuses[$r['status']] ?? $r['status']) ?><br><?= Html::encode($r['locs_code'] ?: 'Tanpa lokasi') ?></td>
            </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        </div>
        <?= LinkPager::widget(['pagination'=>$pages]) ?>
        <?php endif ?>
    </div>
</div>
<?php endif ?>
