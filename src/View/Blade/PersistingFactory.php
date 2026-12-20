<?php

declare(strict_types=1);

namespace Oikaze\View\Blade;

use Illuminate\View\Factory;

/**
 * Factory that keeps @section/@push state across top-level renders.
 *
 * Laravel's Factory flushes its @section/@push state as soon as the render
 * nesting count returns to zero. Oikaze renders the view and its layout as two
 * separate top-level renders, so the state must survive until the caller asks
 * for an explicit flush (BladeEngine::flushState()).
 */
final class PersistingFactory extends Factory
{
    public function flushStateIfDoneRendering(): void
    {
        // no automatic flush; Oikaze flushes explicitly between top-level renders
    }
}
