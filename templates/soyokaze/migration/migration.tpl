<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

/**
 * Migration "%NAME%" (%VERSION%). The class name must stay identical to the
 * file name; rename the file only while it has not been applied yet.
 */
final class %VERSION% extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        // e.g.
        // $this->addColumns('posts', ['rating' => $this->integer()->defaultValue(0)]);
        // $this->addForeignKey('fk_post_user', 'posts', ['user_id'], 'users', ['id'], 'CASCADE');
        // $this->renameColumn('posts', 'body', 'content');
        // $this->renameTable('posts', 'articles');
    }

    public function down(): void
    {
        // e.g.
        // $this->dropForeignKey('fk_post_user', 'posts');
        // $this->dropColumn('posts', 'rating');
        // $this->dropTable('articles');
    }
}
