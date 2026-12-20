<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Db\Connection;

/**
 * Default driver over the `queue_job` table (M28). The SQL previously
 * inlined in Pusher/Worker is consolidated here.
 */
final class DatabaseQueueDriver implements QueueDriverInterface
{
    /**
     * Seconds after which a 'running' reservation is considered abandoned
     * (worker crash) and the job may be reclaimed.
     */
    public int $visibilityTimeout = 300;

    /** HMAC signing key for payload envelopes (set from app secret in production). */
    public ?string $signingKey = null;

    public function __construct(
        private readonly Connection $connection,
        public readonly string $table = 'queue_job',
    ) {
    }

    public function push(object $job, string $queue = 'default', ?\DateTimeInterface $availableAt = null, int $maxAttempts = 3): int
    {
        if (!$job instanceof JobInterface) {
            throw new \Oikaze\Base\InvalidConfigException('Queued objects must implement ' . JobInterface::class . '.');
        }

        $this->connection->createCommand()
            ->setSql('INSERT INTO ' . $this->connection->quoteTableName($this->table)
                . ' (queue, payload, status, attempts, max_attempts, available_at, created_at)'
                . ' VALUES (:queue, :payload, :status, 0, :maxAttempts, :availableAt, :createdAt)')
            ->bindValues([
                'queue' => $queue,
                'payload' => PayloadSigner::sign(serialize($job), $this->signingKey),
                'status' => 'pending',
                'maxAttempts' => $maxAttempts,
                'availableAt' => $availableAt !== null ? $availableAt->getTimestamp() : time(),
                'createdAt' => time(),
            ])
            ->execute();

        return (int) $this->connection->getPdo()->lastInsertId();
    }

    public function claim(string $queue): ?array
    {
        // 監査修正: 可視性タイムアウト — ワーカー死亡で 'running' から再び
        // 取り込まれないジョブ(永久欠落)を防ぐ
        $staleBefore = time() - $this->visibilityTimeout;
        $row = $this->connection->createCommand()
            ->setSql('SELECT id, payload, attempts, max_attempts FROM '
                . $this->connection->quoteTableName($this->table)
                . " WHERE queue = :queue AND available_at <= :now"
                . " AND (status = 'pending' OR (status = 'running' AND reserved_at IS NOT NULL AND reserved_at <= :stale))"
                . ' ORDER BY id LIMIT 1')
            ->bindValues(['queue' => $queue, 'now' => time(), 'stale' => $staleBefore])
            ->queryOne();

        if ($row === null) {
            return null;
        }

        $claimed = $this->connection->createCommand()
            ->setSql('UPDATE ' . $this->connection->quoteTableName($this->table)
                . " SET status = 'running', reserved_at = :now WHERE id = :id"
                . " AND (status = 'pending' OR (status = 'running' AND reserved_at IS NOT NULL AND reserved_at <= :stale))")
            ->bindValues(['now' => time(), 'id' => $row['id'], 'stale' => $staleBefore])
            ->execute();

        if ($claimed === 0) {
            return $this->claim($queue); // claimed by another worker meanwhile
        }

        return [
            'id' => (int) $row['id'],
            'payload' => (string) $row['payload'],
            'attempts' => (int) $row['attempts'],
            'max_attempts' => (int) $row['max_attempts'],
        ];
    }

    public function complete(int|string $id): void
    {
        $this->connection->createCommand()
            ->setSql('UPDATE ' . $this->connection->quoteTableName($this->table)
                . " SET status = 'done', reserved_at = NULL WHERE id = :id")
            ->bindValues(['id' => $id])
            ->execute();
    }

    public function fail(int|string $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5): bool
    {
        $attempts++;

        if ($attempts < max($attempts, $maxAttempts)) {
            $delay = min(3600, $retryBaseDelay * (2 ** $attempts) / 2);
            $nextRun = time() + (int) max(1, $delay);

            $this->connection->createCommand()
                ->setSql('UPDATE ' . $this->connection->quoteTableName($this->table)
                    . " SET status = 'pending', attempts = :attempts, reserved_at = NULL,"
                    . ' available_at = :nextRun, last_error = :error WHERE id = :id')
                ->bindValues(['attempts' => $attempts, 'nextRun' => $nextRun, 'error' => $error, 'id' => $id])
                ->execute();

            return true;
        }

        $this->connection->createCommand()
            ->setSql('UPDATE ' . $this->connection->quoteTableName($this->table)
                . " SET status = 'failed', attempts = :attempts, reserved_at = NULL, last_error = :error WHERE id = :id")
            ->bindValues(['attempts' => $attempts, 'error' => $error, 'id' => $id])
            ->execute();

        return false;
    }

    public function retryFailed(int|string|null $id = null): int
    {
        $sql = 'UPDATE ' . $this->connection->quoteTableName($this->table)
            . " SET status = 'pending', attempts = 0, available_at = :now, reserved_at = NULL, last_error = NULL"
            . " WHERE status = 'failed'";
        $params = ['now' => time()];

        if ($id !== null) {
            $sql .= ' AND id = :id';
            $params['id'] = $id;
        }

        return $this->connection->createCommand()->setSql($sql)->bindValues($params)->execute();
    }

    public function prune(int $olderThanDays = 7, ?array $statuses = null): int
    {
        $statuses ??= ['done', 'failed'];
        $in = [];
        $params = ['boundary' => time() - $olderThanDays * 86400];
        foreach ($statuses as $i => $status) {
            $name = 's' . $i;
            $in[] = ':' . $name;
            $params[$name] = $status;
        }

        return $this->connection->createCommand()
            ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE status IN (' . implode(', ', $in) . ') AND created_at < :boundary')
            ->bindValues($params)
            ->execute();
    }
}
