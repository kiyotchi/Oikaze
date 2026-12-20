<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * File-based PSR-6 cache pool (default framework cache store).
 *
 * Each item is stored as a serialized array in `{path}/{sha256(key)}.cache`
 * with an expiry timestamp; writes go through a temp file + rename (atomic).
 * Corrupted or expired files are removed and treated as a cache miss.
 */
final class FileCache implements \Psr\Cache\CacheItemPoolInterface
{
    /** @var (\Closure(): int)|null */
    private readonly ?\Closure $clock;

    /** @var array<string, CacheItem> */
    private array $deferred = [];

    /**
     * @param string $path cache directory (created lazily on first write)
     * @param (callable(): int)|null $clock optional time source (tests)
     */
    public function __construct(
        private readonly string $path = 'runtime/cache',
        ?callable $clock = null,
    ) {
        $this->clock = $clock !== null ? \Closure::fromCallable($clock) : null;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getItem(string $key): \Psr\Cache\CacheItemInterface
    {
        CacheKey::validate($key);
        $file = $this->fileFor($key);
        if (!is_file($file)) {
            return new CacheItem($key, false, null, $this->clock);
        }

        $content = @file_get_contents($file);
        if (!is_string($content)) {
            return new CacheItem($key, false, null, $this->clock);
        }

        $data = @unserialize($content, ['allowed_classes' => true]);
        if (!is_array($data) || !array_key_exists('value', $data) || !array_key_exists('expires', $data)) {
            @unlink($file);

            return new CacheItem($key, false, null, $this->clock);
        }

        $expires = $data['expires'];
        if ($expires !== null && (!is_int($expires) || $expires <= $this->now())) {
            @unlink($file);

            return new CacheItem($key, false, null, $this->clock);
        }

        return new CacheItem($key, true, $data['value'], $this->clock);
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
        // 監査修正: PSR-6 の clear() はこのプールが管理する *.cache エントリだけ
        // を消す(ディレクトリ配下の非キャッシュファイルを巻き込まない)。
        // 全消しの CLI は flush() を使う
        if (is_dir($this->path)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                /** @var \SplFileInfo $item */
                if (!$item->isDir() && $item->getExtension() === 'cache') {
                    @unlink((string) $item->getPathname());
                }
            }
        }
        $this->deferred = [];

        return true;
    }

    /**
     * Removes every file (and empty subdirectory) under the cache directory and
     * returns the number of files removed. Used by the explicit `cache/flush`
     * CLI command (operator-invoked, intentionally wipe-everything).
     */
    public function flush(): int
    {
        if (!is_dir($this->path)) {
            return 0;
        }

        $removed = 0;
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            /** @var \SplFileInfo $item */
            if ($item->isDir() && !$item->isLink()) {
                @rmdir((string) $item->getPathname());
                continue;
            }
            if (@unlink((string) $item->getPathname())) {
                $removed++;
            }
        }

        return $removed;
    }

    public function deleteItem(string $key): bool
    {
        CacheKey::validate($key);
        $file = $this->fileFor($key);
        if (!is_file($file)) {
            return true;
        }

        return @unlink($file);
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
            throw new InvalidArgumentException('FileCache can only save CacheItem instances created by this pool.');
        }
        CacheKey::validate($item->getKey());
        $file = $this->fileFor($item->getKey());
        $expires = $item->getExpirationTimestamp();

        if ($expires !== null && $expires <= $this->now()) {
            if (is_file($file)) {
                @unlink($file);
            }

            return true;
        }

        if (!is_dir($this->path) && !@mkdir($this->path, 0777, true) && !is_dir($this->path)) {
            return false;
        }

        try {
            $payload = serialize(['value' => $item->getRawValue(), 'expires' => $expires]);
        } catch (\Throwable) {
            return false;
        }

        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
            @unlink($tmp);

            return false;
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }

    public function saveDeferred(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('FileCache can only defer CacheItem instances created by this pool.');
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

    private function fileFor(string $key): string
    {
        return rtrim($this->path, '/\\') . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.cache';
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }
}
