<?php

use yii\db\Migration;

class m261228_130000_register_gudang_jadi_buttons extends Migration
{
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        $names = [
            '/trn-gudang-jadi/sync-rak-opname',
            '/trn-gudang-jadi/check-sync-rak',
            '/trn-gudang-jadi/move-location',
            '/trn-gudang-jadi/set-out-empty-inspecting',
            'Gudang Jadi - Add All Items',
        ];
        foreach ($names as $name) {
            if (!$auth->getPermission($name)) {
                $auth->add($auth->createPermission($name));
            }
        }

        $sync = $auth->getPermission('/trn-gudang-jadi/sync-rak-opname');
        $check = $auth->getPermission('/trn-gudang-jadi/check-sync-rak');
        if (!$auth->hasChild($sync, $check)) {
            $auth->addChild($sync, $check);
        }
    }

    public function safeDown()
    {
        // Permissions can predate this migration or have existing role assignments.
        return false;
    }
}
