<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Column;
use Oikaze\Db\Connection;
use Oikaze\Db\MySqlSchema;
use Oikaze\Db\PgsqlSchema;
use Oikaze\Db\QueryBuilder;
use Oikaze\Db\Query;
use Oikaze\Db\SchemaBuilder;
use Oikaze\Db\SqliteSchema;
use PHPUnit\Framework\TestCase;

/**
 * M27: PostgreSQL schema, MySQL FK/index introspection SQL, migration
 * operations (SQLite live + MySQL/PgSQL SQL generation) and `distinct()`.
 */
final class SchemaOpsTest extends TestCase
{
    // ---- schema driver selection / tablePrefix --------------------------------

    public function testSchemaSelectionPerDriver(): void
    {
        self::assertInstanceOf(PgsqlSchema::class, (new Connection(['dsn' => 'pgsql:host=localhost']))->getSchema());
        self::assertInstanceOf(MySqlSchema::class, (new Connection(['dsn' => 'mysql:host=localhost']))->getSchema());
        self::assertInstanceOf(SqliteSchema::class, (new Connection(['dsn' => 'sqlite::memory:']))->getSchema());

        $connection = new Connection(['dsn' => 'oci:whatever']);
        $this->expectException(\Oikaze\Db\DbException::class);
        $this->expectExceptionMessage('Unsupported driver');
        $connection->getSchema();
    }

    public function testTablePrefixQuoting(): void
    {
        $connection = new Connection(['dsn' => 'mysql:host=localhost', 'tablePrefix' => 'app_']);

        self::assertSame('`app_users`', $connection->quoteTableName('{{%users}}'));
        self::assertSame('`users`', $connection->quoteTableName('{{users}}'));
        self::assertSame('`users`', $connection->quoteTableName('users'));
    }

    // ---- PostgreSQL schema SQL templates ----------------------------------------

    public function testPgsqlSchemaSqlTemplates(): void
    {
        self::assertStringContainsString('information_schema.COLUMNS', PgsqlSchema::columnsSql('orders'));
        self::assertStringContainsString('PRIMARY KEY', PgsqlSchema::primaryKeySql('orders'));
        self::assertStringContainsString('constraint_column_usage', PgsqlSchema::foreignKeysSql('orders'));
        self::assertStringContainsString('pg_indexes', PgsqlSchema::indexesSql('orders'));
        self::assertStringContainsString('pg_tables', PgsqlSchema::tablesSql());
    }

    public function testPgsqlTypeMapping(): void
    {
        self::assertSame('integer', PgsqlSchema::phpTypeOf('integer'));
        self::assertSame('integer', PgsqlSchema::phpTypeOf('bigint', 'int8'));
        self::assertSame('float', PgsqlSchema::phpTypeOf('numeric', 'numeric'));
        self::assertSame('float', PgsqlSchema::phpTypeOf('double precision', 'float8'));
        self::assertSame('boolean', PgsqlSchema::phpTypeOf('boolean', 'bool'));
        self::assertSame('string', PgsqlSchema::phpTypeOf('character varying(255)', 'varchar'));
        self::assertSame('string', PgsqlSchema::phpTypeOf('uuid', 'uuid'));
    }

    // ---- MySQL FK / index introspection SQL ---------------------------------------

    public function testMySqlSchemaIntrospectionSql(): void
    {
        self::assertStringContainsString('information_schema.KEY_COLUMN_USAGE', MySqlSchema::foreignKeysSql('orders'));
        self::assertStringContainsString('REFERENCED_TABLE_NAME IS NOT NULL', MySqlSchema::foreignKeysSql('orders'));
        self::assertStringContainsString('information_schema.STATISTICS', MySqlSchema::indexesSql('orders'));
        self::assertStringContainsString("INDEX_NAME <> 'PRIMARY'", MySqlSchema::indexesSql('orders'));
    }

    // ---- MySQL migration op SQL generation -----------------------------------------

    public function testMySqlMigrationOpSql(): void
    {
        $builder = new SchemaBuilder(new Connection(['dsn' => 'mysql:host=localhost']));

        self::assertSame(
            'ALTER TABLE `posts` ADD CONSTRAINT `fk_post_user` FOREIGN KEY (`user_id`)'
            . ' REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL',
            $builder->sqlAddForeignKey('fk_post_user', 'posts', ['user_id'], 'users', ['id'], 'cascade', 'set null'),
        );
        self::assertSame(
            'ALTER TABLE `posts` DROP FOREIGN KEY `fk_post_user`',
            $builder->sqlDropForeignKey('fk_post_user', 'posts'),
        );
        self::assertSame(
            'ALTER TABLE `posts` RENAME COLUMN `body` TO `content`',
            $builder->sqlRenameColumn('posts', 'body', 'content'),
        );
        self::assertSame(
            'ALTER TABLE `posts` DROP COLUMN `rating`',
            $builder->sqlDropColumn('posts', 'rating'),
        );
        self::assertSame(
            'ALTER TABLE `posts` MODIFY COLUMN `rating` INT NOT NULL',
            $builder->sqlAlterColumn('posts', 'rating', new Column('integer', notNull: true)),
        );
        self::assertSame(
            'ALTER TABLE `posts` RENAME TO `articles`',
            $builder->sqlRenameTable('posts', 'articles'),
        );
        self::assertSame('TRUNCATE TABLE `posts`', $builder->sqlTruncateTable('posts'));
    }

    public function testPgsqlMigrationOpSql(): void
    {
        $builder = new SchemaBuilder(new Connection(['dsn' => 'pgsql:host=localhost']));

        self::assertSame(
            'ALTER TABLE "posts" ADD CONSTRAINT "fk_post_user" FOREIGN KEY ("user_id")'
            . ' REFERENCES "users" ("id") ON DELETE RESTRICT',
            $builder->sqlAddForeignKey('fk_post_user', 'posts', ['user_id'], 'users', ['id'], 'RESTRICT'),
        );
        self::assertSame(
            'ALTER TABLE "posts" DROP CONSTRAINT "fk_post_user"',
            $builder->sqlDropForeignKey('fk_post_user', 'posts'),
        );
        self::assertStringContainsString(
            'ALTER COLUMN "rating" TYPE BIGINT',
            $builder->sqlAlterColumn('posts', 'rating', new Column('bigInteger')),
        );
        self::assertSame('TRUNCATE TABLE "posts"', $builder->sqlTruncateTable('posts'));
    }

    // ---- SQLite migration operations (live) -----------------------------------------

    private function liveSqlite(): Connection
    {
        $connection = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m27-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);

        $builder = new SchemaBuilder($connection);
        $builder->createTable('widgets', [
            'id' => new Column('pk'),
            'name' => new Column('string', length: 100, notNull: true),
            'rating' => new Column('integer'),
        ]);
        $connection->createCommand()
            ->setSql("INSERT INTO \"widgets\" (\"name\", \"rating\") VALUES ('first widget', 5)")
            ->execute();
        $connection->createCommand()
            ->setSql("INSERT INTO \"widgets\" (\"name\", \"rating\") VALUES ('second widget', 7)")
            ->execute();

        return $connection;
    }

    public function testSqliteRenameTableAndTruncate(): void
    {
        $db = $this->liveSqlite();
        $builder = new SchemaBuilder($db);

        $builder->renameTable('widgets', 'gadgets');
        self::assertNotContains('widgets', $db->getSchema()->getTableNames());
        self::assertContains('gadgets', $db->getSchema()->getTableNames());
        self::assertSame(2, $db->createCommand()->setSql('SELECT COUNT(*) FROM "gadgets"')->queryScalar());

        $builder->truncateTable('gadgets');
        self::assertSame(0, $db->createCommand()->setSql('SELECT COUNT(*) FROM "gadgets"')->queryScalar());
    }

    public function testSqliteRenameAndDropColumn(): void
    {
        $db = $this->liveSqlite();
        $builder = new SchemaBuilder($db);

        $builder->renameColumn('widgets', 'rating', 'score');
        $names = $db->createCommand()->setSql('PRAGMA table_info("widgets")')->queryColumn(1);
        self::assertContains('score', $names);
        self::assertNotContains('rating', $names);
        self::assertSame(
            5,
            $db->createCommand()->setSql('SELECT "score" FROM "widgets" WHERE "name" = \'first widget\'')->queryScalar(),
        );

        $builder->dropColumn('widgets', 'score');
        $names = $db->createCommand()->setSql('PRAGMA table_info("widgets")')->queryColumn(1);
        self::assertNotContains('score', $names);
    }

    public function testSqliteUnsupportedOperationsThrow(): void
    {
        $db = $this->liveSqlite();
        $builder = new SchemaBuilder($db);

        try {
            $builder->sqlAlterColumn('widgets', 'rating', new Column('bigInteger'));
            self::fail('alterColumn must be rejected on SQLite.');
        } catch (\Oikaze\Db\DbException $e) {
            self::assertStringContainsString('SQLite', $e->getMessage());
        }

        try {
            $builder->sqlAddForeignKey('fk_widgets_user', 'widgets', ['user_id'], 'users', ['id']);
            self::fail('addForeignKey must be rejected on SQLite.');
        } catch (\Oikaze\Db\DbException $e) {
            self::assertStringContainsString('SQLite', $e->getMessage());
        }

        try {
            $builder->sqlDropForeignKey('fk_widgets_user', 'widgets');
            self::fail('dropForeignKey must be rejected on SQLite.');
        } catch (\Oikaze\Db\DbException $e) {
            self::assertStringContainsString('SQLite', $e->getMessage());
        }
    }

    // ---- distinct ------------------------------------------------------------------

    public function testQueryDistinct(): void
    {
        $db = $this->liveSqlite();

        $query = new Query($db);
        $query->select = ['name'];
        $query->from = 'widgets';
        $query->distinct();

        [$sql, $params] = (new QueryBuilder($db))->build($query);
        self::assertSame('SELECT DISTINCT "name" FROM "widgets"', $sql);
        self::assertSame([], $params);
    }
}
