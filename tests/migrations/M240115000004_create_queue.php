<?php

declare(strict_types=1);

/**
 * Test migration: queue_job + worker_log tables.
 */
final class M240115000004_create_queue extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('queue_job', [
            'id' => $this->primaryKey(),
            'queue' => $this->string(64)->notNull()->defaultValue('default'),
            'payload' => $this->text()->notNull(),
            'status' => $this->string(16)->notNull()->defaultValue('pending'),
            'attempts' => $this->integer()->notNull()->defaultValue(0),
            'max_attempts' => $this->integer()->notNull()->defaultValue(3),
            'reserved_at' => $this->integer(),
            'available_at' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'last_error' => $this->text(),
        ]);

        $this->createTable('worker_log', [
            'id' => $this->primaryKey(),
            'label' => $this->string(120)->notNull(),
            'kind' => $this->string(16)->notNull()->defaultValue('done'),
            'created_at' => $this->integer()->notNull(),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('worker_log');
        $this->dropTable('queue_job');
    }
}
