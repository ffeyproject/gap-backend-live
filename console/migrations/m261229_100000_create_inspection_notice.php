<?php

use yii\db\Migration;

class m261229_100000_create_inspection_notice extends Migration
{
    public function safeUp()
    {
        $this->createTable('inspection_notice', [
            'id' => $this->primaryKey(),
            'source' => $this->string(3)->notNull(),
            'inspection_id' => $this->integer()->notNull(),
            'wo_id' => $this->integer()->notNull(),
            'marketing_id' => $this->integer()->notNull(),
            'color' => $this->text(),
            'lot' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'read_at' => $this->integer(),
        ]);
        $this->createIndex('inspection_notice_document', 'inspection_notice', ['source', 'inspection_id'], true);
        $this->execute('CREATE INDEX inspection_notice_inbox ON inspection_notice (marketing_id, id) WHERE read_at IS NULL');
    }

    public function safeDown()
    {
        $this->dropTable('inspection_notice');
    }
}
