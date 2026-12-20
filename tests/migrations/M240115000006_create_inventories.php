<?php

declare(strict_types=1);

/**
 * Test migration: inventory table for M27 counters / optimistic locking.
 */
final class M240115000006_create_inventories extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('inventories', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'quantity' => $this->integer()->notNull()->defaultValue(0),
            'version' => $this->integer()->notNull()->defaultValue(1),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('inventories');
    }
}
