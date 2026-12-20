<?php

declare(strict_types=1);

namespace Oikaze\Queue;

/**
 * Redis-backed queue driver (M28, requires ext-redis). Keys per queue:
 *
 *   oikaze:queue:<q>:counter   INCR job id
 *   oikaze:queue:<q>:jobs      LIST of pending job envelopes (JSON)
 *   oikaze:queue:<q>:delayed   ZSET id => available_at (retry / deferred)
 *   oikaze:queue:<q>:reserved  HASH id => claimed envelope
 *   oikaze:queue:<q>:failed    HASH id => envelope (with last_error)
 *
 * The constructor accepts a \Redis instance so callers can configure it
 * (host/port/auth/db); pass null to get the default localhost connection.
 */
final class RedisQueueDriver implements QueueDriverInterface
{
    private readonly \Redis $redis;

    private string $prefix = 'oikaze:queue:';

    /** @param \Redis $redis connected client instance */
    /** HMAC signing key for payload envelopes. */
    public ?string $signingKey = null;

    public function __construct(\Redis $redis)
    {
        $this->redis = $redis;
    }

    public function push(object $job, string $queue = 'default', ?\DateTimeInterface $availableAt = null, int $maxAttempts = 3): int
    {
        if (!$job instanceof JobInterface) {
            throw new \Oikaze\Base\InvalidConfigException('Queued objects must implement ' . JobInterface::class . '.');
        }

        $id = (int) $this->redis->incr($this->prefix . $queue . ':counter');
        $envelope = json_encode([
            'id' => $id,
            'payload' => PayloadSigner::sign(serialize($job), $this->signingKey),
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
        ], JSON_UNESCAPED_SLASHES) ?: throw new \RuntimeException('Cannot serialize the job envelope.');

        if ($availableAt !== null && $availableAt->getTimestamp() > time()) {
            $this->redis->zAdd($this->key($queue, 'delayed'), $availableAt->getTimestamp(), $envelope);
        } else {
            $this->redis->lPush($this->key($queue, 'jobs'), $envelope);
        }

        return $id;
    }

    public function claim(string $queue): ?array
    {
        $this->promoteDelayed($queue);

        /** @var string|false $envelope */
        $envelope = $this->redis->rPopLPush($this->key($queue, 'jobs'), $this->key($queue, 'working'));
        if ($envelope === false || $envelope === '') {
            return null;
        }

        /** @var array<string, mixed>|null $data */
        $data = json_decode((string) $envelope, true);
        if (!is_array($data)) {
            // 監査修正: 解析不能なペイロードは jobs に戻さず working からも除去
            $this->redis->lRem($this->key($queue, 'working'), (string) $envelope, 1);

            return null;
        }
        $this->redis->hSet($this->key($queue, 'reserved'), (string) $data['id'], (string) $envelope);
        $this->redis->lRem($this->key($queue, 'working'), (string) $envelope, 1);

        return [
            'id' => (int) $data['id'],
            'payload' => (string) $data['payload'],
            'attempts' => (int) $data['attempts'],
            'max_attempts' => (int) $data['max_attempts'],
        ];
    }

    /**
     * 監査修正: ワーカークラッシュで working リストに残った未処理ジョブを
     * jobs へ戻す(rPopLPush の atomic move 後に失われないようにする)。
     * 複数ワーカー同時に実行中のときの呼び出しは禁止(二重実行の可能性)。
     *
     * @return int 復帰させたジョブ数
     */
    public function recoverReservations(string $queue): int
    {
        $restored = 0;
        $workingKey = $this->key($queue, 'working');
        while (($envelope = $this->redis->rPop($workingKey)) !== false && $envelope !== '') {
            $this->redis->lPush($this->key($queue, 'jobs'), (string) $envelope);
            $restored++;
        }

        return $restored;
    }

    /** Working リストの残数(監視用)。 */
    public function workingBacklog(string $queue): int
    {
        return (int) $this->redis->lLen($this->key($queue, 'working'));
    }

    public function complete(int|string $id): void
    {
        // envelopes are stored per-queue; try every known queue key pattern
        foreach ($this->keys(':reserved') as $redisKey) {
            if ($this->redis->hDel($redisKey, (string) $id)) {
                return;
            }
        }
    }

    public function fail(int|string $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5): bool
    {
        foreach ($this->keys(':reserved') as $redisKey) {
            if (!$this->redis->hExists($redisKey, (string) $id)) {
                continue;
            }
            $queue = $this->queueOf($redisKey, 'reserved');
            /** @var string|false $envelope */
            $envelope = $this->redis->hGet($redisKey, (string) $id);
            $this->redis->hDel($redisKey, (string) $id);
            if ($envelope === false) {
                return false;
            }
            /** @var array<string, mixed>|null $data */
            $data = json_decode((string) $envelope, true);
            if (!is_array($data)) {
                return false;
            }
            $data['attempts'] = $attempts + 1;

            if ($data['attempts'] < max((int) $data['attempts'], $maxAttempts)) {
                $delay = min(3600, $retryBaseDelay * (2 ** (int) $data['attempts']) / 2);
                $this->redis->zAdd($this->key($queue, 'delayed'), time() + (int) max(1, $delay), (string) json_encode($data, JSON_UNESCAPED_SLASHES));

                return true;
            }

            $data['last_error'] = $error;
            $data['failed_at'] = time(); // 監査修正: prune が failed_at を要求するため記録
            $this->redis->hSet($this->key($queue, 'failed'), (string) $id, (string) json_encode($data, JSON_UNESCAPED_SLASHES));

            return false;
        }

        return false;
    }

    public function retryFailed(int|string|null $id = null): int
    {
        $requeued = 0;
        foreach ($this->keys(':failed') as $redisKey) {
            $queue = $this->queueOf($redisKey, 'failed');
            /** @var array<string, string> $entries */
            $entries = $this->redis->hGetAll($redisKey) ?: [];
            foreach ($entries as $entryId => $envelope) {
                if ($id !== null && (string) $id !== (string) $entryId) {
                    continue;
                }
                /** @var array<string, mixed>|null $data */
                $data = json_decode((string) $envelope, true);
                if (!is_array($data)) {
                    continue;
                }
                $data['attempts'] = 0;
                $this->redis->lPush($this->key($queue, 'jobs'), (string) json_encode($data, JSON_UNESCAPED_SLASHES));
                $this->redis->hDel($redisKey, (string) $entryId);
                $requeued++;
            }
        }

        return $requeued;
    }

    public function prune(int $olderThanDays = 7, ?array $statuses = null): int
    {
        $statuses ??= ['done', 'failed'];
        if (!in_array('failed', $statuses, true)) {
            return 0;  // only failed envelopes are retained by the Redis driver
        }

        $removed = 0;
        $boundary = time() - $olderThanDays * 86400;
        foreach ($this->keys(':failed') as $redisKey) {
            /** @var array<string, string> $entries */
            $entries = $this->redis->hGetAll($redisKey) ?: [];
            foreach ($entries as $entryId => $envelope) {
                $data = json_decode((string) $envelope, true);
                $failedAt = is_array($data) && isset($data['failed_at']) ? (int) $data['failed_at'] : 0;
                if ($failedAt > 0 && $failedAt < $boundary) {
                    $this->redis->hDel($redisKey, (string) $entryId);
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * @return list<string> redis keys of all queues matching a scope suffix
     */
    private function keys(string $scopeSuffix): array
    {
        $result = $this->redis->keys($this->prefix . '*' . $scopeSuffix);

        return is_array($result) ? array_map('strval', $result) : [];
    }

    private function promoteDelayed(string $queue): void
    {
        /** @var list<string> $due */
        $due = $this->redis->zRangeByScore($this->key($queue, 'delayed'), '-inf', (string) time()) ?: [];
        foreach ($due as $envelope) {
            if ($this->redis->zRem($this->key($queue, 'delayed'), (string) $envelope)) {
                $this->redis->lPush($this->key($queue, 'jobs'), (string) $envelope);
            }
        }
    }

    private function key(string $queue, string $scope): string
    {
        return $this->prefix . $queue . ':' . $scope;
    }

    /** e.g. "oikaze:queue:mails:reserved" → "mails" */
    private function queueOf(string $redisKey, string $scope): string
    {
        $suffix = ':' . $scope;
        if (str_ends_with($redisKey, $suffix)) {
            return (string) substr($redisKey, strlen($this->prefix), -strlen($suffix));
        }

        return 'default';
    }
}
