<?php
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $directoryAsset string */
?>

<!-- Messages: style can be found in dropdown.less-->
<li class="dropdown messages-menu">
    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
        <i class="fa fa-envelope-o"></i>
        <span class="label label-success MessageCount">0</span>
    </a>
    <ul class="dropdown-menu">
        <li class="header">You have <span class="MessageCount">0</span> messages</li>
        <li>
            <!-- inner menu: contains the actual data -->
            <ul class="menu">
                <!--
                <li>
                    <a href="#">
                        <div class="pull-left">
                            <img src="<?=Url::to('@web/images/icons/awo.png') ?>" class="img-circle" alt="User Image"/>
                        </div>
                        <h4>
                            Support Team
                            <small><i class="fa fa-clock-o"></i> 5 mins</small>
                        </h4>
                        <p>Why not buy a new awesome theme?</p>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <div class="pull-left">
                            <img src="<?=Url::to('@web/images/icons/awo.png') ?>" class="img-circle"
                                 alt="user image"/>
                        </div>
                        <h4>
                            AdminLTE Design Team
                            <small><i class="fa fa-clock-o"></i> 2 hours</small>
                        </h4>
                        <p>Why not buy a new awesome theme?</p>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <div class="pull-left">
                            <img src="<?=Url::to('@web/images/icons/awo.png') ?>" class="img-circle"
                                 alt="user image"/>
                        </div>
                        <h4>
                            Developers
                            <small><i class="fa fa-clock-o"></i> Today</small>
                        </h4>
                        <p>Why not buy a new awesome theme?</p>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <div class="pull-left">
                            <img src="<?= $directoryAsset ?>/img/user3-128x128.jpg" class="img-circle"
                                 alt="user image"/>
                        </div>
                        <h4>
                            Sales Department
                            <small><i class="fa fa-clock-o"></i> Yesterday</small>
                        </h4>
                        <p>Why not buy a new awesome theme?</p>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <div class="pull-left">
                            <img src="<?= $directoryAsset ?>/img/user4-128x128.jpg" class="img-circle"
                                 alt="user image"/>
                        </div>
                        <h4>
                            Reviewers
                            <small><i class="fa fa-clock-o"></i> 2 days</small>
                        </h4>
                        <p>Why not buy a new awesome theme?</p>
                    </a>
                </li>
                -->
            </ul>
        </li>
        <!--<li class="footer"><a href="#">See All Messages</a></li>-->
    </ul>
</li>

<!-- Notification: style can be found in dropdown.less -->
<li class="dropdown notifications-menu" id="inspection-bell" style="display:none"
    data-detail-url="<?= \yii\helpers\Html::encode(Url::to(['/ajax/inspection-detail'])) ?>"
    data-read-url="<?= \yii\helpers\Html::encode(Url::to(['/ajax/read-inspection'])) ?>">
    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
        <i class="fa fa-bell-o"></i>
        <span class="label label-warning NotifCount">0</span>
    </a>
    <ul class="dropdown-menu">
        <li class="header">Inspeksi selesai · <span class="NotifCount">0</span> belum dibaca</li>
        <li>
            <ul class="menu">
                <!--
                <li>
                    <a href="#">
                        <i class="fa fa-users text-aqua"></i> 5 new members joined today
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-warning text-yellow"></i> Very long description here that may
                        not fit into the page and may cause design problems
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-users text-red"></i> 5 new members joined
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-shopping-cart text-green"></i> 25 sales made
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-user text-red"></i> You changed your username
                    </a>
                </li>
                -->
            </ul>
        </li>
        <!--<li class="footer"><a href="#">View all</a></li>-->
    </ul>
</li>

<!-- Tasks: style can be found in dropdown.less -->
<li class="dropdown tasks-menu">
    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
        <i class="fa fa-flag-o"></i>
        <span id="TaskCounnt1" class="label label-danger">0</span>
    </a>
    <ul class="dropdown-menu">
        <li class="header">You have <span id="TaskCounnt2">0</span> tasks</li>
        <li>
            <ul id="TaskUl" class="menu">
                <!--
                <li>
                    <a href="#">
                        <h3>
                            Design some buttons
                            <small class="pull-right">20%</small>
                        </h3>
                        <div class="progress xs">
                            <div class="progress-bar progress-bar-aqua" style="width: 20%"
                                 role="progressbar" aria-valuenow="20" aria-valuemin="0"
                                 aria-valuemax="100">
                                <span class="sr-only">20% Complete</span>
                            </div>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <h3>
                            Create a nice theme
                            <small class="pull-right">40%</small>
                        </h3>
                        <div class="progress xs">
                            <div class="progress-bar progress-bar-green" style="width: 40%"
                                 role="progressbar" aria-valuenow="20" aria-valuemin="0"
                                 aria-valuemax="100">
                                <span class="sr-only">40% Complete</span>
                            </div>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <h3>
                            Some task I need to do
                            <small class="pull-right">60%</small>
                        </h3>
                        <div class="progress xs">
                            <div class="progress-bar progress-bar-red" style="width: 60%"
                                 role="progressbar" aria-valuenow="20" aria-valuemin="0"
                                 aria-valuemax="100">
                                <span class="sr-only">60% Complete</span>
                            </div>
                        </div>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <h3>
                            Make beautiful transitions
                            <small class="pull-right">80%</small>
                        </h3>
                        <div class="progress xs">
                            <div class="progress-bar progress-bar-yellow" style="width: 80%"
                                 role="progressbar" aria-valuenow="20" aria-valuemin="0"
                                 aria-valuemax="100">
                                <span class="sr-only">80% Complete</span>
                            </div>
                        </div>
                    </a>
                </li>
                -->
            </ul>
        </li>
        <!--<li class="footer"><a href="#">View all tasks</a></li>-->
    </ul>
</li>
<!-- User Account: style can be found in dropdown.less -->

<?php
$checkUrl = Yii::$app->urlManager->createUrl(['/ajax/get-notif']);
$jsStr = <<<JS
var checkUrl = "{$checkUrl}";
JS;

$js = $jsStr . $this->renderFile(__DIR__ . '/js/layout.js');
$this->registerJs($js, $this::POS_END);
