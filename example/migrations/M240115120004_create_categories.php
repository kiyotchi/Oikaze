<?php

declare(strict_types=1);

/**
 * Example migration: categories table (relation demo / M10 relation generation).
 * デモ用の初期カテゴリもここで投入する。
 */
final class M240115120004_create_categories extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('categories', [
            'id' => $this->primaryKey(),
            'name' => $this->string(80)->notNull(),
            'created_at' => $this->dateTime(),
        ]);
        $this->batchInsert('categories', [
            ['name' => '技術', 'created_at' => '2026-12-23 00:00:00'],
            ['name' => '日常', 'created_at' => '2026-12-23 00:00:00'],
            ['name' => '連絡', 'created_at' => '2026-12-23 00:00:00'],
        ]);
    }

    public function down(): void
    {
        $this->dropTable('categories');
    }
}
