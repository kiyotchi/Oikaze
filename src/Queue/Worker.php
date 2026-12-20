<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Db\Connection;
use Oikaze\Di\Container;
use Psr\Log\LoggerInterface;

/**
 * Queue worker (M28: storage is delegated to a {@see QueueDriverInterface};
 * both a driver instance and a plain Connection — the legacy database queue —
 * are accepted).
 *
 * Lifecycle: pending -> running -> done / (pending with backoff | failed)
 *
 * Signals (when the pcntl extension is available):
 *   SIGTERM / SIGHUP — finish the current job, then exit (graceful)
 *   SIGINT           — exit immediately
 */
final class Worker
{
    /** graceful stop requested (set by signal handlers / stop()) */
    public bool $terminating = false;

    /** optional external stop predicate, checked between jobs */
    public ?\Closure $stopCondition = null;

    /** base delay for exponential retries (seconds): delay = base * 2^attempts */
    public int $retryBaseDelay = 5;

    /** HMAC key for payload verification (fail-closed when set).監査修正 */
    public ?string $signingKey = null;

    private readonly QueueDriverInterface $driver;

    public function __construct(
        QueueDriverInterface|Connection $driverOrConnection,
        public ?Container $container = null,
        public ?LoggerInterface $logger = null,
        string $table = 'queue_job',
    ) {
        $this->driver = $driverOrConnection instanceof QueueDriverInterface
            ? $driverOrConnection
            : new DatabaseQueueDriver($driverOrConnection, $table);
    }

    public function getDriver(): QueueDriverInterface
    {
        return $this->driver;
    }

    /**
     * Long-running loop; returns the process exit code.
     *
     * @param list<string> $queues
     */
    public function listen(array $queues = ['default'], int $sleepSeconds = 5, ?int $maxJobs = null, ?int $timeoutSeconds = 60): int
    {
        $this->installSignalHandlers();

        $processed = 0;

        while (true) {
            if ($this->terminating) {
                break;
            }

            $worked = false;
            foreach ($queues as $queue) {
                if ($this->runOne($queue, $timeoutSeconds)) {
                    $worked = true;
                    $processed++;
                    break; // re-rotate queues after each job
                }
            }

            if ($maxJobs !== null && $processed >= $maxJobs) {
                break;
            }

            $externalStop = $this->stopCondition !== null && (bool) ($this->stopCondition)($this);
            $terminatingNow = $this->terminating;
            if ($externalStop || ($worked && $terminatingNow)) { // @phpstan-ignore-line (terminating set asynchronously)
                break;
            }

            if ($worked) {
                continue; // drain quickly
            }

            $this->sleep((float) $sleepSeconds);

            if ($this->terminating || ($this->stopCondition !== null && (bool) ($this->stopCondition)($this))) {
                break;
            }
        }

        $this->logger?->info('worker stopped', ['processed' => $processed]);

        return 0;
    }

    /**
     * Processes a single pending job.
     */
    public function runOne(string $queue = 'default', ?int $timeoutSeconds = 60): bool
    {
        $row = $this->driver->claim($queue);
        if ($row === null) {
            return false;
        }

        $id = (int) $row['id'];
        $this->logger?->info('job claimed', ['id' => $id]);

        // 監査修正: 署名付きペイロードの検証(signingKey 設定時は無署名も拒否)
        $bare = PayloadSigner::verify((string) $row['payload'], $this->signingKey);
        if ($bare === null) {
            $this->logFailure($id, (int) $row['attempts'], (int) $row['max_attempts'], 'Payload signature verification failed');

            return true;
        }
        try {
            $job = unserialize($bare, ['allowed_classes' => true]);
        } catch (\Throwable) {
            $job = false; // corrupt payload
        }

        if (!$job instanceof JobInterface) {
            $this->logFailure($id, (int) $row['attempts'], (int) $row['max_attempts'], 'Unserializable or invalid payload');

            return true;
        }

        $alarmInstalled = false;
        try {
            if ($timeoutSeconds !== null && \function_exists('pcntl_alarm')) {
                \pcntl_async_signals(true);
                \pcntl_signal(\SIGALRM, static function (): void {
                    throw new JobTimeoutException('Job timeout reached.');
                }, true);
                \pcntl_alarm($timeoutSeconds);
                $alarmInstalled = true;
            }

            $job->handle($this->container ?? new Container());

            // 監査修正: complete() 中に alarm が発火すると成功処理が失敗扱いに
            // なって二重実行の窓になるため、handle 完了直後に解除する
            if ($alarmInstalled) {
                \pcntl_alarm(0);
                $alarmInstalled = false;
            }

            $this->driver->complete($id);

            $this->logger?->info('job done', ['id' => $id]);
        } catch (\Throwable $e) {
            $this->logFailure($id, (int) $row['attempts'], (int) $row['max_attempts'], $e->getMessage());
        } finally {
            if ($alarmInstalled && \function_exists('pcntl_alarm')) {
                \pcntl_alarm(0);
            }
        }

        return true;
    }

    /**
     * Re-enqueues failed jobs (optionally a specific id).
     */
    public function retryFailed(int|string|null $id = null): int
    {
        return $this->driver->retryFailed($id);
    }

    /**
     * Deletes rows of the given statuses older than N days.
     *
     * @param list<string>|null $statuses
     */
    public function prune(int $olderThanDays = 7, ?array $statuses = null): int
    {
        return $this->driver->prune($olderThanDays, $statuses);
    }

    /** Requests a graceful stop after the current job finishes. */
    public function stop(): void
    {
        $this->terminating = true;
    }

    // ---- internals ------------------------------------------------------------------

    private function logFailure(int $id, int $attempts, int $maxAttempts, string $message): void
    {
        $retried = $this->driver->fail($id, $attempts, $maxAttempts, $message, $this->retryBaseDelay);

        if ($retried) {
            $this->logger?->warning('job failed, scheduled for retry', ['id' => $id, 'attempts' => $attempts]);

            return;
        }

        $this->logger?->error('job failed permanently', ['id' => $id, 'error' => $message]);
    }

    private function installSignalHandlers(): void
    {
        if (!\function_exists('pcntl_async_signals')) {
            return;
        }

        \pcntl_async_signals(true);

        \pcntl_signal(\SIGTERM, function (): void {
            $this->terminating = true;
        }, true);
        \pcntl_signal(\SIGHUP, function (): void {
            $this->terminating = true;
        }, true);
        \pcntl_signal(\SIGINT, static function (): void {
            exit(130); // immediate exit
        }, true);
    }

    /**
     * Sliced sleep so signal handlers (graceful stop) wake the idle loop early.
     */
    private function sleep(float $seconds): void
    {
        $end = microtime(true) + $seconds;
        while (microtime(true) < $end) {
            if (\function_exists('pcntl_signal_dispatch')) {
                \pcntl_signal_dispatch(); // run queued signal handlers
            }
            if ($this->terminating) {
                return; // graceful stop interrupted the idle wait
            }
            \usleep(100_000); // 100ms slices
        }
    }
}
