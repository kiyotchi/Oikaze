<?php

declare(strict_types=1);

/**
 * Example migration: queue_job table for the worker.
 */
final class M240115120003_create_queue extends \Oikaze\Db\Migration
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
    }

    public function down(): void
    {
        $this->dropTable('queue_job');
    }
}
