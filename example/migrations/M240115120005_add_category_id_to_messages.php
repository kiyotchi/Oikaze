<?php

declare(strict_types=1);

/**
 * Example migration: FK messages.category_id → categories.id.
 *
 * SQLite は既存テーブルへの制約追加ができないため、ALTER TABLE ADD COLUMN の
 * REFERENCES 句で宣言する（NULL 許容が条件）。MySQL/MariaDB は addForeignKey()。
 */
final class M240115120005_add_category_id_to_messages extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        if ($this->connection->getDriverName() === 'sqlite') {
            $this->addColumns('messages', [
                'category_id' => new \Oikaze\Db\Column('INTEGER REFERENCES categories(id)'),
            ]);

            return;
        }

        $this->addColumns('messages', ['category_id' => new \Oikaze\Db\Column('integer')]);
        $this->addForeignKey(
            'fk_messages_category',
            'messages',
            ['category_id'],
            'categories',
            ['id'],
            'SET NULL',
        );
    }

    public function down(): void
    {
        if ($this->connection->getDriverName() === 'sqlite') {
            $this->dropColumn('messages', 'category_id');

            return;
        }

        $this->dropForeignKey('fk_messages_category', 'messages');
        $this->dropColumn('messages', 'category_id');
    }
}
