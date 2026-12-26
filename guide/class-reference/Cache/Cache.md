# class Oikaze\Cache\Cache

Yii2-like cache component / facade wrapping a PSR-6 pool (M19)

```php
Cache
```

```php
namespace Oikaze\Cache;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Cache\CacheItemPoolInterface $pool)` | — |
| `->delete(string $key) : bool` | キャッシュを削除する |
| `->flush() : bool` | プール全体を空にする |
| `->get(string $key, mixed $default = null) : mixed` | キャッシュ値を取得(存在しない場合は既定値) |
| `->getHits() : int` | — |
| `->getMisses() : int` | — |
| `->getOrSet(string $key, callable $factory, DateInterval|int|null $ttl = null) : mixed` | キャッシュが無ければ生成して保存(M19) |
| `->has(string $key) : bool` | — |
| `->pool() : Psr\Cache\CacheItemPoolInterface` | — |
| `->resetCounters() : void` | — |
| `->set(string $key, mixed $value, DateInterval|int|null $ttl = null) : bool` | キャッシュを保存(TTL 付き) |
| `->simple() : Oikaze\Cache\SimpleCacheAdapter` | PSR-16 アダプタを取得する |
