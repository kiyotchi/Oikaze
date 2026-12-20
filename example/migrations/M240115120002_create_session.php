<?php

declare(strict_types=1);

/**
 * Example migration: session table for DbSession.
 */
final class M240115120002_create_session extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('session', [
            'id' => $this->stringPrimaryKey()->unique(),
            'expire' => $this->integer()->notNull(),
            'data' => $this->text()->notNull()->defaultValue(''),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('session');
    }
}
