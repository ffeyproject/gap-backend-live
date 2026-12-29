<?php

use yii\db\Migration;

class m261229_110000_add_inspection_notice_stage extends Migration
{
    public function safeUp()
    {
        $this->addColumn('inspection_notice', 'stage', $this->string(16)->notNull()->defaultValue('inspected'));
        $this->dropIndex('inspection_notice_document', 'inspection_notice');
        $this->createIndex('inspection_notice_document', 'inspection_notice', ['source', 'inspection_id', 'stage'], true);
    }

    public function safeDown()
    {
        if ((new \yii\db\Query())->from('inspection_notice')->where(['<>', 'stage', 'inspected'])->exists($this->db)) {
            return false;
        }
        $this->dropIndex('inspection_notice_document', 'inspection_notice');
        $this->createIndex('inspection_notice_document', 'inspection_notice', ['source', 'inspection_id'], true);
        $this->dropColumn('inspection_notice', 'stage');
    }
}
