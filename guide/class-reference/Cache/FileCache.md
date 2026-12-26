# class Oikaze\Cache\FileCache

File-based PSR-6 cache pool (default framework cache store)

```php
FileCache implements CacheItemPoolInterface
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $path = 'runtime/cache', ?callable $clock = null)` | — |
| `->clear() : bool` | — |
| `->commit() : bool` | — |
| `->deleteItem(string $key) : bool` | — |
| `->deleteItems(array $keys) : bool` | — |
| `->flush() : int` | Removes every file (and empty subdirectory) under the cache directory and returns the number of files removed. Used by the explicit `cache/flush` CLI command (operator-invoked, intentionally wipe-everything) |
| `->getItem(string $key) : Psr\Cache\CacheItemInterface` | — |
| `->getItems(array $keys = …) : iterable` | — |
| `->getPath() : string` | — |
| `->hasItem(string $key) : bool` | — |
| `->save(Psr\Cache\CacheItemInterface $item) : bool` | — |
| `->saveDeferred(Psr\Cache\CacheItemInterface $item) : bool` | — |
