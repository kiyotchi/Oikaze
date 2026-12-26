# class Oikaze\Queue\Scheduler

Cron-based task scheduler (M28). Tasks are registered on the app side (e.g. from a `schedule.php` loaded by `bin/oikaze schedule/run`):

```php
Scheduler
```

```php
namespace Oikaze\Queue;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$connection: ?Oikaze\Db\Connection` |  |
| `$lockTable: string` |  |
| `$tasks: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Db\Connection $connection = null)` | — |
| `->acquireLock(string $name) : bool` | Takes the run-once lock; public so commands / tests can probe it |
| `->call(string $name, string $cron, callable $callback) : void` | 指定時刻で実行するコールバックタスクを登録 |
| `->isDue(string $cron, ?DateTimeInterface $at = null) : bool` | Whether $cron matches $at (helper for commands / tests) |
| `->job(string $name, string $cron, object $job, string $queue = 'default') : void` | 指定時刻で Job をキュー投入するタスクを登録 |
| `->run(?DateTimeInterface $at = null) : array` | cron に一致するタスクのみ実行(ロック付き)(M28) |
| `->taskNames() : array` | — |
