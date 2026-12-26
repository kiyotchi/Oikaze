# class Oikaze\Cache\SimpleCacheAdapter

PSR-16 SimpleCache adapter on top of any PSR-6 cache pool

```php
SimpleCacheAdapter implements CacheInterface
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Cache\CacheItemPoolInterface $pool)` | — |
| `->clear() : bool` | — |
| `->delete(string $key) : bool` | — |
| `->deleteMultiple(iterable $keys) : bool` | — |
| `->get(string $key, mixed $default = null) : mixed` | — |
| `->getMultiple(iterable $keys, mixed $default = null) : iterable` | — |
| `->has(string $key) : bool` | — |
| `->set(string $key, mixed $value, DateInterval|int|null $ttl = null) : bool` | — |
| `->setMultiple(iterable $values, DateInterval|int|null $ttl = null) : bool` | — |
