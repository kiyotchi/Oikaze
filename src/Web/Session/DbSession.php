<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

use Oikaze\Db\Connection;

/**
 * Database-backed PHP session storage.
 *
 * Table:
 *   id VARCHAR(128) primary key, expire INTEGER, data BLOB, user_id INTEGER NULL
 */
final class DbSession implements \SessionHandlerInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $table = 'session',
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $rows = $this->connection->createCommand()
            ->setSql('SELECT data FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE id = :id AND expire >= :now')
            ->bindValues(['id' => $id, 'now' => time()])
            ->queryAll();

        return $rows === [] ? '' : (string) $rows[0]['data'];
    }

    public function write(string $id, string $data): bool
    {
        $driver = $this->connection->getDriverName();
        $time = time();

        if ($driver === 'mysql') {
            $sql = 'REPLACE INTO ' . $this->connection->quoteTableName($this->table)
                . ' (id, expire, data) VALUES (:id, :expire, :data)';
        } else {
            $sql = 'INSERT INTO ' . $this->connection->quoteTableName($this->table)
                . ' (id, expire, data) VALUES (:id, :expire, :data)'
                . ' ON CONFLICT(id) DO UPDATE SET expire = excluded.expire, data = excluded.data';
        }

        $this->connection->createCommand()
            ->setSql($sql)
            ->bindValues(['id' => $id, 'expire' => $time + self::gcLifetime(), 'data' => $data])
            ->execute();

        return true;
    }

    public function destroy(string $id): bool
    {
        $this->connection->createCommand()
            ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->table) . ' WHERE id = :id')
            ->bindValues(['id' => $id])
            ->execute();

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->connection->createCommand()
            ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE expire < :now')
            ->bindValues(['now' => time()])
            ->execute();
    }

    private static function gcLifetime(): int
    {
        return (int) \ini_get('session.gc_maxlifetime') ?: 1440;
    }
}
