<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Jobs;

use Oikaze\Di\Container;
use Oikaze\Queue\JobInterface;

/**
 * Simple in-memory job for driver tests: appends its label to the static
 * $handled list (no DB required).
 */
final class SpyJob implements JobInterface
{
    /** @var list<string> */
    public static array $handled = [];

    public function __construct(
        public readonly string $label = 'job',
    ) {
    }

    public function handle(Container $container): void
    {
        self::$handled[] = $this->label;
    }
}
