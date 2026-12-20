<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Queue\CronExpression;
use Oikaze\Base\InvalidConfigException;
use Oikaze\Queue\Scheduler;
use Oikaze\Tests\Support\Jobs\SpyJob;
use PHPUnit\Framework\TestCase;

/**
 * M28: cron expression matching, scheduler run gating and run-once locking.
 */
final class SchedulerTest extends TestCase
{
    private ?Connection $db = null;

    protected function tearDown(): void
    {
        $this->db = null;
        SpyJob::$handled = [];
    }

    private static function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time);
    }

    // ---- cron matching ---------------------------------------------------------

    public function testCronMatchesEveryMinute(): void
    {
        $cron = CronExpression::from('* * * * *');
        self::assertTrue($cron->matches(self::at('2026-12-20 03:07:44')));
        self::assertTrue($cron->matches(self::at('2026-12-20 23:59:00')));
    }

    public function testCronDailyAtFixedTime(): void
    {
        $cron = CronExpression::from('0 3 * * *');
        self::assertTrue($cron->matches(self::at('2026-12-20 03:00:00')));
        self::assertFalse($cron->matches(self::at('2026-12-20 03:01:00')));
        self::assertFalse($cron->matches(self::at('2026-12-20 15:00:00')));
    }

    public function testCronListsAndRanges(): void
    {
        $hourlyQuarter = CronExpression::from('0 6,12,18 * * *');
        self::assertTrue($hourlyQuarter->matches(self::at('2026-12-20 12:00:00')));
        self::assertFalse($hourlyQuarter->matches(self::at('2026-12-20 13:00:00')));

        $range = CronExpression::from('30 9-11 * * *');
        self::assertTrue($range->matches(self::at('2026-12-20 10:30:00')));
        self::assertFalse($range->matches(self::at('2026-12-20 12:30:00')));
    }

    public function testCronStepsAndWeekdays(): void
    {
        $everyFive = CronExpression::from('*/5 * * * *');
        self::assertTrue($everyFive->matches(self::at('2026-12-20 03:15:00')));
        self::assertFalse($everyFive->matches(self::at('2026-12-20 03:16:00')));

        $mondays = CronExpression::from('0 8 * * 1');
        self::assertTrue($mondays->matches(self::at('2026-12-21 08:00:00')));   // Monday
        self::assertFalse($mondays->matches(self::at('2026-12-20 08:00:00')));  // Sunday

        $weekdays = CronExpression::from('0 9 * * 1-5');
        self::assertTrue($weekdays->matches(self::at('2026-12-18 09:00:00')));  // Friday
        self::assertFalse($weekdays->matches(self::at('2026-12-19 09:00:00'))); // Saturday
    }

    public function testCronDomAndDowDoubleRestriction(): void
    {
        // both restricted: either matching day runs (vixie cron semantics)
        $cron = CronExpression::from('0 0 13 * 5');
        self::assertTrue($cron->matches(self::at('2026-11-13 00:00:00')));  // Friday the 13th
        self::assertTrue($cron->matches(self::at('2026-12-18 00:00:00')));  // Friday (not the 13th)
        self::assertTrue($cron->matches(self::at('2026-12-13 00:00:00')));  // the 13th on Sunday
        self::assertFalse($cron->matches(self::at('2026-12-14 00:00:00'))); // Monday the 14th
    }

    public function testCronValidation(): void
    {
        $this->expectException(InvalidConfigException::class);
        CronExpression::from('0 3 * *');   // only 4 fields
    }

    public function testCronRejectsOutOfRangeValue(): void
    {
        $this->expectException(InvalidConfigException::class);
        CronExpression::from('75 * * * *');
    }

    // ---- scheduler --------------------------------------------------------------

    public function testRunExecutesOnlyDueTasks(): void
    {
        $scheduler = new Scheduler();
        $executed = [];
        $skipped = [];
        $scheduler->call('always', '* * * * *', static function () use (&$executed): void {
            $executed[] = 'always';
        });
        $scheduler->call('nightly', '30 2 * * *', static function () use (&$skipped): void {
            $skipped[] = 'nightly';
        });

        self::assertSame(['always', 'nightly'], $scheduler->taskNames());
        $ran = $scheduler->run(self::at('2026-12-20 09:07:00'));

        self::assertSame(['always'], $ran);
        self::assertSame(['always'], $executed);
        self::assertSame([], $skipped);

        self::assertSame(['always', 'nightly'], $scheduler->run(self::at('2026-12-21 02:30:00')));
        self::assertSame(['always', 'always'], $executed);
        self::assertSame(['nightly'], $skipped);
    }

    public function testJobTasksEnqueueThroughTheQueue(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m28-s-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $scheduler = new Scheduler($this->db);
        $scheduler->job('refresh', '* * * * *', new SpyJob('refresh'));

        $ran = $scheduler->run(self::at('2026-12-20 09:00:00'));
        self::assertSame(['refresh'], $ran);

        // the job is enqueued, not executed inline
        self::assertSame([], SpyJob::$handled);
        $pending = $this->db->createQuery()->from('queue_job')->where(['status' => 'pending'])->count();
        self::assertSame(1, $pending);
    }

    public function testJobWithoutConnectionThrows(): void
    {
        $scheduler = new Scheduler();
        $scheduler->job('needs-db', '* * * * *', new SpyJob('needs-db'));

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('connection');
        $scheduler->run(self::at('2026-12-20 09:00:00'));
    }

    public function testLockPreventsOverlapAndSelfHeals(): void
    {
        $this->db = new Connection([
            'dsn' => 'sqlite:' . sys_get_temp_dir() . '/oikaze-m28-s2-' . bin2hex(random_bytes(6)) . '.sqlite',
        ]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $calls = 0;
        $scheduler = new Scheduler($this->db);
        $scheduler->call('locked-task', '* * * * *', static function () use (&$calls): void {
            $calls++;
        });

        // an external (concurrent) run holds the lock already
        $scheduler->acquireLock('locked-task');
        self::assertSame([], $scheduler->run(self::at('2026-12-20 09:00:00')));
        self::assertSame(0, $calls);

        // stale locks (older than an hour) are dropped automatically
        $this->db->createCommand()
            ->setSql('UPDATE schedule_lock SET locked_at = :t')
            ->bindValues(['t' => time() - 7200])
            ->execute();
        self::assertSame(['locked-task'], $scheduler->run(self::at('2026-12-20 09:00:00')));
        self::assertSame(1, $calls);

        // the lock is released after the run
        self::assertSame(
            0,
            $this->db->createQuery()->from('schedule_lock')->count(),
        );
    }
}
