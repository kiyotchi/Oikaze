# class Oikaze\Spa\ManifestResolver

Resolves build manifests for the SPA shell (M32). Two formats:

```php
ManifestResolver
```

```php
namespace Oikaze\Spa;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$entry: string` |  |
| `$format: string` |  |
| `$logger: ?Psr\Log\LoggerInterface` |  |
| `$path: ?string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?string $path = null, ?string $format = 'oikaze', string $entry = 'resources/js/app.js', ?Psr\Log\LoggerInterface $logger = null)` | — |
| `->resolve() : array` | — |
