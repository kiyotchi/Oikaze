# class Oikaze\Cache\CacheItem

PSR-6 cache item. Pools create instances (hit/miss); callers may mutate via set() / expiresAt() / expiresAfter() and pass the item back to save()

```php
CacheItem implements CacheItemInterface
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $key, bool $hit = false, mixed $value = null, ?Closure $clock = null)` | — |
| `->expiresAfter(DateInterval|int|null $time) : self` | — |
| `->expiresAt(?DateTimeInterface $expiration) : self` | — |
| `->get() : mixed` | — |
| `->getKey() : string` | — |
| `->isHit() : bool` | — |
| `->set(mixed $value) : self` | — |
