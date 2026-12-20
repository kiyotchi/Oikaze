<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Queue\Worker;

/** `queue/listen`: long-running worker. */
final class QueueListenCommand extends Command
{
    public function name(): string
    {
        return 'queue/listen';
    }

    public function describe(): string
    {
        return 'Run the queue worker loop (`--queue=default,mails --sleep=5 --timeout=60`; DB from .env)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--queue=NAMES' => 'comma-separated queue names (default: default)',
            '--sleep=SECONDS' => 'idle sleep between polls (default: 5)',
            '--timeout=SECONDS' => 'per-job timeout in seconds (default: 60)',
            '--max-jobs=N' => 'stop after N processed jobs (default: unbounded)',
        ];
    }

    public function run(array $args = []): int
    {
        $connection = $this->connectionFromArgs($args);
        $queuesParam = $this->optValue($args, 'queue', 'default') ?? 'default';
        $queues = array_values(array_filter(array_map('trim', explode(',', $queuesParam))));
        $sleep = (int) ($this->optValue($args, 'sleep', '5') ?? 5);
        $timeout = (int) ($this->optValue($args, 'timeout', '60') ?? 60);
        $maxJobs = $this->optValue($args, 'max-jobs');

        echo \Oikaze\Base\I18N::translate('cli', 'queueWorkerStarted', ['app' => \Oikaze\Base\I18N::appName(), 'queues' => implode(', ', $queues)]) . "\n";

        return (new Worker($connection, new \Oikaze\Di\Container([\Oikaze\Db\Connection::class => $connection])))->listen(
            $queues === [] ? ['default'] : $queues,
            $sleep,
            $maxJobs !== null ? (int) $maxJobs : null,
            $timeout,
        );
    }
}
