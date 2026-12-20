<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Queue\Scheduler;

/**
 * `schedule/run`: executes the tasks of the app-side schedule definition
 * whose cron expression matches now (M28).
 *
 *   bin/oikaze schedule/run --file=schedule.php
 *
 * schedule.php returns a closure receiving the scheduler:
 *
 *   return static function (Oikaze\Queue\Scheduler $s): void {
 *       $s->call('cache-cleanup', '0 3 * * *', fn () => app()->cleanup());
 *       $s->job('refresh-report', 'every 15 minutes', new RefreshReportJob());
 *   };
 */
final class ScheduleRunCommand extends Command
{
    public function name(): string
    {
        return 'schedule/run';
    }

    public function describe(): string
    {
        return 'Run due scheduled tasks (`--file=schedule.php`; cron expressions registered app-side)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--file=FILE' => 'schedule definition returning a closure(Scheduler) (default: ./schedule.php)',
            '--config=FILE' => 'database config for queued jobs (falls back to OIKAZE_DB_DSN)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $file = $this->optValue($args, 'file', 'schedule.php') ?? 'schedule.php';
        if (!is_file($file)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'scheduleFileMissing', ['file' => $file]) . "\n");

            return 1;
        }

        $scheduler = new Scheduler();
        try {
            $scheduler->connection = $this->connectionFromArgs($args);
        } catch (\RuntimeException) {
            $scheduler->connection = null; // call()-only schedules need no DB
        }

        $configure = require $file;
        if (!is_callable($configure)) {
            fwrite(\STDERR, "The schedule file must return a closure(Scheduler).\n");

            return 1;
        }
        $configure($scheduler);

        $executed = $scheduler->run(new \DateTimeImmutable());
        echo \Oikaze\Base\I18N::translate('cli', 'scheduleRan', ['count' => (string) count($executed)]) . "\n";

        return 0;
    }
}
