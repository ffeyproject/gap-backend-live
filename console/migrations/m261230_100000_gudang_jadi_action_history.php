<?php

use yii\db\Migration;

class m261230_100000_gudang_jadi_action_history extends Migration
{
    public function safeUp()
    {
        $this->createTable('gudang_jadi_action_history', [
            'id' => $this->bigPrimaryKey(),
            'created_at' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'username' => $this->string()->notNull(),
            'action' => $this->string(48)->notNull(),
            'reference' => $this->text(),
            'items' => 'jsonb NOT NULL',
        ]);
        $this->createIndex('gj_history_action', 'gudang_jadi_action_history', ['action','id']);
        $this->execute('CREATE INDEX gj_history_items ON gudang_jadi_action_history USING gin (items)');
    }

    public function safeDown()
    {
        if ((new \yii\db\Query())->from('gudang_jadi_action_history')->exists($this->db)) {
            return false;
        }
        $this->dropTable('gudang_jadi_action_history');
    }
}
