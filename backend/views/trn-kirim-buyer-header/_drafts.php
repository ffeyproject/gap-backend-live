<?php

use yii\helpers\Html;
use yii\widgets\LinkPager;

/* @var $drafts yii\data\ActiveDataProvider */
$rows = $drafts->getModels();
?>
<?php if (!$rows): ?>
    <div class="draft-state">
        <i class="fa fa-folder-open-o" aria-hidden="true"></i>
        Belum ada draft pengiriman.
    </div>
<?php else: ?>
    <div class="draft-scroll">
        <table aria-label="Daftar draft pengiriman">
            <thead>
                <tr><th>No. SJ / ID</th><th>Tanggal Kirim</th><th>Buyer</th><th>Dibuat</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>
                        <strong><?= Html::encode($row->no ?: 'Belum bernomor') ?></strong>
                        <small>ID #<?= (int)$row->id ?></small>
                    </td>
                    <td><?= Yii::$app->formatter->asDate($row->date, 'php:d/m/Y') ?></td>
                    <td><?= Html::encode($row->nama_buyer ?: ($row->customer->name ?? '-')) ?></td>
                    <td>
                        <?= Yii::$app->formatter->asDate($row->created_at, 'php:d/m/Y') ?>
                        <small><?= Yii::$app->formatter->asTime($row->created_at, 'php:H:i') ?></small>
                    </td>
                    <td><?= Html::a('Lihat <i class="fa fa-arrow-right" aria-hidden="true"></i>', ['view', 'id' => $row->id], [
                        'class' => 'draft-link',
                        'aria-label' => 'Lihat draft pengiriman #' . $row->id,
                    ]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="draft-footer">
        <?php $offset = $drafts->pagination->offset; ?>
        <span><?= $offset + 1 ?>–<?= $offset + count($rows) ?> dari <strong><?= $drafts->getTotalCount() ?> draft</strong></span>
        <?= LinkPager::widget(['pagination' => $drafts->pagination, 'maxButtonCount' => 5]) ?>
    </div>
<?php endif; ?>
