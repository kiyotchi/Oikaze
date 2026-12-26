# class Oikaze\Db\SchemaBuilder

DDL builder executing schema operations (used by {@see \Oikaze\Db\Migration})

```php
SchemaBuilder
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->addColumns(string $table, array $columns) : void` | — |
| `->addForeignKey(string $name, string $table, array $columns, string $refTable, array $refColumns, ?string $onDelete = null, ?string $onUpdate = null) : void` | Adds a named FOREIGN KEY constraint. SQLite cannot alter an existing table's constraints (declare the reference in createTable instead) |
| `->alterColumn(string $table, string $column, Oikaze\Db\Column $columnDefinition) : void` | Changes a column definition (type/NOT NULL/DEFAULT). MySQL: `MODIFY COLUMN` (full definition); PostgreSQL: `ALTER COLUMN TYPE` (type only — nullability/default need separate clauses; documented limit); SQLite: not supported without table recreation |
| `->columnToSql(string $name, Oikaze\Db\Column $column) : string` | Renders one column definition (`"name" TYPE [NOT NULL] [DEFAULT ...]`). Public for reuse by alterColumn-style operations and tests |
| `->createIndex(string $name, string $table, array $columns, bool $unique = false) : void` | — |
| `->createTable(string $table, array $columns) : void` | テーブルを作成する(Migration::createTable と同じ) |
| `->dropColumn(string $table, string $column) : void` | `DROP COLUMN` (SQLite 3.35+) |
| `->dropForeignKey(string $name, string $table) : void` | — |
| `->dropIndex(string $name, string $table) : void` | — |
| `->dropTable(string $table) : void` | テーブルを削除する |
| `->renameColumn(string $table, string $old, string $new) : void` | Supported on all three drivers (SQLite 3.25+) |
| `->renameTable(string $old, string $new) : void` | Supported on all three drivers |
| `->sqlAddColumn(string $table, string $name, Oikaze\Db\Column $column) : string` | Renders `ALTER TABLE <table> ADD COLUMN <def>` (MySQL: + `AFTER <after>`) |
| `->sqlAddForeignKey(string $name, string $table, array $columns, string $refTable, array $refColumns, ?string $onDelete = null, ?string $onUpdate = null) : string` | — |
| `->sqlAlterColumn(string $table, string $column, Oikaze\Db\Column $columnDefinition) : string` | — |
| `->sqlCommentOnColumn(string $table, string $name, string $comment) : string` | PostgreSQL の `COMMENT ON COLUMN` 文(MySQL は inline・SQLite は非対応)。 |
| `->sqlDropColumn(string $table, string $column) : string` | — |
| `->sqlDropForeignKey(string $name, string $table) : string` | — |
| `->sqlRenameColumn(string $table, string $old, string $new) : string` | — |
| `->sqlRenameTable(string $old, string $new) : string` | — |
| `->sqlTruncateTable(string $table) : string` | — |
| `->truncateTable(string $table) : void` | SQLite: `DELETE FROM` (no TRUNCATE); MySQL / PostgreSQL: `TRUNCATE TABLE` |
