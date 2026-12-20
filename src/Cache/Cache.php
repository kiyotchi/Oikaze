<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * Yii2-like cache component / facade wrapping a PSR-6 pool (M19).
 *
 * - `getOrSet($key, $factory, $ttl)`: returns the cached value or runs $factory
 *   once and stores its result.
 * - TTL convention: null = never expires; int > 0 = seconds; int <= 0 = do not
 *   keep the entry (PSR-16 semantics); DateInterval supported.
 * - hit/miss counters are provided for diagnostics and tests.
 * - `simple()` returns a PSR-16 adapter for the same pool.
 */
final class Cache
{
    private int $hits = 0;

    private int $misses = 0;

    public function __construct(private readonly \Psr\Cache\CacheItemPoolInterface $pool)
    {
    }

    public function pool(): \Psr\Cache\CacheItemPoolInterface
    {
        return $this->pool;
    }

    public function simple(): SimpleCacheAdapter
    {
        return new SimpleCacheAdapter($this->pool);
    }

    /**
     * @param callable(): mixed $factory
     * @param int|\DateInterval|null $ttl null = no expiry
     */
    public function getOrSet(string $key, callable $factory, int|\DateInterval|null $ttl = null): mixed
    {
        $item = $this->pool->getItem($key);
        if ($item->isHit()) {
            $this->hits++;

            return $item->get();
        }

        $this->misses++;
        $value = $factory();
        $item->set($value);
        if ($ttl !== null) {
            $item->expiresAfter($ttl);
        }
        $this->pool->save($item);

        return $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->pool->getItem($key);
        if ($item->isHit()) {
            $this->hits++;

            return $item->get();
        }
        $this->misses++;

        return $default;
    }

    public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
    {
        $item = $this->pool->getItem($key);
        $item->set($value);
        if ($ttl !== null) {
            $item->expiresAfter($ttl);
        }

        return $this->pool->save($item);
    }

    public function has(string $key): bool
    {
        return $this->pool->hasItem($key);
    }

    public function delete(string $key): bool
    {
        return $this->pool->deleteItem($key);
    }

    public function flush(): bool
    {
        return $this->pool->clear();
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function getMisses(): int
    {
        return $this->misses;
    }

    public function resetCounters(): void
    {
        $this->hits = 0;
        $this->misses = 0;
    }
}
