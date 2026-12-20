<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Queue\DatabaseQueueDriver;
use Oikaze\Queue\InMemoryQueueDriver;
use Oikaze\Queue\Pusher;
use Oikaze\Queue\QueueDriverInterface;
use Oikaze\Queue\Worker;
use Oikaze\Tests\Support\Jobs\SpyJob;
use PHPUnit\Framework\TestCase;

/**
 * M28: queue driver abstraction — drivers share the Pusher/Worker semantics;
 * the legacy Connection-based constructors keep working.
 */
final class QueueDriversTest extends TestCase
{
    private ?Connection $db = null;

    protected function setUp(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m28-q-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
    }

    protected function tearDown(): void
    {
        $this->db = null;
        SpyJob::$handled = [];
    }

    /** @return list<QueueDriverInterface> */
    private function drivers(): array
    {
        return [
            'database' => new DatabaseQueueDriver($this->db),
            'in-memory' => new InMemoryQueueDriver(),
        ];
    }

    public function testAllDriversPushClaimComplete(): void
    {
        $handled = 0;
        foreach ($this->drivers() as $i => $driver) {
            $handled++;
            $driver->push(new SpyJob('driver-' . $handled), 'default');

            $row = $driver->claim('default');
            self::assertNotNull($row, (string) $i);
            self::assertSame(0, $row['attempts']);
            self::assertSame(3, $row['max_attempts']);

            // the claimed job is not handed out again
            self::assertNull($driver->claim('default'));

            $driver->complete($row['id']);
            self::assertNull($driver->claim('default'));
        }
        self::assertSame(2, $handled);
    }

    public function testAllDriversRetryThenFail(): void
    {
        foreach ($this->drivers() as $driver) {
            $id = $driver->push(new SpyJob('retry-me'), 'default');
            $row = $driver->claim('default');
            self::assertNotNull($row);

            // first failure → retry scheduled with a future available_at
            self::assertTrue($driver->fail($id, 0, 2, 'first error', 1));
            self::assertNull($driver->claim('default'));

            // attempts reach max → permanent failure
            self::assertFalse($driver->fail($id, 1, 2, 'second error', 1));

            // retryFailed moves the job back to pending and it can be claimed
            self::assertSame(1, $driver->retryFailed());
            $row = $driver->claim('default');
            self::assertNotNull($row);
            self::assertSame(0, $row['attempts']);
            $driver->complete($row['id']);
        }
    }

    public function testDeferredPushIsNotImmediatelyClaimable(): void
    {
        foreach ($this->drivers() as $driver) {
            $driver->push(new SpyJob('later'), 'default', new \DateTimeImmutable('+1 hour'));
            self::assertNull($driver->claim('default'));
        }
    }

    public function testDatabaseDriverRetryByIdAndPrune(): void
    {
        \assert($this->db instanceof Connection);
        $driver = new DatabaseQueueDriver($this->db);
        $id1 = $driver->push(new SpyJob('a'));
        $id2 = $driver->push(new SpyJob('b'));

        $this->db->createCommand()
            ->setSql("UPDATE queue_job SET status = 'failed' WHERE id IN ($id1, $id2)")
            ->execute();

        self::assertSame(1, $driver->retryFailed((string) $id1));
        $row = $this->db->createQuery()->from('queue_job')->where(['id' => $id1])->one();
        self::assertSame('pending', $row['status']);

        // mark both old, then prune the pending + failed statuses
        $this->db->createCommand()->setSql('UPDATE queue_job SET created_at = 0')->execute();
        self::assertSame(2, $driver->prune(olderThanDays: 0, statuses: ['pending', 'failed']));
    }

    public function testLegacyConnectionConstructorsStillWork(): void
    {
        $worker = new Worker($this->db);
        $worker->retryBaseDelay = 1;

        self::assertGreaterThanOrEqual(1, (new Pusher($this->db))->push(new SpyJob('legacy')));
        self::assertGreaterThanOrEqual(1, (new Pusher($this->db))->push(new SpyJob('legacy2')));
        self::assertTrue($worker->runOne('default', 10));
        self::assertTrue($worker->runOne('default', 10));
        self::assertSame(['legacy', 'legacy2'], SpyJob::$handled);
    }

    public function testWorkerOverInMemoryDriver(): void
    {
        $driver = new InMemoryQueueDriver();
        $driver->push(new SpyJob('one'), 'default');
        $driver->push(new SpyJob('two'), 'default');

        $worker = new Worker($driver);
        self::assertTrue($worker->runOne('default', 10));
        self::assertTrue($worker->runOne('default', 10));
        self::assertFalse($worker->runOne('default', 10));

        self::assertSame(2, $driver->countByStatus('done'));
        self::assertSame(['one', 'two'], SpyJob::$handled);
    }

    public function testRedisDriverIsSkippable(): void
    {
        if (!class_exists(\Redis::class)) {
            $this->markTestSkipped('ext-redis is not installed.');

            return;
        }

        // key-shape sanity check with a mock-free instance is not possible
        // without a server; reaching this point verifies the class loads.
        self::assertTrue(class_exists(\Oikaze\Queue\RedisQueueDriver::class));
    }
}
