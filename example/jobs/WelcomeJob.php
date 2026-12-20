<?php

declare(strict_types=1);

namespace Example\jobs;

use Oikaze\Db\Connection;
use Oikaze\Di\Container;
use Oikaze\Queue\JobInterface;

/**
 * Demo job: inserts a welcome message.
 * Queued jobs must be serializable — plain scalar properties only.
 */
final class WelcomeJob implements JobInterface
{
    public function __construct(
        public readonly string $name = 'worker',
    ) {
    }

    public function handle(Container $container): void
    {
        $db = $container->get(Connection::class);
        $db->createCommand()
            ->setSql('INSERT INTO messages (author, body, created_at) VALUES (:author, :body, :created)')
            ->bindValues([
                'author' => 'queue',
                'body' => 'Welcome, ' . $this->name . '!',
                'created' => date('Y-m-d H:i:s'),
            ])
            ->execute();
    }
}
