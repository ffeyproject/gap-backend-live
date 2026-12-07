<?php

/* @var $this yii\web\View */
/* @var $searchModel backend\models\TrnKirimBuyerSearch */
/* @var $totalQty string */
/* @var $totalYard string */
/* @var $totalMeter string */
/* @var $totalMeterEq string */
?>

<?php if (!empty($searchModel->dateRange)): ?>
    <div class="row" style="margin-bottom: 10px;">
        <div class="col-lg-3 col-sm-6 col-xs-12">
            <div class="info-box bg-yellow">
                <span class="info-box-icon"><i class="fa fa-arrows-h"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Yard</span>
                    <span class="info-box-number" style="font-size: 20px;">
                        <?= $totalYard ?> <small style="color: #fff;">Yard</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-xs-12">
            <div class="info-box bg-purple">
                <span class="info-box-icon"><i class="fa fa-tachometer"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Meter</span>
                    <span class="info-box-number" style="font-size: 20px;">
                        <?= $totalMeter ?> <small style="color: #fff;">Meter</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-xs-12">
            <div class="info-box bg-aqua">
                <span class="info-box-icon"><i class="fa fa-calculator"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Ekuivalen (Yard)</span>
                    <span class="info-box-number" style="font-size: 20px;">
                        <?= $totalQty ?> <small style="color: #fff;">Yard</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-xs-12">
            <div class="info-box bg-green">
                <span class="info-box-icon"><i class="fa fa-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Ekuivalen (Meter)</span>
                    <span class="info-box-number" style="font-size: 20px;">
                        <?= $totalMeterEq ?> <small style="color: #fff;">Meter</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
