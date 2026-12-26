<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Base\NotFoundException;
use Oikaze\Base\UnknownPropertyException;

/**
 * Renders PHP view files similar to Yii2's View: explicit parameters,
 * layouts, registered meta/css/js/asset bundles.
 */
final class View
{
    public string $title = '';

    /** @var list<array<string, string>> meta attributes */
    private array $metas = [];

    /** @var list<array{0: string, 1: array<string, string>}> CSS files: [url, attrs] */
    private array $cssFiles = [];

    /** @var list<array{0: string, 1: array<string, string>}> JS files: [url, attrs] */
    private array $jsFiles = [];

    /** @var list<string> inline CSS */
    private array $css = [];

    /** @var list<string> inline JS */
    private array $js = [];

    /** optional cache backend for fragment caching (M24) */
    public ?\Oikaze\Cache\Cache $cache = null;

    /** optional event dispatcher for beforeRender/afterRender view events (M24) */
    public ?\Oikaze\Events\EventDispatcher $events = null;

    /**
     * Blade search paths (FileViewFinder); required before using blade views (M51).
     *
     * @var list<string>
     */
    public array $bladePaths = [];

    /** Blade compiled-template cache directory; null = {dirname(first blade path)}/runtime/cache/blade (M51) */
    public ?string $bladeCachePath = null;

    /** lazily built Blade engine (M51) */
    private ?\Oikaze\View\Blade\BladeEngine $bladeEngine = null;

    /**
     * Theme path mapping: [original path prefix => override directory prefix] (M24).
     * Example: ['/app/views' => '/app/themes/dark/views']
     *
     * @var array<string, string>
     */
    public array $theme = [];

    /** @var list<array{key: string, duration: int}> */
    private array $cacheStack = [];

    public function __construct(public ?\Oikaze\Assets\AssetManager $assetManager = null)
    {
    }

    /**
     * Renders a PHP view file with extracted parameters and returns the result.
     *
     * @param array<string, mixed> $params
     */
    public function renderFile(string $file, array $params = []): string
    {
        $file = $this->resolveThemeFile($file);

        if ($this->events !== null) {
            $event = new \Oikaze\View\ViewEvent($file, $params, \Oikaze\View\ViewEvent::BEFORE);
            $this->events->dispatch($event);
            $params = $event->params;
        }

        if (!is_file($file)) {
            throw new NotFoundException("View file \"$file\" does not exist.");
        }

        // M51: template engine dispatch — .blade.php goes through the Blade engine
        if (str_ends_with($file, '.blade.php')) {
            $content = $this->bladeEngine()->render($file, $params);
        } else {
            $content = (static function (string $___file, array $___params): string {
                // 監査修正: 予約キー($___file 等)がパラメータで上書きされ include 先を
                // 差し替えられる経路を塞ぐ
                unset(
                    $___params['___file'],
                    $___params['___params'],
                    $___params['___content'],
                    $___params['this'],
                );
                extract($___params, \EXTR_OVERWRITE);
                \ob_start();
                try {
                    include $___file;
                } finally {
                    // Buffer must close even if the include throws (parse errors etc.)
                    $___content = \ob_get_clean();
                }

                return $___content ?: '';
            })($file, $params);
        }

        if ($this->events !== null) {
            $after = new \Oikaze\View\ViewEvent($file, $params, \Oikaze\View\ViewEvent::AFTER, $content);
            $this->events->dispatch($after);
            $content = $after->output ?? $content;
        }

        return $content;
    }

    /**
     * Renders a view file without any layout wrapping (M24, for Ajax/PJAX responses).
     *
     * @param array<string, mixed> $params
     */
    public function renderAjax(string $view, array $params = []): string
    {
        return $this->renderFile($view, $params);
    }

    /**
     * Renders a fragment through the cache component (M24).
     * Duration 0 = never expires; negative = no caching.
     *
     * @param callable(): string $renderer
     */
    public function cache(string $key, int $duration, callable $renderer): string
    {
        if ($this->cache === null || $duration < 0) {
            return (string) $renderer();
        }
        $ttl = $duration > 0 ? $duration : null;

        return (string) $this->cache->getOrSet('view.' . hash('sha256', $key), $renderer, $ttl);
    }

    /**
     * Begins a cached block (Yii2 beginCache style).
     * Returns false (and echoes cached content) on a cache hit, true on a miss.
     */
    public function beginCache(string $key, int $duration = 60): bool
    {
        if ($this->cache !== null) {
            $item = $this->cache->pool()->getItem('view.' . hash('sha256', $key));
            if ($item->isHit()) {
                echo (string) $item->get();

                return false;
            }
        }

        ob_start();
        $this->cacheStack[] = ['key' => $key, 'duration' => $duration];

        return true;
    }

    /**
     * Ends a cached block; stores the captured content and echoes it.
     * Only called when beginCache() returned true (cache miss / no cache).
     */
    public function endCache(): void
    {
        $frame = array_pop($this->cacheStack);
        if ($frame === null) {
            return;
        }
        $content = (string) ob_get_clean();

        if ($this->cache !== null) {
            $ttl = $frame['duration'] > 0 ? $frame['duration'] : null;
            $item = $this->cache->pool()->getItem('view.' . hash('sha256', $frame['key']));
            $item->set($content);
            if ($ttl !== null) {
                $item->expiresAfter($ttl);
            }
            $this->cache->pool()->save($item);
        }
        echo $content;
    }

    private function resolveThemeFile(string $file): string
    {
        foreach ($this->theme as $from => $to) {
            if ($from !== '' && str_starts_with($file, $from)) {
                $candidate = rtrim($to, '/') . substr($file, \strlen($from));
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return $file;
    }

    // ---- registration ---------------------------------------------------------

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    /**
     * @param array<string, string> $attributes
     */
    public function registerMeta(array $attributes): void
    {
        $this->metas[] = $attributes;
    }

    public function registerCss(string $css): void
    {
        $this->css[] = $css;
    }

    /**
     * @param array<string, string> $attributes
     */
    public function registerCssFile(string $url, array $attributes = []): void
    {
        $this->cssFiles[] = [$url, $attributes];
    }

    public function registerJs(string $js): void
    {
        $this->js[] = $js;
    }

    /**
     * @param array<string, string> $attributes
     */
    public function registerJsFile(string $url, array $attributes = []): void
    {
        $this->jsFiles[] = [$url, $attributes];
    }

    /**
     * Registers an asset bundle: publishes its files and records their URLs.
     *
     * @param class-string<\Oikaze\Assets\AssetBundle> $bundleClass
     */
    public function registerAsset(string $bundleClass): void
    {
        if ($this->assetManager === null) {
            throw new UnknownPropertyException('No AssetManager configured for the view.');
        }

        [$cssUrls, $jsUrls] = $this->assetManager->ensure([$bundleClass]);

        foreach ($cssUrls as $url) {
            $this->registerCssFile($url);
        }
        foreach ($jsUrls as $url) {
            $this->registerJsFile($url, ['defer' => '']);
        }
    }

    // ---- output in layouts -----------------------------------------------------

    /**
     * Renders the registered <head> content (title, metas, css, js).
     * Call this from the layout, inside <head>.
     */
    public function head(): string
    {
        $head = '';

        $title = $this->title !== '' ? $this->title : \Oikaze\Base\I18N::appName();
        $head .= '<title>' . \Oikaze\Web\Html::encode($title) . '</title>' . "\n";

        foreach ($this->metas as $attributes) {
            $head .= '<meta' . Html::attributes($attributes) . '>' . "\n";
        }

        foreach ($this->css as $css) {
            $head .= "<style>\n" . $css . "\n</style>\n";
        }

        foreach ($this->cssFiles as [$url, $attributes]) {
            $head .= '<link rel="stylesheet" href="' . Html::encode($url) . '"' . Html::attributes($attributes) . '>' . "\n";
        }

        foreach ($this->jsFiles as [$url, $attributes]) {
            $head .= '<script src="' . Html::encode($url) . '"' . Html::attributes($attributes) . "></script>\n";
        }

        foreach ($this->js as $js) {
            $head .= "<script>\n" . $js . "\n</script>\n";
        }

        return $head;
    }

    /**
     * Clears registrations (used between renders in tests).
     */
    public function reset(): void
    {
        $this->title = '';
        $this->metas = [];
        $this->cssFiles = [];
        $this->jsFiles = [];
        $this->css = [];
        $this->js = [];
    }

    /**
     * Clears blade @section/@push rendering state when a blade engine exists.
     * Top-level render calls (e.g. Controller::render) invoke this to isolate
     * state between renders (M52).
     */
    public function flushBladeState(): void
    {
        $this->bladeEngine?->flushState();
    }

    /**
     * Returns the Blade engine, building it on first use (lazy, M51).
     * Throws a helpful exception when illuminate/view is not installed.
     */
    public function bladeEngine(): \Oikaze\View\Blade\BladeEngine
    {
        if ($this->bladeEngine === null) {
            if (!\class_exists(\Illuminate\View\Factory::class)) {
                throw new \Oikaze\Base\InvalidConfigException(
                    'Blade engine requested but illuminate/view is not installed.'
                    . ' Run: composer require illuminate/view',
                );
            }
            if ($this->bladePaths === []) {
                throw new \Oikaze\Base\InvalidConfigException(
                    'No Blade search paths configured. Set Oikaze\Web\View::$bladePaths'
                    . ' (Application sets them from your viewPath).',
                );
            }
            $engine = new \Oikaze\View\Blade\BladeEngine(
                $this->bladePaths,
                $this->bladeCachePath ?? \dirname($this->bladePaths[0]) . '/runtime/cache/blade',
            );
            $engine->share('view', $this);
            $this->bladeEngine = $engine;
        }

        return $this->bladeEngine;
    }
}
