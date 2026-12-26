# Oikaze\Queue

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [CronExpression](./CronExpression.md) | class | Five-field cron expression matcher (M28): minute hour day-of-month month day-of-week (0 = Sunday), with stars, lists (`,`), ranges (`-`) and steps (star slash n) |
| [DatabaseQueueDriver](./DatabaseQueueDriver.md) | class | Default driver over the `queue_job` table (M28). The SQL previously inlined in Pusher/Worker is consolidated here |
| [InMemoryQueueDriver](./InMemoryQueueDriver.md) | class | Process-local queue driver for tests and tooling (M28). Nothing is persisted; a serialized payload round-trips through memory only. Cloning the driver keeps the store shared? — no: state is per-instance; create one instance and pass it to both Pusher and Worker in tests |
| [JobInterface](./JobInterface.md) | interface | A queued job. Implementations must be serializable (@see \Serializable-ish), so store only simple properties (no closures) |
| [JobTimeoutException](./JobTimeoutException.md) | class | When a job exceeded its time budget |
| [PayloadSigner](./PayloadSigner.md) | class | HMAC-signed queue payloads (監査修正)。 |
| [Pusher](./Pusher.md) | class | Enqueues serializable jobs (M28: storage is delegated to a {@see QueueDriverInterface}; both a driver instance and a plain Connection — the legacy database queue — are accepted) |
| [QueueDriverInterface](./QueueDriverInterface.md) | interface | Storage backend behind Pusher / Worker (M28). Bundled drivers: DatabaseQueueDriver (queue_job table), InMemoryQueueDriver (tests) |
| [RedisQueueDriver](./RedisQueueDriver.md) | class | Redis-backed queue driver (M28, requires ext-redis). Keys per queue: |
| [Scheduler](./Scheduler.md) | class | Cron-based task scheduler (M28). Tasks are registered on the app side (e.g. from a `schedule.php` loaded by `bin/oikaze schedule/run`): |
| [Worker](./Worker.md) | class | Queue worker (M28: storage is delegated to a {@see QueueDriverInterface}; both a driver instance and a plain Connection — the legacy database queue — are accepted) |
