<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\ar\TrnKirimBuyerHeader */

$this->title = 'Buat Pengiriman 2 (Bebas)';
$this->params['breadcrumbs'][] = ['label' => 'Pengiriman 2 (Bebas)', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="trn-kirim-buyer2-create">
    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>
