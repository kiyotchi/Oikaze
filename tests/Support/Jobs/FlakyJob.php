<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Jobs;

use Oikaze\Db\Connection;
use Oikaze\Di\Container;
use Oikaze\Queue\JobInterface;

/**
 * Writes a row to worker_log; optionally throws on early attempts.
 * Tracks failure counts through the DB itself, so it survives forks.
 */
final class FlakyJob implements JobInterface
{
    public function __construct(
        public readonly string $label = 'job',
        public readonly int $failFirst = 0,
    ) {
    }

    public function handle(Container $container): void
    {
        $db = $container->get(Connection::class);

        $failures = (int) $db->createCommand()
            ->setSql("SELECT COUNT(*) FROM worker_log WHERE label = :label AND kind = 'fail'")
            ->bindValues(['label' => $this->label])
            ->queryScalar();

        if ($this->failFirst > 0 && $failures < $this->failFirst) {
            $db->createCommand()
                ->setSql('INSERT INTO worker_log (label, kind, created_at) VALUES (:label, :kind, :created)')
                ->bindValues(['label' => $this->label, 'kind' => 'fail', 'created' => time()])
                ->execute();

            throw new \RuntimeException('flaky failure');
        }

        $db->createCommand()
            ->setSql('INSERT INTO worker_log (label, kind, created_at) VALUES (:label, :kind, :created)')
            ->bindValues(['label' => $this->label, 'kind' => 'done', 'created' => time()])
            ->execute();
    }
}
