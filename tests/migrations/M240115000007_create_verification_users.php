<?php

declare(strict_types=1);

/**
 * Test migration: verification user table with M30 auth-flow columns.
 */
final class M240115000007_create_verification_users extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('verification_users', [
            'id' => $this->primaryKey(),
            'name' => $this->string(120)->notNull(),
            'email' => $this->string(180)->notNull(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(64)->defaultValue(''),
            'email_verified_at' => $this->integer(),
            'two_factor_secret' => $this->string(64)->defaultValue(''),
            'status' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->dateTime(),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('verification_users');
    }
}
