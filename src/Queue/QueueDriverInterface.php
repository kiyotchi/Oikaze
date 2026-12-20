<?php

declare(strict_types=1);

namespace Oikaze\Queue;

/**
 * Storage backend behind Pusher / Worker (M28). Bundled drivers:
 * DatabaseQueueDriver (queue_job table), InMemoryQueueDriver (tests).
 *
 * Job lifecycle: pending -> claim -> running -> complete | fail
 *   fail() returns true when the job was re-queued for retry (backoff), and
 *   false once attempts reached max_attempts (permanent failure).
 */
interface QueueDriverInterface
{
    /**
     * Enqueues a job.
     *
     * @return int the job id
     */
    public function push(object $job, string $queue = 'default', ?\DateTimeInterface $availableAt = null, int $maxAttempts = 3): int;

    /**
     * Atomically claims the next pending job of $queue.
     *
     * @return array{id: int|string, payload: string, attempts: int, max_attempts: int}|null
     */
    public function claim(string $queue): ?array;

    public function complete(int|string $id): void;

    /**
     * Records a failure: schedules a retry with backoff or moves the job to
     * the failed state. Returns true when the job will be retried.
     */
    public function fail(int|string $id, int $attempts, int $maxAttempts, string $error, int $retryBaseDelay = 5): bool;

    /**
     * Re-enqueues failed jobs (optionally one specific id). Returns the number
     * of affected jobs.
     */
    public function retryFailed(int|string|null $id = null): int;

    /**
     * Deletes jobs of the given statuses older than $olderThanDays.
     *
     * @param list<string>|null $statuses
     */
    public function prune(int $olderThanDays = 7, ?array $statuses = null): int;
}
