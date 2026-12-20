<?php

declare(strict_types=1);

/**
 * 静的テンプレート テストアプリ: customers テーブル。
 */
final class M261217120000_create_customers extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('customers', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'email' => $this->string(180),
            'city' => $this->string(40),
            'age' => $this->integer(),
            'created_at' => $this->dateTime(),
        ]);

        $this->createIndex('idx_customers_city', 'customers', ['city']);
    }

    public function down(): void
    {
        $this->dropTable('customers');
    }
}
