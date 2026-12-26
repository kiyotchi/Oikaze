# class Oikaze\Queue\DatabaseQueueDriver

Default driver over the `queue_job` table (M28). The SQL previously inlined in Pusher/Worker is consolidated here

```php
DatabaseQueueDriver implements QueueDriverInterface
```

```php
namespace Oikaze\Queue;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$signingKey: ?string` | HMAC signing key for payload envelopes (set from app secret in production) |
| `$table: string` |  |
| `$visibilityTimeout: int` | Seconds after which a 'running' reservation is considered abandoned (worker crash) and the job may be reclaimed |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $table = 'queue_job')` | — |
| `->claim(string $queue) : ?array` | — |
| `->complete(string|int $id) : void` | — |
| `->fail(string|int $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5) : bool` | — |
| `->prune(int $olderThanDays = 7, ?array $statuses = null) : int` | — |
| `->push(object $job, string $queue = 'default', ?DateTimeInterface $availableAt = null, int $maxAttempts = 3) : int` | — |
| `->retryFailed(string|int|null $id = null) : int` | — |
