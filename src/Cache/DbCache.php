<?php

declare(strict_types=1);

namespace Oikaze\Cache;

use Oikaze\Db\Connection;

/**
 * Database-backed PSR-6 cache pool (optional M19 store).
 *
 * Required table (create via migration):
 *
 *   CREATE TABLE cache_item (
 *       key_hash  VARCHAR(64) PRIMARY KEY,
 *       value     TEXT NOT NULL,
 *       expires   INTEGER NULL
 *   );
 *
 * Values are serialized + base64 encoded; expired/corrupted rows are deleted
 * and treated as cache misses.
 */
final class DbCache implements \Psr\Cache\CacheItemPoolInterface
{
    /** @var (\Closure(): int)|null */
    private readonly ?\Closure $clock;

    /** @var array<string, CacheItem> */
    private array $deferred = [];

    /**
     * @param (callable(): int)|null $clock optional time source (tests)
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly string $table = 'cache_item',
        ?callable $clock = null,
    ) {
        $this->clock = $clock !== null ? \Closure::fromCallable($clock) : null;
    }

    public function getItem(string $key): \Psr\Cache\CacheItemInterface
    {
        CacheKey::validate($key);
        $rows = $this->connection->createCommand()
            ->setSql(
                'SELECT ' . $this->quote('value') . ', ' . $this->quote('expires')
                . ' FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE ' . $this->quote('key_hash') . ' = :hash',
            )
            ->bindValues(['hash' => $this->hash($key)])
            ->queryAll();

        if ($rows === []) {
            return new CacheItem($key, false, null, $this->clock);
        }

        $row = $rows[0];
        $expires = $row['expires'] ?? null;
        $expires = $expires === null ? null : (int) $expires;
        if ($expires !== null && $expires <= $this->now()) {
            $this->deleteItem($key);

            return new CacheItem($key, false, null, $this->clock);
        }

        $decoded = base64_decode((string) ($row['value'] ?? ''), true);
        $data = $decoded === false ? false : @unserialize($decoded, ['allowed_classes' => true]);
        if ($data === false && $decoded !== serialize(false)) {
            $this->deleteItem($key);

            return new CacheItem($key, false, null, $this->clock);
        }

        return new CacheItem($key, true, $data, $this->clock);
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
        $this->connection->createCommand()
            ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->table))
            ->execute();

        return true;
    }

    public function deleteItem(string $key): bool
    {
        CacheKey::validate($key);
        $this->connection->createCommand()
            ->setSql(
                'DELETE FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE ' . $this->quote('key_hash') . ' = :hash',
            )
            ->bindValues(['hash' => $this->hash($key)])
            ->execute();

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
            throw new InvalidArgumentException('DbCache can only save CacheItem instances created by this pool.');
        }
        CacheKey::validate($item->getKey());
        $hash = $this->hash($item->getKey());
        $expires = $item->getExpirationTimestamp();

        if ($expires !== null && $expires <= $this->now()) {
            $this->deleteItem($item->getKey());

            return true;
        }

        try {
            $payload = base64_encode(serialize($item->getRawValue()));
        } catch (\Throwable) {
            return false;
        }

        $table = $this->connection->quoteTableName($this->table);
        $updated = $this->connection->createCommand()
            ->setSql(
                'UPDATE ' . $table . ' SET ' . $this->quote('value') . ' = :value, '
                . $this->quote('expires') . ' = :expires WHERE ' . $this->quote('key_hash') . ' = :hash',
            )
            ->bindValues(['value' => $payload, 'expires' => $expires, 'hash' => $hash])
            ->execute();

        if ($updated === 0) {
            try {
                $this->connection->createCommand()
                    ->setSql(
                        'INSERT INTO ' . $table . ' (' . $this->quote('key_hash') . ', '
                        . $this->quote('value') . ', ' . $this->quote('expires')
                        . ') VALUES (:hash, :value, :expires)',
                    )
                    ->bindValues(['hash' => $hash, 'value' => $payload, 'expires' => $expires])
                    ->execute();
            } catch (\Oikaze\Db\DbException) {
                // 監査修正: 同一キーの並行 miss で INSERT が衝突しても、PSR-6 の
                // save() 契約どおり false(=保存失敗)を返す。例外は漏れさせない
                return false;
            }
        }

        return true;
    }

    public function saveDeferred(\Psr\Cache\CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidArgumentException('DbCache can only defer CacheItem instances created by this pool.');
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

    private function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    private function quote(string $column): string
    {
        return $this->connection->quoteColumnName($column);
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }
}
