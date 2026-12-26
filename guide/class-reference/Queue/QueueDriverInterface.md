# interface Oikaze\Queue\QueueDriverInterface

Storage backend behind Pusher / Worker (M28). Bundled drivers: DatabaseQueueDriver (queue_job table), InMemoryQueueDriver (tests)

```php
QueueDriverInterface
```

```php
namespace Oikaze\Queue;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->claim(string $queue) : ?array` | Atomically claims the next pending job of $queue |
| `->complete(string|int $id) : void` | — |
| `->fail(string|int $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5) : bool` | Records a failure: schedules a retry with backoff or moves the job to the failed state. Returns true when the job will be retried |
| `->prune(int $olderThanDays = 7, ?array $statuses = null) : int` | Deletes jobs of the given statuses older than $olderThanDays |
| `->push(object $job, string $queue = 'default', ?DateTimeInterface $availableAt = null, int $maxAttempts = 3) : int` | Enqueues a job |
| `->retryFailed(string|int|null $id = null) : int` | Re-enqueues failed jobs (optionally one specific id). Returns the number of affected jobs |
