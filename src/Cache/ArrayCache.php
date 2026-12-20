<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * In-memory PSR-6 cache pool (per request / tests).
 */
final class ArrayCache implements \Psr\Cache\CacheItemPoolInterface
{
    /** @var array<string, array{value: mixed, expires: int|null}> */
    private array $items = [];

    /** @var array<string, CacheItem> */
    private array $deferred = [];

    /** @var (\Closure(): int)|null */
    private readonly ?\Closure $clock;

    /**
     * @param (callable(): int)|null $clock optional time source (tests)
     */
    public function __construct(?callable $clock = null)
    {
        $this->clock = $clock !== null ? \Closure::fromCallable($clock) : null;
    }

    public function getItem(string $key): \Psr\Cache\CacheItemInterface
    {
        CacheKey::validate($key);

        if (isset($this->items[$key])) {
            $entry = $this->items[$key];
            if (!$this->isExpired($entry['expires'])) {
                return new CacheItem($key, true, $entry['value'], $this->clock);
            }
            unset($this->items[$key]);
        }

        return new CacheItem($key, false, null, $this->clock);
    }

    /**
     * @param string[] $keys
     * @return iterable<string, \Psr\Cache\CacheItemInterface>
     */
    public function getItems(array $keys = []): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('Cache keys must be strings.');
            }
            $result[$key] = $this->getItem($key);
        }

        return $result;
    }

    public function hasItem(string $key): bool
    {
        return $this->getItem($key)->isHit();
    }

    public function clear(): bool
    {
        $this->items = [];
        $this->deferred = [];

        return true;
    }

    public function deleteItem(string $key): bool
    {
        CacheKey::validate($key);
        unset($this->items[$key]);

        return true;
    }

    /**
     * @param string[] $keys
     */
    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('Cache keys must be strings.');
            }
            $this->deleteItem($key);
        }

        return true;
    }

    public function save(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('ArrayCache can only save CacheItem instances created by this pool.');
        }
        CacheKey::validate($item->getKey());
        $expires = $item->getExpirationTimestamp();
        if ($this->isExpired($expires)) {
            unset($this->items[$item->getKey()]);

            return true;
        }
        $this->items[$item->getKey()] = [
            'value' => $item->getRawValue(),
            'expires' => $expires,
        ];

        return true;
    }

    public function saveDeferred(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('ArrayCache can only defer CacheItem instances created by this pool.');
        }
        CacheKey::validate($item->getKey());
        $this->deferred[$item->getKey()] = $item;

        return true;
    }

    public function commit(): bool
    {
        $ok = true;
        foreach ($this->deferred as $item) {
            $ok = $this->save($item) && $ok;
        }
        $this->deferred = [];

        return $ok;
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }

    private function isExpired(?int $expires): bool
    {
        return $expires !== null && $expires <= $this->now();
    }
}
