# class Oikaze\Spa\SpaRuntimeAsset

Publishes the built-in SPA runtime JS through AssetManager (content-hash caching). The runtime itself (`oikaze-spa.js`) is a dependency-free ES module; M33 extends it with the router / API client / store

```php
SpaRuntimeAsset extends AssetBundle
```

```php
namespace Oikaze\Spa;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$basePath: string` |  |
| `$js: array` |  |
