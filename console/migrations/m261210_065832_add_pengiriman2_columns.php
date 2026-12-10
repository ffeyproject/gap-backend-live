<?php

use yii\db\Migration;

/**
 * Class m261210_065832_add_pengiriman2_columns
 */
class m261210_065832_add_pengiriman2_columns extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%trn_gudang_jadi}}', 'siap_kirim_type', $this->smallInteger()->null()->defaultValue(null));
        $this->addColumn('{{%trn_gudang_jadi}}', 'siap_kirim_by', $this->integer()->null()->defaultValue(null));
        $this->createIndex('idx_trn_gudang_jadi_siap_kirim', '{{%trn_gudang_jadi}}', ['status', 'siap_kirim_type', 'siap_kirim_by']);

        $this->addColumn('{{%trn_kirim_buyer_header}}', 'is_bebas', $this->boolean()->notNull()->defaultValue(false));
        $this->alterColumn('{{%trn_kirim_buyer_header}}', 'customer_id', $this->integer()->null());
        $this->createIndex('idx_trn_kirim_buyer_header_is_bebas', '{{%trn_kirim_buyer_header}}', ['is_bebas']);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx_trn_kirim_buyer_header_is_bebas', '{{%trn_kirim_buyer_header}}');
        $this->dropColumn('{{%trn_kirim_buyer_header}}', 'is_bebas');
        $this->dropIndex('idx_trn_gudang_jadi_siap_kirim', '{{%trn_gudang_jadi}}');
        $this->dropColumn('{{%trn_gudang_jadi}}', 'siap_kirim_by');
        $this->dropColumn('{{%trn_gudang_jadi}}', 'siap_kirim_type');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m261210_065832_add_pengiriman2_columns cannot be reverted.\n";

        return false;
    }
    */
}
