# class Oikaze\Soyokaze\ModuleGenerator

`soyokaze module` / `new --module`: generates a Module skeleton (Module class, DefaultController, view, layout) for M25 modules

```php
ModuleGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->configSnippet(array|string $ids, array $options = …, int $indent = 8) : string` | Builds the `'modules' => [...]` config snippet for one or more module ids (comma-separated string or list). Nested ids produce nested `modules` |
| `->generate(string $id, array $options = …) : array` | ネスト対応モジュールの骨組みを生成(M25/M25+) |
