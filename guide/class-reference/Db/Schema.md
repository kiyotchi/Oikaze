# abstract class Oikaze\Db\Schema

Base class for schema introspection; caches loaded TableSchema objects

```php
Schema
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->getSchemaBuilder() : Oikaze\Db\SchemaBuilder` | — |
| `->getTableNames() : array` | — |
| `->getTableSchema(string $name) : ?Oikaze\Db\TableSchema` | — |
