# class Oikaze\Web\View

Renders PHP view files similar to Yii2's View: explicit parameters, layouts, registered meta/css/js/asset bundles

```php
View
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$assetManager: ?Oikaze\Assets\AssetManager` |  |
| `$bladeCachePath: ?string` | Blade compiled-template cache directory; null = {dirname(first blade path)}/runtime/cache/blade (M51) |
| `$bladePaths: array` | Blade search paths (FileViewFinder); required before using blade views (M51) |
| `$cache: ?Oikaze\Cache\Cache` | optional cache backend for fragment caching (M24) |
| `$events: ?Oikaze\Events\EventDispatcher` | optional event dispatcher for beforeRender/afterRender view events (M24) |
| `$theme: array` | Theme path mapping: [original path prefix => override directory prefix] (M24). Example: ['/app/views' => '/app/themes/dark/views'] |
| `$title: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Assets\AssetManager $assetManager = null)` | — |
| `->beginCache(string $key, int $duration = 60) : bool` | Begins a cached block (Yii2 beginCache style). Returns false (and echoes cached content) on a cache hit, true on a miss |
| `->bladeEngine() : Oikaze\View\Blade\BladeEngine` | Returns the Blade engine, building it on first use (lazy, M51). Throws a helpful exception when illuminate/view is not installed |
| `->cache(string $key, int $duration, callable $renderer) : string` | M19 の Cache コンポーネントをビューに登録(部分キャッシュに利用) |
| `->endCache() : void` | Ends a cached block; stores the captured content and echoes it. Only called when beginCache() returned true (cache miss / no cache) |
| `->flushBladeState() : void` | Clears blade @section/@push rendering state when a blade engine exists. Top-level render calls (e.g. Controller::render) invoke this to isolate state between renders (M52) |
| `->head() : string` | Renders the registered <head> content (title, metas, css, js). Call this from the layout, inside <head> |
| `->registerAsset(string $bundleClass) : void` | Registers an asset bundle: publishes its files and records their URLs |
| `->registerCss(string $css) : void` | — |
| `->registerCssFile(string $url, array $attributes = …) : void` | — |
| `->registerJs(string $js) : void` | — |
| `->registerJsFile(string $url, array $attributes = …) : void` | — |
| `->registerMeta(array $attributes) : void` | — |
| `->renderAjax(string $view, array $params = …) : string` | Renders a view file without any layout wrapping (M24, for Ajax/PJAX responses) |
| `->renderFile(string $file, array $params = …) : string` | Renders a PHP view file with extracted parameters and returns the result |
| `->reset() : void` | Clears registrations (used between renders in tests) |
| `->setTitle(string $title) : void` | — |
