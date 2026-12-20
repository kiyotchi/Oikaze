<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Queue\Worker;

/** `queue/retry`: re-enqueues failed jobs. */
final class QueueRetryCommand extends Command
{
    public function name(): string
    {
        return 'queue/retry';
    }

    public function describe(): string
    {
        return 'Re-enqueue failed jobs (`[--id=123]`; DB from .env)';
    }

    public function run(array $args = []): int
    {
        $connection = $this->connectionFromArgs($args);
        $id = $this->optValue($args, 'id');

        $count = (new Worker($connection, new \Oikaze\Di\Container([\Oikaze\Db\Connection::class => $connection])))->retryFailed($id);

        echo \Oikaze\Base\I18N::translate('cli', 'queueReenqueued', ['count' => $count]) . "\n";

        return 0;
    }
}
