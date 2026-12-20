<?php

declare(strict_types=1);

/**
 * 静的テンプレート テストアプリ: orders テーブル（customers へのリレーション用）。
 */
final class M261217120001_create_orders extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('orders', [
            'id' => $this->primaryKey(),
            'customer_id' => $this->integer()->notNull(),
            'item' => $this->string(120)->notNull(),
            'point' => $this->integer()->notNull()->defaultValue(0),
            'ordered_at' => $this->dateTime(),
        ]);

        $this->createIndex('idx_orders_customer_id', 'orders', ['customer_id']);
    }

    public function down(): void
    {
        $this->dropTable('orders');
    }
}
