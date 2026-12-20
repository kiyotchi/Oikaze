<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Db\Connection;

/**
 * Enqueues serializable jobs (M28: storage is delegated to a
 * {@see QueueDriverInterface}; both a driver instance and a plain Connection
 * — the legacy database queue — are accepted).
 */
final class Pusher
{
    private readonly QueueDriverInterface $driver;

    public function __construct(QueueDriverInterface|Connection $driverOrConnection, string $table = 'queue_job')
    {
        $this->driver = $driverOrConnection instanceof QueueDriverInterface
            ? $driverOrConnection
            : new DatabaseQueueDriver($driverOrConnection, $table);
    }

    /**
     * @return int the new job id (the database driver; other drivers may differ)
     */
    public function push(object $job, string $queue = 'default', ?\DateTimeInterface $availableAt = null, int $maxAttempts = 3): int
    {
        if (!$job instanceof JobInterface) {
            throw new \Oikaze\Base\InvalidConfigException('Queued objects must implement ' . JobInterface::class . '.');
        }

        return $this->driver->push($job, $queue, $availableAt, $maxAttempts);
    }
}
