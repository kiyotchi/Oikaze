# class Oikaze\Log\DbTarget

Database target: appends log entries to a `log` table (M28). The table is created lazily by ensureTable(); on any DB failure the entry degrades to error_log() so logging itself never breaks the request

```php
DbTarget implements TargetInterface
```

```php
namespace Oikaze\Log;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$connection: ?Oikaze\Db\Connection` |  |
| `$except: array` |  |
| `$levels: ?array` |  |
| `$table: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->accepts(string $level, string $category) : bool` | Level whitelist + category blacklist filter |
| `->collect(string $level, string $category, string $message, array $context) : void` | log テーブルへの保存(失敗は error_log に縮退)(M28) |
| `->ensureTable() : void` | Creates the log table when it does not exist (run once at boot) |
