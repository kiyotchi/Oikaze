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
     * Applies pending migrations in ascending order, up to and including the
     * given version.
     *
     * @return list<string> versions applied by this call
     */
    public function upTo(string $target): array
    {
        $versions = array_keys($this->discoverMigrations());

        return $this->upFromVersions($versions, $this->expandVersion($target));
    }

    /**
     * Rolls back applied migrations newer than the given version, newest
     * first (leaves the target version applied). Given `''`, rolls back all.
     *
     * @return list<string>
     */
    public function downTo(string $target = ''): array
    {
        $expanded = $target === '' ? '' : $this->expandVersion($target);
        $history = $this->getAppliedVersions();
        $targets = [];
        foreach (array_reverse($history) as $version) {
            if ($expanded !== '' && strcasecmp($version, $expanded) <= 0) {
                break;
            }
            $targets[] = $version;
        }

        $rolledBack = [];
        foreach ($targets as $version) {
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
     * Resolves a possibly-abbreviated version against the migration directory
     * (exact match first, then a unique case-insensitive prefix).
     */
    private function expandVersion(string $target): string
    {
        $known = array_keys($this->discoverMigrations());
        $exact = array_values(array_filter($known, static fn (string $v): bool => strcasecmp($v, $target) === 0));
        if ($exact !== []) {
            return $exact[0];
        }
        $prefix = array_values(array_filter($known, static fn (string $v): bool => str_starts_with($v, $target)));
        if (count($prefix) === 1) {
            return $prefix[0];
        }

        throw new \Oikaze\Base\Exception("Migration \"$target\" is not found or not unique.");
    }

    /**
     * @param list<string> $versions in ascending application order
     * @return list<string>
     */
    private function upFromVersions(array $versions, string $targetVersion): array
    {
        $this->ensureHistoryTable();

        $applied = [];
        foreach ($versions as $version) {
            if ($this->isApplied($version)) {
                continue;
            }
            if (strcasecmp($version, $targetVersion) > 0) {
                break;
            }

            $this->applyOne($version);
            $applied[] = $version;
        }

        return $applied;
    }

    private function applyOne(string $version): void
    {
        $classes = $this->discoverMigrations();
        $class = $classes[$version] ?? null;
        if ($class === null) {
            throw new \Oikaze\Base\Exception("Migration class not found for \"$version\".");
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
    }

    /**
     * @return list<string> versions applied by this call
     */
    public function up(int $limit = 0): array
    {
        $this->ensureHistoryTable();

        $applied = [];
        foreach (array_keys($this->discoverMigrations()) as $version) {
            if ($this->isApplied($version)) {
                continue;
            }

            $this->applyOne($version);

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
