<?php

use yii\db\Migration;

/**
 * Class m261211_063439_add_kategori_to_trn_buy_pfp
 */
class m261211_063439_add_kategori_to_trn_buy_pfp extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%trn_buy_pfp}}', 'kategori', $this->smallInteger()->null()->defaultValue(null));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%trn_buy_pfp}}', 'kategori');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261211_063439_add_kategori_to_trn_buy_pfp cannot be reverted.\n";

        return false;
    }
    */
}
