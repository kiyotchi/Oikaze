# class Oikaze\Cache\ArrayCache

In-memory PSR-6 cache pool (per request / tests)

```php
ArrayCache implements CacheItemPoolInterface
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?callable $clock = null)` | — |
| `->clear() : bool` | — |
| `->commit() : bool` | — |
| `->deleteItem(string $key) : bool` | — |
| `->deleteItems(array $keys) : bool` | — |
| `->getItem(string $key) : Psr\Cache\CacheItemInterface` | — |
| `->getItems(array $keys = …) : iterable` | — |
| `->hasItem(string $key) : bool` | — |
| `->save(Psr\Cache\CacheItemInterface $item) : bool` | — |
| `->saveDeferred(Psr\Cache\CacheItemInterface $item) : bool` | — |
