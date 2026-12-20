<?php

declare(strict_types=1);

namespace Oikaze\Queue;

use Oikaze\Di\Container;

/**
 * A queued job. Implementations must be serializable (@see \Serializable-ish),
 * so store only simple properties (no closures).
 */
interface JobInterface
{
    public function handle(Container $container): void;
}
