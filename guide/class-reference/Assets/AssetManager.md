# class Oikaze\Assets\AssetManager

Publishes asset bundle files to a runtime directory with content-hashed URLs, and builds Tailwind CSS via the Tailwind CLI (npx @tailwindcss/cli)

```php
AssetManager
```

```php
namespace Oikaze\Assets;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$basePath: string` |  |
| `$logger: ?Oikaze\Log\Logger` |  |
| `$npxBinary: string` |  |
| `$urlPrefix: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $basePath = 'runtime/assets', string $urlPrefix = '/assets/', ?Oikaze\Log\Logger $logger = null, string $npxBinary = 'npx')` | — |
| `->ensure(array $bundleClasses) : array` | Ensures the bundles (and their dependencies) are published and returns the asset URLs in dependency order |
