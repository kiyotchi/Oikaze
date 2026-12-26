# class Oikaze\Db\QueryBuilder

Compiles a fluent query into SQL + bound parameters

```php
QueryBuilder
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->build(Oikaze\Db\Query $query) : array` | — |
| `->buildBatchInsert(string $table, array $rows) : array` | Builds a multi-row batch INSERT |
| `->buildDelete(string $table, array|string|null $condition = null) : array` | — |
| `->buildFrom(mixed $tables) : string` | — |
| `->buildInsert(string $table, array $row) : array` | Builds a single-row INSERT with bound parameters |
| `->buildJoins(array $joins) : array` | — |
| `->buildOrderBy(array $columns) : string` | — |
| `->buildSelect(array|string $columns) : string` | — |
| `->buildUpdate(string $table, array $columns, array|string|null $condition = null) : array` | — |
| `->buildUpdateCounters(string $table, array $counters, array|string|null $condition = null) : array` | Counter update: `SET col = col + :delta, ...` (M27) |
| `->buildWhereForValue(string $column, mixed $value, array $sqls, array $params) : void` | — |
| `->quoteColumnOf(mixed $column) : string` | — |
