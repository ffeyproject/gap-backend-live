<?php

use yii\db\Migration;

/**
 * Class m261210_072204_add_article_to_trn_gudang_jadi_opname_pcs
 */
class m261210_072204_add_article_to_trn_gudang_jadi_opname_pcs extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%trn_gudang_jadi_opname_pcs}}', 'article', $this->string(255)->null()->defaultValue(null));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%trn_gudang_jadi_opname_pcs}}', 'article');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261210_072204_add_article_to_trn_gudang_jadi_opname_pcs cannot be reverted.\n";

        return false;
    }
    */
}
