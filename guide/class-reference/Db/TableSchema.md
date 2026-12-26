# class Oikaze\Db\TableSchema

Introspected table metadata (used by ActiveRecord and Soyokaze)

```php
TableSchema
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$columns: array` |  |
| `$foreignKeys: array` |  |
| `$indexes: array` |  |
| `$name: string` |  |
| `$primaryKey: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name, array $columns, array $primaryKey = …, array $foreignKeys = …, array $indexes = …)` | — |
| `->getColumn(string $name) : ?Oikaze\Db\ColumnSchema` | — |
| `->getColumnNames() : array` | — |
