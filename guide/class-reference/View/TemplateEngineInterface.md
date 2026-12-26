# interface Oikaze\View\TemplateEngineInterface

A template engine renders a view file (absolute path) with parameters. Implemented by the built-in PHP include engine (in Web\View) and the optional Blade engine

```php
TemplateEngineInterface
```

```php
namespace Oikaze\View;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->render(string $file, array $params = …) : string` | Renders the given absolute view file path with parameters and returns the output |
