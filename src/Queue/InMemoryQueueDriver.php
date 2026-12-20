<?php

declare(strict_types=1);

namespace Oikaze\Queue;

/**
 * Process-local queue driver for tests and tooling (M28). Nothing is
 * persisted; a serialized payload round-trips through memory only. Cloning
 * the driver keeps the store shared? — no: state is per-instance; create one
 * instance and pass it to both Pusher and Worker in tests.
 */
class InMemoryQueueDriver implements QueueDriverInterface
{
    public int $retryBaseDelay = 5;

    /** @var array<int, array<string, mixed>> job id => envelope */
    public array $jobs = [];

    private int $nextId = 1;

    public function push(object $job, string $queue = 'default', ?\DateTimeInterface $availableAt = null, int $maxAttempts = 3): int
    {
        if (!$job instanceof JobInterface) {
            throw new \Oikaze\Base\InvalidConfigException('Queued objects must implement ' . JobInterface::class . '.');
        }

        $id = $this->nextId++;
        $this->jobs[] = [
            'id' => $id,
            'payload' => serialize($job),
            'queue' => $queue,
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'available_at' => $availableAt !== null ? $availableAt->getTimestamp() : time(),
            'error' => '',
        ];

        return $id;
    }

    public function claim(string $queue): ?array
    {
        foreach ($this->jobs as $job) {
            if ($job['queue'] !== $queue
                || $job['status'] !== 'pending'
                || $job['available_at'] > time()) {
                continue;
            }
            $job['status'] = 'running';
            $this->persist($job);

            return [
                'id' => $job['id'],
                'payload' => $job['payload'],
                'attempts' => $job['attempts'],
                'max_attempts' => $job['max_attempts'],
            ];
        }

        return null;
    }

    public function complete(int|string $id): void
    {
        $this->mutate((int) $id, ['status' => 'done']);
    }

    public function fail(int|string $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5): bool
    {
        $attempts++;

        if ($attempts < max($attempts, $maxAttempts)) {
            $delay = min(3600, $retryBaseDelay * (2 ** $attempts) / 2);
            $this->mutate((int) $id, [
                'status' => 'pending',
                'attempts' => $attempts,
                'available_at' => time() + (int) max(1, $delay),
                'error' => $error,
            ]);

            return true;
        }

        $this->mutate((int) $id, ['status' => 'failed', 'attempts' => $attempts, 'error' => $error]);

        return false;
    }

    public function retryFailed(int|string|null $id = null): int
    {
        $count = 0;
        foreach ($this->jobs as $job) {
            if ($job['status'] !== 'failed' || ($id !== null && (string) $job['id'] !== (string) $id)) {
                continue;
            }
            $this->mutate((int) $job['id'], [
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => time(),
                'error' => '',
            ]);
            $count++;
        }

        return $count;
    }

    public function prune(int $olderThanDays = 7, ?array $statuses = null): int
    {
        $statuses ??= ['done', 'failed'];
        $boundary = time() - $olderThanDays * 86400;
        $kept = array_values(array_filter($this->jobs, static fn (array $job): bool
            => !in_array($job['status'], $statuses, true) || $job['available_at'] >= $boundary));
        $removed = count($this->jobs) - count($kept);
        $this->jobs = $kept;

        return $removed;
    }

    // ---- introspection (tests) ---------------------------------------------

    public function countByStatus(string $status, string $queue = ''): int
    {
        return count(array_filter($this->jobs, static fn (array $job): bool
            => $job['status'] === $status && ($queue === '' || $job['queue'] === $queue)));
    }

    /** @param array<string, mixed> $changes */
    private function mutate(int $id, array $changes): void
    {
        foreach ($this->jobs as $i => $job) {
            if ($job['id'] === $id) {
                foreach ($changes as $key => $value) {
                    $this->jobs[$i][$key] = $value;
                }

                return;
            }
        }
    }

    /** @param array<string, mixed> $job */
    private function persist(array $job): void
    {
        foreach ($this->jobs as $i => $existing) {
            if ($existing['id'] === $job['id']) {
                $this->jobs[$i] = $job;
                $this->jobs[$i]['status'] = 'running';

                return;
            }
        }
    }
}
