# class Oikaze\Db\DbException

Database exception wrapping PDO errors, carrying the SQL for debugging

```php
DbException extends Exception implements Stringable, Throwable
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$errorInfo: array` |  |
| `$rawSql: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $message, string $rawSql = '', array $errorInfo = …, ?Throwable $previous = null)` | — |
