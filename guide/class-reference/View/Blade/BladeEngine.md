# class Oikaze\View\Blade\BladeEngine

Blade template engine adapter (illuminate/view)

```php
BladeEngine implements TemplateEngineInterface
```

```php
namespace Oikaze\View\Blade;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$cachePath: string` |  |
| `$factory: Illuminate\View\Factory` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $viewPaths, string $cachePath)` | Cache directory for compiled templates (created as 0755) |
| `->flushState() : void` | Clears @section/@push rendering state. Long-running processes (workers) should call this between top-level renders to avoid cross-render leakage |
| `->render(string $file, array $params = …) : string` | Renders an absolute view file path with parameters |
| `->share(string $key, mixed $value) : void` | Shares a global variable with all Blade views (e.g. 'view' => Oikaze\Web\View) |
