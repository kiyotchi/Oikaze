# class Oikaze\Soyokaze\SpaGenerator

`soyokaze spa` / `new --spa`: generates the SPA scaffold that runs on the M32/M33 server + runtime foundation (M34):

```php
SpaGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->configSnippet(array $options = …) : string` | The `'spa' => [...]` config to paste into the front controller (or `new` embeds it). Also hints at the UrlResolver pathPrefixes entry |
| `->generate(array $options = …) : array` | SPA 雛形(シェル/vanilla/vite)を生成(M34) |
