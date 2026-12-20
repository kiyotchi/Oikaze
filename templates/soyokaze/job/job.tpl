<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%;

use Oikaze\Queue\JobInterface;
use Oikaze\Di\Container;

/**
 * Queued job (run with `bin/oikaze queue/run --queue=%QUEUE%` or a worker).
 */
final class %CLASS% implements JobInterface
{
    public function __construct(
        public readonly string $payload = '',
    ) {
    }

    public function handle(Container $container): void
    {
        // keep properties serializable; resolve services from the container
    }
}
