# abstract class Oikaze\Assets\AssetBundle

Declares the CSS/JS of a feature. Bundles may depend on other bundles. CSS entries listed in $tailwindEntry are compiled with the Tailwind CLI

```php
AssetBundle
```

```php
namespace Oikaze\Assets;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$basePath: string` | absolute (or view-relative) path of the bundle's source directory |
| `$css: array` |  |
| `$depends: array` |  |
| `$js: array` |  |
| `$sourceDirs: array` | Directories Tailwind should scan. Paths are relative to basePath (may traverse with ../). Empty = rely on the entry file's own |
| `$tailwindEntry: ?string` | Tailwind entry file relative to basePath; null = no Tailwind build |
## メソッド

| メソッド | 概要 |
|---|---|

| `->init() : void` | — |
