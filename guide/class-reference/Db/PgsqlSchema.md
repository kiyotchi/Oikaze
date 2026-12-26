# class Oikaze\Db\PgsqlSchema

PostgreSQL schema introspection (M27) via information_schema / pg_catalog. The SQL templates are exposed as public static methods so they can be checked in tests without a live server (same approach as MySqlSchema)

```php
PgsqlSchema extends Schema
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `PgsqlSchema::columnsSql(string $table) : string` | — |
| `PgsqlSchema::foreignKeysSql(string $table) : string` | — |
| `->getTableNames() : array` | — |
| `PgsqlSchema::indexesSql(string $table) : string` | — |
| `PgsqlSchema::phpTypeOf(string $dbType, string $udtName = '') : string` | PostgreSQL type → Oikaze PHP type |
| `PgsqlSchema::primaryKeySql(string $table) : string` | — |
| `PgsqlSchema::tablesSql() : string` | — |
