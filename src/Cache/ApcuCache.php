<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * APCu-backed PSR-6 cache pool (optional M19 store; requires ext-apcu).
 */
final class ApcuCache implements \Psr\Cache\CacheItemPoolInterface
{
    /** @var (\Closure(): int)|null */
    private readonly ?\Closure $clock;

    /** @var array<string, CacheItem> */
    private array $deferred = [];

    /**
     * @param (callable(): int)|null $clock optional time source (tests)
     */
    public function __construct(
        private readonly string $prefix = 'oikaze.',
        ?callable $clock = null,
    ) {
        if (!\function_exists('apcu_fetch')) {
            throw new \RuntimeException('ApcuCache requires the APCu extension (ext-apcu).');
        }
        // インストール済みでも CLI で apc.enable_cli=0 の環境では store が常に失敗するため明示する。
        if (\PHP_SAPI === 'cli' && \filter_var(\ini_get('apc.enable_cli'), FILTER_VALIDATE_BOOL) === false) {
            throw new \RuntimeException('ApcuCache cannot be used on CLI: set apc.enable_cli=1 (ini).');
        }
        $this->clock = $clock !== null ? \Closure::fromCallable($clock) : null;
    }

    public function getItem(string $key): \Psr\Cache\CacheItemInterface
    {
        CacheKey::validate($key);
        $success = false;
        $stored = \apcu_fetch($this->prefix . $key, $success);
        if ($success !== true || !is_array($stored) || !array_key_exists('value', $stored) || !array_key_exists('expires', $stored)) {
            return new CacheItem($key, false, null, $this->clock);
        }
        $expires = $stored['expires'];
        if ($expires !== null && (!is_int($expires) || $expires <= $this->now())) {
            \apcu_delete($this->prefix . $key);

            return new CacheItem($key, false, null, $this->clock);
        }

        return new CacheItem($key, true, $stored['value'], $this->clock);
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
        $this->deferred = [];
        if (class_exists(\APCUIterator::class)) {
            \apcu_delete(new \APCUIterator('/^' . preg_quote($this->prefix, '/') . '/'));

            return true;
        }

        return \apcu_clear_cache();
    }

    public function deleteItem(string $key): bool
    {
        CacheKey::validate($key);
        \apcu_delete($this->prefix . $key);

        return true;
    }

    /**
     * @param string[] $keys
     */
    public function deleteItems(array $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('Cache keys must be strings.');
            }
            $ok = $this->deleteItem($key) && $ok;
        }

        return $ok;
    }

    public function save(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('ApcuCache can only save CacheItem instances created by this pool.');
        }
        CacheKey::validate($item->getKey());
        $expires = $item->getExpirationTimestamp();
        if ($expires !== null && $expires <= $this->now()) {
            $this->deleteItem($item->getKey());

            return true;
        }
        $ttl = $expires === null ? 0 : max(1, $expires - $this->now());

        return (bool) \apcu_store($this->prefix . $item->getKey(), [
            'value' => $item->getRawValue(),
            'expires' => $expires,
        ], $ttl);
    }

    public function saveDeferred(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('ApcuCache can only defer CacheItem instances created by this pool.');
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
}
