<?php

declare(strict_types=1);

/**
 * Example migration: messages table.
 */
final class M240115120000_create_messages extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('messages', [
            'id' => $this->primaryKey(),
            'author' => $this->string(120)->notNull(),
            'body' => $this->text(),
            'status' => $this->string(20)->notNull()->defaultValue('draft'),
            'is_public' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime(),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('messages');
    }
}
