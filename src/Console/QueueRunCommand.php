<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Queue\Worker;

/** `queue/run`: processes a single job and exits. */
final class QueueRunCommand extends Command
{
    public function name(): string
    {
        return 'queue/run';
    }

    public function describe(): string
    {
        return 'Process a single queued job (`--queue=default --timeout=60`; DB from .env)';
    }

    public function run(array $args = []): int
    {
        $connection = $this->connectionFromArgs($args);
        $queue = $this->optValue($args, 'queue', 'default') ?? 'default';
        $timeout = (int) ($this->optValue($args, 'timeout', '60') ?? 60);

        $worked = (new Worker($connection, new \Oikaze\Di\Container([\Oikaze\Db\Connection::class => $connection])))->runOne($queue, $timeout);

        echo \Oikaze\Base\I18N::translate('cli', $worked ? 'queueJobProcessed' : 'queueNoPending') . "\n";

        return 0;
    }
}
