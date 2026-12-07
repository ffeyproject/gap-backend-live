<?php

use yii\db\Migration;

/**
 * Class m261207_015525_alter_panjang_m_to_double_in_trn_buy_pfp_item
 */
class m261207_015525_alter_panjang_m_to_double_in_trn_buy_pfp_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('{{%trn_buy_pfp_item}}', 'panjang_m', $this->double()->notNull());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('{{%trn_buy_pfp_item}}', 'panjang_m', $this->integer()->notNull());
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261207_015525_alter_panjang_m_to_double_in_trn_buy_pfp_item cannot be reverted.\n";

        return false;
    }
    */
}
