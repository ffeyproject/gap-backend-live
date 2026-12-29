<?php

use yii\db\Migration;

class m261229_090000_create_user_chat extends Migration
{
    public function safeUp()
    {
        $this->createTable('chat_presence', [
            'user_id' => $this->integer()->notNull(),
            'seen_at' => $this->integer()->notNull(),
            'PRIMARY KEY (user_id)',
        ]);
        $this->createTable('chat_message', [
            'id' => $this->primaryKey(),
            'sender_id' => $this->integer()->notNull(),
            'recipient_id' => $this->integer()->notNull(),
            'client_id' => $this->string(64)->notNull(),
            'body' => $this->text()->notNull(),
            'sent_at' => $this->integer()->notNull(),
            'read_at' => $this->integer(),
        ]);
        $this->createIndex('chat_send_once', 'chat_message', ['sender_id', 'client_id'], true);
        $this->createIndex('chat_inbox', 'chat_message', ['recipient_id', 'sender_id', 'id']);
        $this->createIndex('chat_outbox', 'chat_message', ['sender_id', 'recipient_id', 'id']);
        $this->execute('CREATE INDEX chat_unread ON chat_message (recipient_id, sender_id) WHERE read_at IS NULL');
        $this->addForeignKey('chat_presence_user', 'chat_presence', 'user_id', '{{%user}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('chat_message');
        $this->dropTable('chat_presence');
    }
}
