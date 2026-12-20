<?php

declare(strict_types=1);

namespace Oikaze\View;

/**
 * PSR-14 view event dispatched before/after View::renderFile() (M24).
 * Listeners can inspect or modify `$params` (before) and `$output` (after).
 */
final class ViewEvent
{
    public const BEFORE = 'before';
    public const AFTER = 'after';

    /**
     * @param array<string, mixed> $params
     */
    public function __construct(
        public string $file,
        public array $params,
        public string $phase,
        public ?string $output = null,
    ) {
    }
}
