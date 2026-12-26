# class Oikaze\Queue\Worker

Queue worker (M28: storage is delegated to a {@see QueueDriverInterface}; both a driver instance and a plain Connection — the legacy database queue — are accepted)

```php
Worker
```

```php
namespace Oikaze\Queue;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$container: ?Oikaze\Di\Container` |  |
| `$logger: ?Psr\Log\LoggerInterface` |  |
| `$retryBaseDelay: int` | base delay for exponential retries (seconds): delay = base * 2^attempts |
| `$signingKey: ?string` | HMAC key for payload verification (fail-closed when set).監査修正 |
| `$stopCondition: ?Closure` | optional external stop predicate, checked between jobs |
| `$terminating: bool` | graceful stop requested (set by signal handlers / stop()) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Queue\QueueDriverInterface|Oikaze\Db\Connection $driverOrConnection, ?Oikaze\Di\Container $container = null, ?Psr\Log\LoggerInterface $logger = null, string $table = 'queue_job')` | — |
| `->getDriver() : Oikaze\Queue\QueueDriverInterface` | — |
| `->listen(array $queues = …, int $sleepSeconds = 5, ?int $maxJobs = null, ?int $timeoutSeconds = 60) : int` | ジョブを処理するロングループ(SIGTERM graceful)(M5) |
| `->prune(int $olderThanDays = 7, ?array $statuses = null) : int` | Deletes rows of the given statuses older than N days |
| `->retryFailed(string|int|null $id = null) : int` | Re-enqueues failed jobs (optionally a specific id) |
| `->runOne(string $queue = 'default', ?int $timeoutSeconds = 60) : bool` | キューから 1 件取得して実行する |
| `->stop() : void` | 現在のジョブ完了後に worker を停める |
