<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Queue\Pusher;
use Oikaze\Queue\Worker;
use Oikaze\Tests\Support\Jobs\FlakyJob;
use PHPUnit\Framework\TestCase;

final class QueueWorkerTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m5-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
    }

    private function worker(): Worker
    {
        $worker = new Worker($this->db);
        $worker->retryBaseDelay = 1;

        return $worker;
    }

    public function testPushEnqueuesPendingRow(): void
    {
        $id = (new Pusher($this->db))->push(new FlakyJob('pushed'));

        $row = $this->db->createQuery()
            ->select(['id', 'queue', 'status'])
            ->from('queue_job')
            ->where(['id' => $id])
            ->one();

        self::assertNotNull($row);
        self::assertSame('pending', $row['status']);
        self::assertSame('default', $row['queue']);
    }

    public function testRunOneExecutesAndMarksDone(): void
    {
        $pusher = new Pusher($this->db);
        $pusher->push(new FlakyJob('hello'));
        $pusher->push(new FlakyJob('second'));

        $worker = $this->worker();
        $worker->container = new \Oikaze\Di\Container([
            Connection::class => $this->db,
        ]);

        self::assertTrue($worker->runOne());
        self::assertTrue($worker->runOne());
        self::assertFalse($worker->runOne()); // queue drained

        $done = $this->logCount('hello', 'done');
        self::assertSame(1, $done);
        self::assertSame(1, $this->logCount('second', 'done'));

        $remaining = (int) $this->db->createQuery()
            ->select(['remaining' => 'COUNT(*)'])
            ->from('queue_job')
            ->where(['status' => 'done'])
            ->scalar();
        self::assertSame(2, $remaining);
    }

    public function testFailedJobRetriesWithBackoffThenFails(): void
    {
        $pusher = new Pusher($this->db);
        $id = $pusher->push(new FlakyJob('always-fails', failFirst: 99), maxAttempts: 2);

        $worker = $this->worker();
        $worker->container = new \Oikaze\Di\Container([Connection::class => $this->db]);

        // 1st run -> retry (pending, delayed)
        $worker->runOne();
        $row = $this->jobRow($id);
        self::assertSame('pending', $row['status']);
        self::assertSame(1, (int) $row['attempts']);
        self::assertGreaterThan(time(), (int) $row['available_at']);
        self::assertStringContainsString('flaky', (string) $row['last_error']);

        // force availability for the 2nd attempt
        $this->db->createCommand()->setSql('UPDATE queue_job SET available_at = 0')->execute();

        // 2nd run -> permanently failed
        $worker->runOne();
        $row = $this->jobRow($id);
        self::assertSame('failed', $row['status']);
        self::assertStringContainsString('flaky', (string) $row['last_error']);

        // retry command re-enqueues
        $this->assertGreaterThan(0, $worker->retryFailed($id));
        $row = $this->jobRow($id);
        self::assertSame('pending', $row['status']);
        self::assertSame(0, (int) $row['attempts']);
    }

    public function testFlakyJobSucceedsOnRetry(): void
    {
        $pusher = new Pusher($this->db);
        $id = $pusher->push(new FlakyJob('flaky-once', failFirst: 1), maxAttempts: 3);

        $worker = $this->worker();
        $worker->container = new \Oikaze\Di\Container([Connection::class => $this->db]);

        $worker->runOne(); // fails -> pending
        $this->db->createCommand()->setSql('UPDATE queue_job SET available_at = 0')->execute();
        $worker->runOne(); // succeeds -> done

        self::assertSame('done', $this->jobRow($id)['status']);
        self::assertSame(2, $this->logCount('flaky-once', 'fail') + $this->logCount('flaky-once', 'done'));
    }

    public function testPruneRemovesOldRows(): void
    {
        $pusher = new Pusher($this->db);
        $pusher->push(new FlakyJob('old-done', 0), maxAttempts: 1);
        $pusher->push(new FlakyJob('failed-forever', 1), maxAttempts: 1);

        $worker = $this->worker();
        $worker->container = new \Oikaze\Di\Container([Connection::class => $this->db]);
        $worker->runOne(); // done

        // artificially mark as old
        $this->db->createCommand()->setSql('UPDATE queue_job SET created_at = :old, status = :done')->bindValues(['old' => time() - 30 * 86400, 'done' => 'done'])->execute();

        self::assertGreaterThan(0, $worker->prune(olderThanDays: 1));
        self::assertSame(0, (int) $this->db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('queue_job')->scalar());
    }

    /** 監査修正: HMAC 署名付きペイロード。鍵設定時は無署名・改竄を拒否する */
    public function testSignedPayloadVerifiedAndTamperedRejected(): void
    {
        $pusher = new Pusher($this->db);
        $pusher->push(new FlakyJob('signed'));
        $row = $this->db->createQuery()->select(['id', 'payload'])->from('queue_job')->one();
        self::assertIsArray($row);
        $payload = (string) $row['payload'];

        // 鍵が一致すれば実行される
        $worker = $this->worker();
        $worker->signingKey = 'test-secret';
        $worker->container = new \Oikaze\Di\Container([
            Connection::class => $this->db,
        ]);
        $bare = \Oikaze\Queue\PayloadSigner::sign($payload, 'test-secret');
        $this->db->createCommand()->setSql('UPDATE queue_job SET payload = :p WHERE id = :id')
            ->bindValues(['p' => $bare, 'id' => (int) $row['id']])->execute();
        $worker->runOne();
        self::assertSame(1, $this->logCount('signed', 'done'));

        // 改竄(鍵なしで再サイン不可)→ 拒否され失敗扱い
        $pusher->push(new FlakyJob('tampered'));
        $row2 = $this->db->createQuery()
            ->select(['id', 'payload'])
            ->from('queue_job')
            ->where(['like', 'payload', '%tampered%'])
            ->one();
        self::assertIsArray($row2);
        $this->db->createCommand()->setSql('UPDATE queue_job SET payload = :p WHERE id = :id')
            ->bindValues(['p' => 'h1|deadbeef|corrupt', 'id' => (int) $row2['id']])->execute();
        self::assertTrue($worker->runOne()); // rejected counts as a processed row
        self::assertSame(0, $this->logCount('tampered', 'done'));
    }

    public function testListeningDrainsQueueAndStops(): void
    {
        $pusher = new Pusher($this->db);
        $pusher->push(new FlakyJob('drain-1'));
        $pusher->push(new FlakyJob('drain-2'));

        $worker = $this->worker();
        $worker->container = new \Oikaze\Di\Container([Connection::class => $this->db]);
        $worker->stopCondition = static fn (Worker $w): bool => $w->terminating; // never
        $exit = $worker->listen(['default'], sleepSeconds: 1, maxJobs: 2);

        self::assertSame(0, $exit);
        self::assertSame(1, $this->logCount('drain-1', 'done'));
        self::assertSame(1, $this->logCount('drain-2', 'done'));
    }

    /**
     * SIGTERM graceful shutdown: the worker exits 0 after finishing the job.
     */
    public function testSigtermGracefulShutdown(): void
    {
        if (!\function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl required');
        }

        $pusher = new Pusher($this->db);
        $pusher->push(new FlakyJob('sigterm-job', failFirst: 0));

        $pid = \pcntl_fork();
        if ($pid === -1) {
            $this->markTestSkipped('fork failed');
        }

        if ($pid === 0) {
            // child: long idle sleep, SIGTERM must wake it and exit 0
            $worker = new Worker(
                $this->db,
                new \Oikaze\Di\Container([Connection::class => $this->db]),
            );
            $exit = $worker->listen(['default'], sleepSeconds: 30);
            exit($exit);
        }

        $claimed = false;
        for ($i = 0; $i < 40; $i++) {
            usleep(50_000);
            $status = $this->jobStatus();
            if ($status === null || $status === 'done') {
                $claimed = true;
                break;
            }
        }
        self::assertTrue($claimed, 'worker did not take the job');

        $sent = \posix_kill($pid, \SIGTERM);
        self::assertTrue($sent);

        $waited = \pcntl_wait($status2);
        $exitCode = \pcntl_wexitstatus($status2);

        self::assertSame($pid, $waited);
        self::assertSame(0, $exitCode, 'graceful shutdown must exit cleanly');
    }

    private function jobRow(int $id): ?array
    {
        return $this->db->createCommand()
            ->setSql('SELECT * FROM queue_job WHERE id = ' . (int) $id)
            ->queryOne();
    }

    private function jobStatus(): ?string
    {
        return $this->db->createCommand()
            ->setSql("SELECT status FROM queue_job ORDER BY id DESC LIMIT 1")
            ->queryScalar();
    }

    private function logCount(string $label, string $kind): int
    {
        return (int) $this->db->createCommand()
            ->setSql('SELECT COUNT(*) FROM worker_log WHERE label = :label AND kind = :kind')
            ->bindValues(['label' => $label, 'kind' => $kind])
            ->queryScalar();
    }
}
