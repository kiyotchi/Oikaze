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

    // ---- live MySQL FK / index introspection (M70+ 回帰: 列ループが $name を
    // 上書きして loadForeignKeys/loadIndexes に最後の列名が渡るバグ) -------------

    /**
     * 環境変数 OIKAZE_MYSQL_DSN がある環境のみ実行(CI はスキップ)。
     */
    /**
     * M90: Yii2 相当 Column API — comment(MySQL inline / PgSQL 別文 / SQLite 無視)・
     * unsigned・append・after・新タイプ(smallInteger/double/money/binary/timestamp)。
     */
    public function testMysqlColumnApiCommentUnsignedAppend(): void
    {
        $builder = new SchemaBuilder(new Connection(['dsn' => 'mysql:host=localhost']));

        self::assertSame(
            "`name` TEXT NOT NULL COMMENT '宛先'",
            $builder->columnToSql('name', (new Column('text'))->notNull()->comment('宛先')),
        );
        self::assertSame(
            '`rating` INT UNSIGNED DEFAULT 0',
            $builder->columnToSql('rating', (new Column('integer'))->unsigned()->defaultValue(0)),
        );
        self::assertSame(
            "`id` SMALLINT NOT NULL",
            $builder->columnToSql('id', (new Column('smallInteger'))->notNull()),
        );
        self::assertSame(
            '`amount` DOUBLE', // MySQL: DOUBLE(PostgreSQL は DOUBLE PRECISION)
            $builder->columnToSql('amount', new Column('double')),
        );
        self::assertSame(
            '`amount` DECIMAL(19,4)',
            $builder->columnToSql('amount', new Column('money')),
        );
        self::assertSame(
            '`blob` BLOB', // MySQL。PostgreSQL は BYTEA(下で検証)
            $builder->columnToSql('blob', new Column('binary')),
        );
        self::assertSame(
            '"blob" BYTEA',
            (new SchemaBuilder(new Connection(['dsn' => 'pgsql:host=localhost'])))
                ->columnToSql('blob', new Column('binary')),
        );
        self::assertSame(
            '`updated` TIMESTAMP',
            $builder->columnToSql('updated', new Column('timestamp')),
        );
        self::assertSame(
            "`name` VARCHAR(100) COLLATE utf8mb4_bin",
            $builder->columnToSql('name', (new Column('string', length: 100))->append('COLLATE utf8mb4_bin')),
        );
        self::assertSame(
            "ALTER TABLE `posts` ADD COLUMN `note` TEXT COMMENT '備考' AFTER `title`",
            $builder->sqlAddColumn('posts', 'note', (new Column('text'))->comment('備考')->after('title')),
        );
        self::assertSame(
            "COMMENT ON COLUMN `posts`.`name` IS '名称'", // driver 既定はバッククォート(mysql 接続)
            $builder->sqlCommentOnColumn('posts', 'name', '名称'),
        );
    }

    public function testPgsqlAndSqliteIgnoreMysqlOnlyModifiers(): void
    {
        $pgBuild = new SchemaBuilder(new Connection(['dsn' => 'pgsql:host=localhost']));
        self::assertStringNotContainsString(
            'UNSIGNED',
            $pgBuild->columnToSql('rating', (new Column('integer'))->unsigned()->notNull()),
        );
        self::assertSame(
            '"name" TEXT NOT NULL', // PgSQL は comment を inline に出さない(CREATE 後に別文)
            $pgBuild->columnToSql('name', (new Column('text'))->notNull()->comment('宛先')),
        );

        $liteBuild = new SchemaBuilder(new Connection(['dsn' => 'sqlite::memory:']));
        $sql = $liteBuild->columnToSql('name', (new Column('text'))->notNull()->comment('宛先')->unsigned());
        self::assertSame('"name" TEXT NOT NULL', $sql);
    }

    public function testMySqlForeignKeyIndexIntrospection(): void
    {
        $dsn = (string) \getenv('OIKAZE_MYSQL_DSN');
        if ($dsn === '') {
            self::markTestSkipped('OIKAZE_MYSQL_DSN is not set; live MySQL introspection test skipped.');
        }

        $connection = new Connection([
            'dsn' => $dsn,
            'username' => (string) (\getenv('OIKAZE_MYSQL_USER') ?: ''),
            'password' => (string) (\getenv('OIKAZE_MYSQL_PASS') ?: ''),
        ]);
        $schema = $connection->getSchema();
        $connection->createCommand()->setSql('DROP TABLE IF EXISTS `oikaze_fk_children`')->execute();
        $connection->createCommand()->setSql('DROP TABLE IF EXISTS `oikaze_fk_parents`')->execute();

        try {
            $connection->createCommand()->setSql(
                'CREATE TABLE `oikaze_fk_parents` (`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(80))'
            )->execute();
            $connection->createCommand()->setSql(
                'CREATE TABLE `oikaze_fk_children` ('
                . ' `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,'
                . ' `title` VARCHAR(80) NOT NULL,'
                . ' `parent_id` INT NULL)'
            )->execute();
            $connection->createCommand()->setSql(
                'ALTER TABLE `oikaze_fk_children` ADD COLUMN `created_at` DATETIME NULL'
            )->execute();
            $connection->createCommand()->setSql(
                'ALTER TABLE `oikaze_fk_children` ADD CONSTRAINT `fk_children_parent`'
                . ' FOREIGN KEY (`parent_id`) REFERENCES `oikaze_fk_parents` (`id`) ON DELETE SET NULL'
            )->execute();
            $connection->createCommand()->setSql(
                'CREATE INDEX `idx_children_title` ON `oikaze_fk_children` (`title`)'
            )->execute();

            // 列が複数あるテーブルでも FK・索引が列数の影響を受けず取得できること
            $children = $schema->getTableSchema('oikaze_fk_children');
            self::assertNotNull($children);
            self::assertCount(1, $children->foreignKeys);
            self::assertSame(
                ['columns' => ['parent_id'], 'refTable' => 'oikaze_fk_parents', 'refColumns' => ['id']],
                $children->foreignKeys[0],
            );
            self::assertContains('idx_children_title', $children->indexes);
        } finally {
            $connection->createCommand()->setSql('DROP TABLE IF EXISTS `oikaze_fk_children`')->execute();
            $connection->createCommand()->setSql('DROP TABLE IF EXISTS `oikaze_fk_parents`')->execute();
        }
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
