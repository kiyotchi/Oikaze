<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * PSR-16 SimpleCache adapter on top of any PSR-6 cache pool.
 */
final class SimpleCacheAdapter implements \Psr\SimpleCache\CacheInterface
{
    public function __construct(private readonly \Psr\Cache\CacheItemPoolInterface $pool)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->pool->getItem($key);

        return $item->isHit() ? $item->get() : $default;
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $item = $this->pool->getItem($key);
        $item->set($value);
        if ($ttl !== null) {
            $item->expiresAfter($ttl);
        }

        return $this->pool->save($item);
    }

    public function delete(string $key): bool
    {
        return $this->pool->deleteItem($key);
    }

    public function clear(): bool
    {
        return $this->pool->clear();
    }

    /**
     * @param iterable<string> $keys
     * @return iterable<string, mixed>
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($this->normalizeKeys($keys) as $key) {
            $result[$key] = $this->get($key, $default);
        }

        return $result;
    }

    /**
     * @param iterable<string, mixed> $values
     */
    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        $ok = true;
        foreach ($values as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('SimpleCache keys must be strings.');
            }
            $ok = $this->set($key, $value, $ttl) && $ok;
        }

        return $ok;
    }

    /**
     * @param iterable<string> $keys
     */
    public function deleteMultiple(iterable $keys): bool
    {
        $ok = true;
        foreach ($this->normalizeKeys($keys) as $key) {
            $ok = $this->delete($key) && $ok;
        }

        return $ok;
    }

    public function has(string $key): bool
    {
        return $this->pool->hasItem($key);
    }

    /**
     * @param iterable<string> $keys
     * @return list<string>
     */
    private function normalizeKeys(iterable $keys): array
    {
        $list = [];
        foreach ($keys as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('SimpleCache keys must be strings.');
            }
            CacheKey::validate($key);
            $list[] = $key;
        }

        return $list;
    }
}
