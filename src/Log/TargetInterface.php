<?php

declare(strict_types=1);

namespace Oikaze\Log;

/**
 * A logger target receives accepted entries from {@see \Oikaze\Log\Logger}
 * (M28). Implement this to add custom destinations.
 */
interface TargetInterface
{
    /**
     * @param array<string, mixed> $context the remaining (non-placeholder) context
     */
    public function collect(string $level, string $category, string $message, array $context): void;
}
