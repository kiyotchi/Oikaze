# Oikaze\Cache

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ApcuCache](./Cache/ApcuCache.md) | class | APCu-backed PSR-6 cache pool (optional M19 store; requires ext-apcu) |
| [ArrayCache](./Cache/ArrayCache.md) | class | In-memory PSR-6 cache pool (per request / tests) |
| [Cache](./Cache/Cache.md) | class | Yii2-like cache component / facade wrapping a PSR-6 pool (M19) |
| [CacheItem](./Cache/CacheItem.md) | class | PSR-6 cache item. Pools create instances (hit/miss); callers may mutate via set() / expiresAt() / expiresAfter() and pass the item back to save() |
| [CacheKey](./Cache/CacheKey.md) | class | Cache key validation shared by PSR-6 and PSR-16 implementations |
| [DbCache](./Cache/DbCache.md) | class | Database-backed PSR-6 cache pool (optional M19 store) |
| [FileCache](./Cache/FileCache.md) | class | File-based PSR-6 cache pool (default framework cache store) |
| [InvalidArgumentException](./Cache/InvalidArgumentException.md) | class | Thrown for invalid cache keys / arguments. Implements both the PSR-6 and PSR-16 InvalidArgumentException interfaces so callers can catch either |
| [SimpleCacheAdapter](./Cache/SimpleCacheAdapter.md) | class | PSR-16 SimpleCache adapter on top of any PSR-6 cache pool |
