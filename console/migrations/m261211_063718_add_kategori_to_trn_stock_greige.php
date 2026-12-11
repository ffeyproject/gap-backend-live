<?php

use yii\db\Migration;

/**
 * Class m261211_063718_add_kategori_to_trn_stock_greige
 */
class m261211_063718_add_kategori_to_trn_stock_greige extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%trn_stock_greige}}', 'kategori', $this->smallInteger()->null()->defaultValue(null));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%trn_stock_greige}}', 'kategori');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261211_063718_add_kategori_to_trn_stock_greige cannot be reverted.\n";

        return false;
    }
    */
}
