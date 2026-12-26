# class Oikaze\Soyokaze\ControllerGenerator

`soyokaze controller`: generates a standalone controller with the listed actions. Actions follow the standard CRUD conventions (view/create for existing models are opt-in via --model, else a render stub is emitted)

```php
ControllerGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$controllerNamespace: string` |  |
| `$controllersDir: string` |  |
| `$viewsDir: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $controllersDir = 'app/controllers', string $viewsDir = 'app/views', string $controllerNamespace = 'app\controllers', ?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $name, array $actions = …, ?string $modelClass = null) : array` | コントローラ+ビューの組を生成する(M13) |
