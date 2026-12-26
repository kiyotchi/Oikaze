# class Oikaze\Queue\Pusher

Enqueues serializable jobs (M28: storage is delegated to a {@see QueueDriverInterface}; both a driver instance and a plain Connection — the legacy database queue — are accepted)

```php
Pusher
```

```php
namespace Oikaze\Queue;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Queue\QueueDriverInterface|Oikaze\Db\Connection $driverOrConnection, string $table = 'queue_job')` | — |
| `->push(object $job, string $queue = 'default', ?DateTimeInterface $availableAt = null, int $maxAttempts = 3) : int` | ジョブをキューに投入(availableAt/maxAttempts 付き) |
