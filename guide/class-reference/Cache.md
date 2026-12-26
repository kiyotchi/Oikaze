# Oikaze\Cache

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| ApcuCache | class | APCu-backed PSR-6 cache pool (optional M19 store; requires ext-apcu) |
| ArrayCache | class | In-memory PSR-6 cache pool (per request / tests) |
| Cache | class | Yii2-like cache component / facade wrapping a PSR-6 pool (M19) |
| CacheItem | class | PSR-6 cache item. Pools create instances (hit/miss); callers may mutate via set() / expiresAt() / expiresAfter() and pass the item back to save() |
| CacheKey | class | Cache key validation shared by PSR-6 and PSR-16 implementations |
| DbCache | class | Database-backed PSR-6 cache pool (optional M19 store) |
| FileCache | class | File-based PSR-6 cache pool (default framework cache store) |
| InvalidArgumentException | class | Thrown for invalid cache keys / arguments. Implements both the PSR-6 and PSR-16 InvalidArgumentException interfaces so callers can catch either |
| SimpleCacheAdapter | class | PSR-16 SimpleCache adapter on top of any PSR-6 cache pool |
