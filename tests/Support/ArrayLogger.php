<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

/**
 * Minimal recording logger for tests (psr/log-test is not a dependency).
 */
final class ArrayLogger implements \Psr\Log\LoggerInterface
{
    use \Psr\Log\LoggerTrait;

    /** @var list<array{0: string, 1: string, 2: array}> entries of [level, message, context] */
    public array $entries = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->entries[] = [(string) $level, (string) $message, $context];
    }

    public function hasLevel(string $level): bool
    {
        foreach ($this->entries as [$entryLevel]) {
            if ($entryLevel === $level) {
                return true;
            }
        }

        return false;
    }
}
