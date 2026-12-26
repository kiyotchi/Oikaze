# class Oikaze\Soyokaze\TemplateLoader

Template resolution + rendering for the Soyokaze generators

```php
TemplateLoader
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?array $searchDirs = null)` | `null`(未指定)は {@see default()} と同じ解決(CWD/templates → framework 既定)。 空配列は「どこも検索しない」なのでテスト等の限定用途向け。 |
| `TemplateLoader::default() : self` | app `templates/` (when present in CWD) → framework defaults |
| `TemplateLoader::frameworkTemplatesDir() : string` | — |
| `->has(string $generator, string $name) : bool` | — |
| `->path(string $generator, string $name) : string` | Resolves a template file path |
| `->render(string $generator, string $name, array $placeholders = …) : string` | — |
