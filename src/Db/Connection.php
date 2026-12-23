<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Component;

/**
 * PDO-based database connection with driver-aware quoting, lazy connect and
 * nested transactions (outer transaction = BEGIN, inner = SAVEPOINT).
 */
final class Connection extends Component
{
    public string $dsn = '';

    public string $username = '';

    public string $password = '';

    public string $charset = 'utf8mb4';

    /** prepended to `{{%name}}` table references in quoteTableName() (M27, optional) */
    public string $tablePrefix = '';

    /** @var array<string, mixed> extra PDO attributes to set on connect */
    public array $pdoAttributes = [];

    /** optional cache component used by Query::cache() and schema caching (M19) */
    public ?\Oikaze\Cache\Cache $cache = null;

    /** > 0 = cache introspected TableSchema objects for that many seconds via $cache (0 = disabled) */
    public int $schemaCacheDuration = 0;

    private ?\PDO $pdo = null;

    private ?Schema $schemaCache = null;

    private int $transactionLevel = 0;

    /** number of statements prepared/executed (diagnostics & tests, M18) */
    private int $queryCount = 0;

    /** cumulative seconds spent preparing statements (M42 debug toolbar) */
    private float $queryTime = 0.0;

    private bool $queryTimingActive = false;

    private float $queryStart = 0.0;

    /**
     * @param array<string, mixed> $config e.g. ['dsn' => 'sqlite:...', 'username' => '', 'password' => '']
     */
    public function __construct(array $config = [])
    {
        $config['class'] = null;
        unset($config['class']);

        parent::configure($config);
    }

    public function getPdo(): \PDO
    {
        if ($this->pdo === null) {
            $options = [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => $this->getDriverName() === 'mysql',
            ];
            if ($this->getDriverName() === 'mysql') {
                // one statement per query() call — stacked-injection hardening for
                // every query path, not only the AI/agent tools.
                // PHP 8.5 deprecates the PDO::MYSQL_ATTR_* aliases; Pdo\Mysql
                // exists since 8.4, and on 8.2/8.3 the old alias is the only option.
                $multiStatements = defined('\\Pdo\\Mysql::ATTR_MULTI_STATEMENTS')
                    ? constant('\\Pdo\\Mysql::ATTR_MULTI_STATEMENTS')
                    : \PDO::MYSQL_ATTR_MULTI_STATEMENTS;
                $options[$multiStatements] = false;
            }
            foreach ($this->pdoAttributes as $attribute => $value) {
                $options[$attribute] = $value;
            }

            try {
                $this->pdo = new \PDO($this->dsn, $this->username, $this->password, $options);
            } catch (\PDOException $e) {
                throw new DbException($e->getMessage(), '', [], $e);
            }
        }

        return $this->pdo;
    }

    /** @return string 'sqlite' | 'mysql' | 'pgsql' | ... */
    public function getDriverName(): string
    {
        $prefix = (string) strstr($this->dsn, ':', true);

        $aliases = [
            'mariadb' => 'mysql',
        ];

        return $aliases[$prefix] ?? $prefix;
    }

    public function createCommand(): Command
    {
        return new Command($this);
    }

    /** @internal called by Command when a statement is prepared */
    public function recordQuery(): void
    {
        $this->queryCount++;
        $start = microtime(true);
        $this->queryTimingActive = true;
        $this->queryStart = $start;
    }

    /** @internal called by Command when the prepared statement finished executing */
    public function recordQueryDone(): void
    {
        if ($this->queryTimingActive) {
            $this->queryTime += microtime(true) - $this->queryStart;
            $this->queryTimingActive = false;
        }
    }

    /** total seconds spent in SQL (M42) */
    public function getQueryTime(): float
    {
        return $this->queryTime;
    }

    public function resetQueryStats(): void
    {
        $this->queryCount = 0;
        $this->queryTime = 0.0;
    }

    /** Number of statements prepared since the counter was reset (tests / diagnostics). */
    public function getQueryCount(): int
    {
        return $this->queryCount;
    }

    public function resetQueryCount(): void
    {
        $this->queryCount = 0;
    }

    public function createQuery(): Query
    {
        return new Query($this);
    }

    public function getCache(): ?\Oikaze\Cache\Cache
    {
        return $this->cache;
    }

    public function getSchema(): Schema
    {
        if ($this->schemaCache === null) {
            $this->schemaCache = match ($this->getDriverName()) {
                'sqlite' => new SqliteSchema($this),
                'mysql' => new MySqlSchema($this),
                'pgsql' => new PgsqlSchema($this),
                default => throw new DbException("Unsupported driver: {$this->getDriverName()}"),
            };
        }

        return $this->schemaCache;
    }

    /**
     * Runs $callback inside a transaction; nested calls use SAVEPOINTs.
     *
     * @template T
     * @param \Closure(Connection): T $callback
     * @return T
     */
    public function transaction(\Closure $callback): mixed
    {
        $outer = $this->transactionLevel;

        try {
            if ($outer === 0) {
                $this->getPdo()->beginTransaction();
            } else {
                $savepoint = $this->quoteSavepoint($outer);
                $this->createCommand()->setSql("SAVEPOINT $savepoint")->execute();
            }

            $this->transactionLevel = $outer + 1;

            $result = $callback($this);

            if ($outer === 0) {
                // DDL (e.g. CREATE TABLE) issues an implicit commit on MySQL /
                // MariaDB, leaving nothing to commit — guard instead of throwing.
                if ($this->getPdo()->inTransaction()) {
                    $this->getPdo()->commit();
                }
            } else {
                $this->releaseSavepoint($outer);
            }

            return $result;
        } catch (\Throwable $e) {
            $this->transactionLevel = $outer;
            if ($outer === 0) {
                try {
                    if ($this->getPdo()->inTransaction()) {
                        $this->getPdo()->rollBack();
                    }
                } catch (\PDOException) {
                }
            } else {
                // a nested DDL on MySQL/MariaDB implicitly committed and dropped
                // the savepoint — ROLLBACK TO it would throw and replace the
                // original exception; degrade to a level sync instead
                try {
                    $savepoint = $this->quoteSavepoint($outer);
                    $this->createCommand()->setSql("ROLLBACK TO SAVEPOINT $savepoint")->execute();
                } catch (\PDOException $rollbackError) {
                    if (!$this->savepointVanished($rollbackError)) {
                        throw $rollbackError;
                    }
                    // implicit commit already materialized any DDL — levels below
                    // will collapse through their own finally blocks
                }
            }

            throw $e;
        } finally {
            $this->transactionLevel = $outer;
        }
    }

    private function releaseSavepoint(int $outer): void
    {
        $savepoint = $this->quoteSavepoint($outer);
        try {
            $this->createCommand()->setSql("RELEASE SAVEPOINT $savepoint")->execute();
        } catch (\PDOException $e) {
            if ($this->savepointVanished($e)) {
                // nested DDL implicitly committed: treat the savepoint layer as
                // committed too instead of failing a successful callback
                return;
            }

            throw $e;
        }
    }

    private function savepointVanished(\PDOException $e): bool
    {
        $driverCode = is_array($e->errorInfo) && isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;

        return $this->getDriverName() === 'mysql'
            && $driverCode === 1305
            && str_contains(strtolower($e->getMessage()), 'savepoint');
    }

    private function quoteSavepoint(int $level): string
    {
        return 'LEVEL' . $level;
    }

    public function quoteTableName(string $name): string
    {
        $quote = self::getQuotePair($this->getDriverName());

        if ($name === '*') {
            return $name;
        }

        // Yii2-style {{%table}} syntax: {{ }} delimit the name, a leading '%'
        // prepends $tablePrefix (M27).
        if (str_starts_with($name, '{{') && str_ends_with($name, '}}')) {
            $name = substr($name, 2, -2);
            if (str_starts_with($name, '%')) {
                $name = $this->tablePrefix . substr($name, 1);
            }
        }

        // Table alias / database prefix: quote each part.
        if (str_contains($name, '.')) {
            $parts = array_map(
                static fn (string $p): string => self::quoteSimpleName(trim($p), $quote[0], $quote[1]),
                explode('.', $name, 2),
            );

            return implode('.', $parts);
        }

        return self::quoteSimpleName($name, $quote[0], $quote[1]);
    }

    public function quoteColumnName(string $name): string
    {
        if (str_contains($name, '(')) { // raw expression e.g. COUNT(*)
            return $name;
        }

        $quote = self::getQuotePair($this->getDriverName());

        if (str_contains($name, '.')) {
            $parts = array_map(
                static fn (string $p): string => self::quoteSimpleName(trim($p), $quote[0], $quote[1]),
                explode('.', $name, 2),
            );

            return implode('.', $parts);
        }

        return self::quoteSimpleName($name, $quote[0], $quote[1]);
    }

    /**
     * @return array{0: string, 1: string} opening/closing quote characters
     */
    public static function getQuotePair(string $driver): array
    {
        return str_starts_with($driver, 'mysql') ? ['`', '`'] : ['"', '"'];
    }

    private static function quoteSimpleName(string $name, string $open, string $close): string
    {
        return $open . str_replace($close, $close . $close, $name) . $close;
    }
}
