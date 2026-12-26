# class Oikaze\Cache\DbCache

Database-backed PSR-6 cache pool (optional M19 store)

```php
DbCache implements CacheItemPoolInterface
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $table = 'cache_item', ?callable $clock = null)` | — |
| `->clear() : bool` | — |
| `->commit() : bool` | — |
| `->deleteItem(string $key) : bool` | — |
| `->deleteItems(array $keys) : bool` | — |
| `->getItem(string $key) : Psr\Cache\CacheItemInterface` | — |
| `->getItems(array $keys = …) : iterable` | — |
| `->hasItem(string $key) : bool` | — |
| `->save(Psr\Cache\CacheItemInterface $item) : bool` | — |
| `->saveDeferred(Psr\Cache\CacheItemInterface $item) : bool` | — |
