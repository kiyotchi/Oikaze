<?php

declare(strict_types=1);

/**
 * Example migration: users table (login demo) + seeded user.
 */
final class M240115120001_create_users extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('users', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'email' => $this->string(180)->notNull(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(64),
            'created_at' => $this->dateTime(),
        ]);

        $this->createIndex('uk_users_email', 'users', ['email'], unique: true);

        $this->insert('users', [
            'name' => 'デモユーザー',
            'email' => 'demo@oikaze.dev',
            'password_hash' => password_hash('password123', PASSWORD_DEFAULT),
            'auth_key' => bin2hex(random_bytes(32)),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('users');
    }
}
