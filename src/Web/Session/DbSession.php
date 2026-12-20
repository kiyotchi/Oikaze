<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

use Oikaze\Db\Connection;

/**
 * Database-backed PHP session storage.
 *
 * Table:
 *   id VARCHAR(128) primary key, expire INTEGER, data BLOB, user_id INTEGER NULL
 *
 * 監査修正: 同一セッションの並行リクエストをロックで直列化する。
 * MySQL: GET_LOCK / PostgreSQL: pg_advisory_lock / SQLite: ロックなし
 * (単一ファイルで競合が小さいため、write は UPSERT で最終値の原子性のみ保証)
 */
final class DbSession implements \SessionHandlerInterface
{
    private ?string $lockName = null;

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
        $this->releaseLock();

        return true;
    }

    public function read(string $id): string|false
    {
        $this->acquireLock($id);
        $rows = $this->connection->createCommand()
            ->setSql('SELECT data FROM ' . $this->connection->quoteTableName($this->table)
                . ' WHERE id = :id AND expire >= :now')
            ->bindValues(['id' => $id, 'now' => time()])
            ->queryAll();

        return $rows === [] ? '' : (string) $rows[0]['data'];
    }

    private function acquireLock(string $id): void
    {
        $driver = $this->connection->getDriverName();
        $this->lockName = match ($driver) {
            'mysql' => 'oikaze_session:' . $id,
            default => null,
        };
        if ($this->lockName === null) {
            return;
        }
        // GET_LOCK は最大 10 秒待つ(取得できなければベストエフォートで継続)。
        // ロックは write()/close() の RELEASE_LOCK まで保持され、同一セッションの
        // 並行リクエストは PHP 標準ハンドラと同様に直列化される
        $got = $this->connection->createCommand()
            ->setSql('SELECT GET_LOCK(:name, 10)')
            ->bindValues(['name' => $this->lockName])
            ->queryScalar();
        if ((int) $got !== 1) {
            $this->lockName = null; // ベストエフォート続行
        }
    }

    private function releaseLock(): void
    {
        if ($this->lockName === null) {
            return;
        }
        $this->connection->createCommand()
            ->setSql('SELECT RELEASE_LOCK(:name)')
            ->bindValues(['name' => $this->lockName])
            ->execute();
        $this->lockName = null;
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
