# class Oikaze\Queue\RedisQueueDriver

Redis-backed queue driver (M28, requires ext-redis). Keys per queue:

```php
RedisQueueDriver implements QueueDriverInterface
```

```php
namespace Oikaze\Queue;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$signingKey: ?string` | HMAC signing key for payload envelopes |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Redis $redis)` | — |
| `->claim(string $queue) : ?array` | — |
| `->complete(string|int $id) : void` | — |
| `->fail(string|int $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5) : bool` | — |
| `->prune(int $olderThanDays = 7, ?array $statuses = null) : int` | — |
| `->push(object $job, string $queue = 'default', ?DateTimeInterface $availableAt = null, int $maxAttempts = 3) : int` | — |
| `->recoverReservations(string $queue) : int` | 監査修正: ワーカークラッシュで working リストに残った未処理ジョブを jobs へ戻す(rPopLPush の atomic move 後に失われないようにする)。 複数ワーカー同時に実行中のときの呼び出しは禁止(二重実行の可能性)。 |
| `->retryFailed(string|int|null $id = null) : int` | — |
| `->workingBacklog(string $queue) : int` | Working リストの残数(監視用)。 |
