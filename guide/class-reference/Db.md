# Oikaze\Db

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ActiveQuery](./Db/ActiveQuery.md) | class | Query bound to an ActiveRecord model class; results are hydrated models |
| [ActiveRecord](./Db/ActiveRecord.md) | abstract class | Yii2-like Active Record. Attributes are discovered from the table schema; relations are declared as get{Relation}() methods returning hasMany/belongsTo |
| [Column](./Db/Column.md) | class | A single column definition used by {@see \Oikaze\Db\Migration} helpers. Returned by e.g. `$this->primaryKey()`, `$this->string(128)` |
| [ColumnSchema](./Db/ColumnSchema.md) | class | Introspected column metadata |
| [Command](./Db/Command.md) | class | Executes raw SQL statements with bound parameters |
| [Connection](./Db/Connection.md) | class | PDO-based database connection with driver-aware quoting, lazy connect and nested transactions (outer transaction = BEGIN, inner = SAVEPOINT) |
| [DbException](./Db/DbException.md) | class | Database exception wrapping PDO errors, carrying the SQL for debugging |
| [Migration](./Db/Migration.md) | abstract class | Base class for migrations. Subclasses implement up()/down() |
| [Migrator](./Db/Migrator.md) | class | Applies migration classes from a directory, keeping versions in a history table. Migrations run in ascending file-name order; each one is executed inside a transaction |
| [MySqlSchema](./Db/MySqlSchema.md) | class | MySQL / MariaDB schema introspection via information_schema (M27: foreign keys, secondary indexes and comments are now loaded). The SQL templates are public static methods so tests can verify them without a live server |
| [PgsqlSchema](./Db/PgsqlSchema.md) | class | PostgreSQL schema introspection (M27) via information_schema / pg_catalog. The SQL templates are exposed as public static methods so they can be checked in tests without a live server (same approach as MySqlSchema) |
| [Query](./Db/Query.md) | class | Fluent SELECT query builder executed through the connection (data-only results) |
| [QueryBuilder](./Db/QueryBuilder.md) | class | Compiles a fluent query into SQL + bound parameters |
| [RelationLoader](./Db/RelationLoader.md) | class | Internal engine for eager loading (`ActiveQuery::with()`, M18) and junction-table relations (`ActiveQuery::viaTable()`) |
| [Schema](./Db/Schema.md) | abstract class | Base class for schema introspection; caches loaded TableSchema objects |
| [SchemaBuilder](./Db/SchemaBuilder.md) | class | DDL builder executing schema operations (used by {@see \Oikaze\Db\Migration}) |
| [SchemaNotFoundException](./Db/SchemaNotFoundException.md) | class | Thrown when a table or column cannot be found in the schema |
| [Seeder](./Db/Seeder.md) | abstract class | Base class for seeders (M40): |
| [SoftDeletes](./Db/SoftDeletes.md) | trait | Soft deletes (M43). Attach to an ActiveRecord whose table has a `deleted_at` (integer timestamp) column: |
| [SqliteSchema](./Db/SqliteSchema.md) | class | SQLite schema introspection via PRAGMA statements |
| [StaleObjectException](./Db/StaleObjectException.md) | class | Optimistic locking (M27) throws this when a concurrent update already bumped the version column of the record being updated |
| [TableSchema](./Db/TableSchema.md) | class | Introspected table metadata (used by ActiveRecord and Soyokaze) |
