<?php

declare(strict_types=1);

/**
 * Test migration: revisions table (optimistic-lock target for M62 tests).
 */
final class M240115000009_create_revisions extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('revisions', [
            'id' => $this->primaryKey(),
            'label' => $this->string(120)->notNull(),
            'version' => $this->integer()->notNull()->defaultValue(1),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('revisions');
    }
}
