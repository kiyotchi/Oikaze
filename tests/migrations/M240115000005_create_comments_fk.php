<?php

declare(strict_types=1);

/**
 * Test migration: comments with an FK to users (M10 relation generation).
 */
final class M240115000005_create_comments_fk extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('comments', [
            'id' => $this->primaryKey(),
            'user_id' => new \Oikaze\Db\Column('INTEGER NOT NULL REFERENCES users(id)'),
            'body' => $this->string(200)->notNull(),
            'created_at' => $this->dateTime(),
        ]);
        $this->createIndex('idx_comments_user_id', 'comments', ['user_id']);
    }

    public function down(): void
    {
        $this->dropTable('comments');
    }
}
