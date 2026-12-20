<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Queue\Worker;

/** `queue/prune`: removes old done/failed rows. */
final class QueuePruneCommand extends Command
{
    public function name(): string
    {
        return 'queue/prune';
    }

    public function describe(): string
    {
        return 'Delete old done/failed jobs (`--days=7`; DB from .env)';
    }

    public function run(array $args = []): int
    {
        $connection = $this->connectionFromArgs($args);
        $days = (int) ($this->optValue($args, 'days', '7') ?? 7);

        $count = (new Worker($connection, new \Oikaze\Di\Container([\Oikaze\Db\Connection::class => $connection])))->prune($days);

        echo \Oikaze\Base\I18N::translate('cli', 'queueDeleted', ['count' => $count]) . "\n";

        return 0;
    }
}
