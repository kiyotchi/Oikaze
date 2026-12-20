<?php

declare(strict_types=1);

/**
 * Test migration: soft-deletable posts (M43).
 */
final class M240115000008_create_soft_posts extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('soft_posts', [
            'id' => $this->primaryKey(),
            'title' => $this->string(120)->notNull(),
            'deleted_at' => $this->softDeletes(),
        ]);
    }

    public function down(): void
    {
        $this->dropTable('soft_posts');
    }
}
