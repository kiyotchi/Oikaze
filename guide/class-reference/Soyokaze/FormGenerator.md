# class Oikaze\Soyokaze\FormGenerator

`soyokaze form`: generates a standalone FormModel `views/{plural}/form.php` for an existing ActiveRecord model (mirrors the model's rules())

```php
FormGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$i18n: bool` |  |
| `$modelNamespace: string` |  |
| `$modelsDir: string` |  |
| `$viewsDir: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $modelsDir = 'app/models', string $viewsDir = 'app/views', string $modelNamespace = 'app\models', ?Oikaze\Soyokaze\TemplateLoader $loader = null, bool $i18n = false)` | — |
| `->generate(string $modelClass) : array` | FormModel+ビューを生成する(M13) |
