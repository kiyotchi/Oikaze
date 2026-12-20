<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Db\Connection;

/**
 * Cron-based task scheduler (M28). Tasks are registered on the app side
 * (e.g. from a `schedule.php` loaded by `bin/oikaze schedule/run`):
 *
 *   $scheduler->call('db-cleanup', '0 3 * * *', fn () => $this->cleanup());
 *   $scheduler->job('welcome-mail', 'every-fifth-minute', new WelcomeJob(), queue: 'mails');
 *
 * `run()` executes only the tasks whose cron expression matches the given
 * time (default now). Passing a Connection enables a lock-table guard so a
 * single `schedule/run` invocation (or overlapping workers) executes each
 * task once.
 */
final class Scheduler
{
    /** @var list<array{name: string, cron: string, action: object|callable, queue: string}> */
    public array $tasks = [];

    public ?Connection $connection = null;

    public string $lockTable = 'schedule_lock';

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection;
    }

    /**
     * Registers an inline callback.
     */
    public function call(string $name, string $cron, callable $callback): void
    {
        $this->tasks[] = ['name' => $name, 'cron' => $cron, 'action' => $callback, 'queue' => ''];
    }

    /**
     * Registers a queued job: at/after the matching minute, the job is
     * enqueued via the queue (requires a connection).
     */
    public function job(string $name, string $cron, object $job, string $queue = 'default'): void
    {
        if (!$job instanceof JobInterface) {
            throw new \Oikaze\Base\InvalidConfigException('Scheduled jobs must implement ' . JobInterface::class . '.');
        }
        $this->tasks[] = ['name' => $name, 'cron' => $cron, 'action' => $job, 'queue' => $queue];
    }

    /**
     * @return list<string> executed/triggered task names
     */
    public function run(?\DateTimeInterface $at = null): array
    {
        $at ??= new \DateTimeImmutable();

        $executed = [];
        foreach ($this->tasks as $task) {
            $expression = CronExpression::from($task['cron']);
            if (!$expression->matches($at)) {
                continue;
            }
            if (!$this->acquireLock($task['name'])) {
                continue; // another run is already executing this task
            }

            try {
                if ($task['action'] instanceof JobInterface) {
                    $this->enqueue($task);
                } elseif (is_callable($task['action'])) {
                    ($task['action'])();
                }
                $executed[] = $task['name'];
            } finally {
                $this->releaseLock($task['name']);
            }
        }

        return $executed;
    }

    /**
     * Whether $cron matches $at (helper for commands / tests).
     */
    public function isDue(string $cron, ?\DateTimeInterface $at = null): bool
    {
        return CronExpression::from($cron)->matches($at ?? new \DateTimeImmutable());
    }

    /**
     * @return list<string> registered task names (registration order)
     */
    public function taskNames(): array
    {
        return array_map(static fn (array $task): string => $task['name'], $this->tasks);
    }

    /**
     * @param array{name: string, cron: string, action: object|callable, queue: string} $task
     */
    private function enqueue(array $task): void
    {
        $connection = $this->connection ?? throw new \Oikaze\Base\InvalidConfigException(
            'Queued scheduled tasks require a connection (pass it to the Scheduler).',
        );

        \assert($task['action'] instanceof JobInterface);
        (new Pusher($connection))->push($task['action'], $task['queue']);
    }

    // ---- run-once locking (lock table + INSERT primary key collision) --------

    private function ensureLockTable(): bool
    {
        $connection = $this->connection;
        if ($connection === null) {
            return false;
        }

        if (!in_array($this->lockTable, $connection->getSchema()->getTableNames(), true)) {
            (new \Oikaze\Db\SchemaBuilder($connection))->createTable($this->lockTable, [
                'name' => new \Oikaze\Db\Column('pk-string'),
                'locked_at' => new \Oikaze\Db\Column('integer', notNull: true),
            ]);
        }

        return true;
    }

    /**
     * Takes the run-once lock; public so commands / tests can probe it.
     */
    public function acquireLock(string $name): bool
    {
        if ($this->connection === null) {
            return true; // no locking configured — always run
        }
        $this->ensureLockTable();

        // drop stale locks (older than 1h, e.g. after a crashed run)
        $this->connection->createCommand()
            ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->lockTable)
                . ' WHERE locked_at < :stale')
            ->bindValues(['stale' => time() - 3600])
            ->execute();

        try {
            $this->connection->createCommand()
                ->setSql('INSERT INTO ' . $this->connection->quoteTableName($this->lockTable)
                    . ' (name, locked_at) VALUES (:name, :locked)')
                ->bindValues(['name' => $name, 'locked' => time()])
                ->execute();
        } catch (\Oikaze\Db\DbException) {
            return false; // already locked by a concurrent run
        }

        return true;
    }

    private function releaseLock(string $name): void
    {
        $connection = $this->connection;
        if ($connection === null) {
            return;
        }
        $connection->createCommand()
            ->setSql('DELETE FROM ' . $connection->quoteTableName($this->lockTable)
                . ' WHERE name = :name')
            ->bindValues(['name' => $name])
            ->execute();
    }
}
