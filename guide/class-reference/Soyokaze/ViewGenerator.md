# class Oikaze\Soyokaze\ViewGenerator

`soyokaze view`: generates a template file for an existing controller+action. The action need not exist — the view is placed at {viewsDir}/{controllerId}/{viewName}.php so a future action renders it

```php
ViewGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$viewsDir: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $viewsDir = 'app/views', ?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $controllerId, string $actionId, array $params = …) : array` | 指定コントローラ/アクションのビューを生成(M13) |
