# class Oikaze\Db\MySqlSchema

MySQL / MariaDB schema introspection via information_schema (M27: foreign keys, secondary indexes and comments are now loaded). The SQL templates are public static methods so tests can verify them without a live server

```php
MySqlSchema extends Schema
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `MySqlSchema::foreignKeysSql(string $table) : string` | — |
| `->getTableNames() : array` | — |
| `MySqlSchema::indexesSql(string $table) : string` | — |
