<?php

declare(strict_types=1);

namespace Oikaze\View\Blade;

use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\FileViewFinder;
use Illuminate\View\Factory;
use Oikaze\View\TemplateEngineInterface;

/**
 * Blade template engine adapter (illuminate/view).
 *
 * Renders absolute file paths through factory->file(); the FileViewFinder keeps
 * its search paths so relative `@include` calls resolve like in Laravel.
 * Lazily constructed by Oikaze\Web\View::bladeEngine() — illuminate/view must
 * be installed (composer require illuminate/view).
 *
 * @see \Oikaze\View\TemplateEngineInterface
 */
final class BladeEngine implements TemplateEngineInterface
{
    public readonly Factory $factory;

    /**
     * Cache directory for compiled templates (created as 0755).
     *
     * @param list<string> $viewPaths search paths used by the FileViewFinder (@include etc.)
     */
    public function __construct(
        array $viewPaths,
        public readonly string $cachePath,
    ) {
        $files = new \Illuminate\Filesystem\Filesystem();
        $compiler = new BladeCompiler($files, $cachePath);
        $engine = new CompilerEngine($compiler, $files);
        $resolver = new EngineResolver();
        $resolver->register('blade', static fn (): CompilerEngine => $engine);
        $resolver->register('php', static fn (): PhpEngine => new PhpEngine($files));
        $finder = new FileViewFinder($files, $viewPaths);
        $finder->flush();
        $this->factory = new PersistingFactory($resolver, $finder, new \Illuminate\Events\Dispatcher());
    }

    /**
     * Renders an absolute view file path with parameters.
     *
     * @param array<string, mixed> $params
     */
    public function render(string $file, array $params = []): string
    {
        return $this->factory->file($file, $params)->render();
    }

    /**
     * Shares a global variable with all Blade views (e.g. 'view' => Oikaze\Web\View).
     */
    public function share(string $key, mixed $value): void
    {
        $this->factory->share($key, $value);
    }

    /**
     * Clears @section/@push rendering state. Long-running processes (workers)
     * should call this between top-level renders to avoid cross-render leakage.
     */
    public function flushState(): void
    {
        $this->factory->flushState();
    }
}
