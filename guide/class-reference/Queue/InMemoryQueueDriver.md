# class Oikaze\Queue\InMemoryQueueDriver

Process-local queue driver for tests and tooling (M28). Nothing is persisted; a serialized payload round-trips through memory only. Cloning the driver keeps the store shared? — no: state is per-instance; create one instance and pass it to both Pusher and Worker in tests

```php
InMemoryQueueDriver implements QueueDriverInterface
```

```php
namespace Oikaze\Queue;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$jobs: array` |  |
| `$retryBaseDelay: int` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->claim(string $queue) : ?array` | — |
| `->complete(string|int $id) : void` | — |
| `->countByStatus(string $status, string $queue = '') : int` | — |
| `->fail(string|int $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5) : bool` | — |
| `->prune(int $olderThanDays = 7, ?array $statuses = null) : int` | — |
| `->push(object $job, string $queue = 'default', ?DateTimeInterface $availableAt = null, int $maxAttempts = 3) : int` | — |
| `->retryFailed(string|int|null $id = null) : int` | — |
