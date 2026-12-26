<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Applies migration classes from a directory, keeping versions in a history
 * table. Migrations run in ascending file-name order; each one is executed
 * inside a transaction.
 */
final class Migrator
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $path,
        public string $historyTable = 'migration',
    ) {
    }

    public function __debugInfo(): array
    {
        return [];
    }

    /**
     * Applies pending migrations in ascending order.
     *
     * @param int $limit apply at most this many pending migrations (0 = all)
     * @return list<string> versions applied by this call
     */
    public function up(int $limit = 0): array
    {
        $this->ensureHistoryTable();

        $applied = [];
        foreach ($this->discoverMigrations() as $version => $class) {
            if ($this->isApplied($version)) {
                continue;
            }

            /** @var Migration $migration */
            $migration = new $class($this->connection);
            $this->connection->transaction(function () use ($migration, $version): void {
                $migration->up();
                $this->connection->createCommand()
                    ->setSql('INSERT INTO ' . $this->connection->quoteTableName($this->historyTable)
                        . ' (version, apply_time) VALUES (:version, :time)')
                    ->bindValues(['version' => $version, 'time' => time()])
                    ->execute();
            });

            $applied[] = $version;
            if ($limit > 0 && count($applied) >= $limit) {
                break;
            }
        }

        return $applied;
    }

    /**
     * Rolls back the given number of migrations (newest first).
     *
     * @return list<string>
     */
    public function down(int $steps = 1): array
    {
        $this->ensureHistoryTable();

        $history = $this->getAppliedVersions();
        $pending = array_slice(array_reverse($history), 0, $steps);

        $rolledBack = [];
        foreach ($pending as $version) {
            $classes = $this->discoverMigrations();
            $class = $classes[$version] ?? null;
            if ($class === null) {
                throw new \Oikaze\Base\Exception("Migration class not found for \"$version\".");
            }

            /** @var Migration $migration */
            $migration = new $class($this->connection);
            $this->connection->transaction(function () use ($migration, $version): void {
                $migration->down();
                $this->connection->createCommand()
                    ->setSql('DELETE FROM ' . $this->connection->quoteTableName($this->historyTable)
                        . ' WHERE version = :version')
                    ->bindValues(['version' => $version])
                    ->execute();
            });

            $rolledBack[] = $version;
        }

        return $rolledBack;
    }

    /**
     * @return list<string> applied versions, oldest first
     */
    public function getAppliedVersions(): array
    {
        $this->ensureHistoryTable();

        return array_map(
            'strval',
            $this->connection->createCommand()
                ->setSql('SELECT version FROM ' . $this->connection->quoteTableName($this->historyTable)
                    . ' ORDER BY apply_time, version')
                ->queryColumn(),
        );
    }

    /**
     * Scans the migration directory.
     *
     * @return array<string, class-string> version => migration class
     */
    public function discoverMigrations(): array
    {
        if (!is_dir($this->path)) {
            return [];
        }

        $migrations = [];
        $iterator = new \DirectoryIterator($this->path);
        foreach ($iterator as $file) {
            if ($file->isDot() || $file->getExtension() !== 'php' || $file->isDir()) {
                continue;
            }
            $version = $file->getBasename('.php');
            require_once $file->getPathname();
            if (!class_exists($version, false)) {
                throw new \Oikaze\Base\Exception(
                    "Migration file \"$file\" must declare a class named \"$version\".",
                );
            }
            $migrations[$version] = $version;
        }

        ksort($migrations);

        return $migrations;
    }

    public function isApplied(string $version): bool
    {
        return in_array($version, $this->getAppliedVersions(), true);
    }

    private function ensureHistoryTable(): void
    {
        if (in_array($this->historyTable, $this->connection->getSchema()->getTableNames(), true)) {
            return;
        }

        $builder = new SchemaBuilder($this->connection);
        $builder->createTable($this->historyTable, [
            'version' => new Column('pk-string'),
            'apply_time' => new Column('integer', default: null, notNull: false),
        ]);
    }
}
