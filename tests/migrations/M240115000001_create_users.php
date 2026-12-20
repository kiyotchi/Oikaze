<?php

declare(strict_types=1);

/**
 * Test migration: users and posts tables.
 */
final class M240115000001_create_users extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('users', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'email' => $this->string(180)->notNull(),
            'password_hash' => $this->string(255),
            'status' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->dateTime(),
        ]);

        $this->createIndex('uk_users_email', 'users', ['email'], unique: true);

        $this->createTable('posts', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'title' => $this->string(200)->notNull(),
            'body' => $this->text(),
            'published' => $this->boolean()->notNull()->defaultValue(0),
        ]);

        $this->createIndex('idx_posts_user_id', 'posts', ['user_id']);
    }

    public function down(): void
    {
        $this->dropTable('posts');
        $this->dropTable('users');
    }
}
