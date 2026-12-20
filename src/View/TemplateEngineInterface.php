<?php

declare(strict_types=1);

namespace Oikaze\View;

/**
 * A template engine renders a view file (absolute path) with parameters.
 * Implemented by the built-in PHP include engine (in Web\View) and the optional Blade engine.
 */
interface TemplateEngineInterface
{
    /**
     * Renders the given absolute view file path with parameters and returns the output.
     *
     * @param array<string, mixed> $params
     */
    public function render(string $file, array $params = []): string;
}
