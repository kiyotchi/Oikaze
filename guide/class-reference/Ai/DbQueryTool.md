# class Oikaze\Ai\DbQueryTool

SELECT-only DB tool with table whitelisting, meant for AI agents and Soyokaze context building. Anything other than a single SELECT statement against allowed tables is rejected

```php
DbQueryTool
```

```php
namespace Oikaze\Ai;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$maxRows: int` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Db\Connection $connection = null, int $maxRows = 50)` | — |
| `->context(string $sql, ?array $allowedTables = null) : string` | — |
| `->query(string $sql, ?array $allowedTables = null) : array` | — |
