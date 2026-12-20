<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Fluent SELECT query builder executed through the connection (data-only results).
 */
class Query
{
    /** @var array<int|string, mixed>|string */
    public array|string $select = [];

    /** SELECT DISTINCT (M27) */
    public bool $distinct = false;

    public mixed $from = '';

    public mixed $where = null;

    /** @var list<array{0: string, 1: string, 2: mixed}> pairs of join definition */
    public array $join = [];

    /** @var array<int, string|int|array{string, mixed, mixed}> */
    public array $groupBy = [];

    public mixed $having = null;

    /** @var array<int|string, string|int> column => direction */
    public array $orderBy = [];

    public ?int $limit = null;

    public ?int $offset = null;

    /** @var list<Query|string> */
    public array $union = [];

    /** @var array<string, mixed> */
    public array $params = [];

    /**
     * Column name (or callable) used to re-index rows in all() (M18).
     *
     * @var string|callable|null
     */
    public mixed $indexBy = null;

    /**
     * Query result cache duration (M19): null = disabled; 0 = never expire;
     * int > 0 = seconds; string = seconds or strtotime-compatible description.
     */
    public int|string|null $cacheDuration = null;

    public function __construct(public ?Connection $db = null)
    {
    }

    /**
     * Enables result caching for this query (all/one/scalar/column/count).
     *
     * The cache key is derived from the compiled SQL and bound parameters.
     * Requires a Cache configured on the Connection (`$connection->cache`).
     */
    public function cache(int|string|null $duration = 60): static
    {
        $this->cacheDuration = $duration;

        return $this;
    }

    /**
     * Re-indexes the result of all() by a column value or callback result.
     */
    public function indexBy(string|callable $column): static
    {
        $this->indexBy = $column;

        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $columns
     */
    public function select(array|string $columns): static
    {
        $this->select = $columns;

        return $this;
    }

    /** Prepends DISTINCT to the SELECT clause (M27). */
    public function distinct(bool $value = true): static
    {
        $this->distinct = $value;

        return $this;
    }

    public function from(mixed $tables): static
    {
        $this->from = $tables;

        return $this;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function where(mixed $condition, array $params = []): static
    {
        $this->where = $condition;
        $this->params = array_merge($this->params, $params);

        return $this;
    }

    /**
     * Same as where() but null values are skipped (hash conditions only).
     */
    /**
     * @param array<string, mixed> $params
     */
    public function filterWhere(mixed $condition, array $params = []): static
    {
        if (is_array($condition)) {
            $condition = array_filter(
                $condition,
                static fn (mixed $value): bool => $value !== null,
            );
        }

        return $this->where($condition, $params);
    }

    public function andWhere(mixed $condition): static
    {
        if ($this->where === null) {
            return $this->where($condition);
        }

        $this->where = ['and', $this->where, $condition];

        return $this;
    }

    public function orWhere(mixed $condition): static
    {
        $this->where = $this->where === null ? $condition : ['or', $this->where, $condition];

        return $this;
    }

    public function join(string $type, string $table, mixed $on): static
    {
        $this->join[] = [$type, $table, $on];

        return $this;
    }

    /**
     * @param array<int, string|int|array{string, mixed, mixed}> $columns column or [column, from, to]
     */
    public function groupBy(array|string $columns): static
    {
        $this->groupBy = is_string($columns) ? [$columns] : $columns;

        return $this;
    }

    public function having(mixed $condition): static
    {
        $this->having = $condition;

        return $this;
    }

    /**
     * @param array<int|string, string|int> $columns
     */
    public function orderBy(array $columns): static
    {
        $this->orderBy = $columns;

        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function offset(int $offset): static
    {
        $this->offset = $offset;

        return $this;
    }

    public function union(Query|string $query): static
    {
        $this->union[] = $query;

        return $this;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function addParams(array $params): static
    {
        $this->params = array_merge($this->params, $params);

        return $this;
    }

    public function createCommand(): Command
    {
        if ($this->db === null) {
            throw new DbException('Query requires a Connection. Pass one to the constructor.');
        }

        [$sql, $params] = (new QueryBuilder($this->db))->build($this);

        return $this->db->createCommand()->setSql($sql)->bindValues($params);
    }

    /**
     * Executes the SELECT and returns raw rows (used by Query::all() and ActiveQuery).
     *
     * @return list<array<string, mixed>>
     */
    protected function fetchRows(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->cached('all', fn (): array => $this->createCommand()->queryAll());

        return $rows;
    }

    /**
     * Rows as arrays (Query) or hydrated models (ActiveQuery), re-indexed when indexBy() is set.
     */
    public function all(): mixed
    {
        $rows = $this->fetchRows();

        if ($this->indexBy === null) {
            return $rows;
        }

        $result = [];
        foreach ($rows as $row) {
            $key = self::indexValue($row, $this->indexBy);
            if (is_int($key) || is_string($key)) {
                $result[$key] = $row;
            } else {
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed>|object $item
     * @param string|callable|null $indexBy
     */
    protected static function indexValue(array|object $item, mixed $indexBy): mixed
    {
        if (is_string($indexBy)) {
            if (is_array($item)) {
                return $item[$indexBy] ?? null;
            }
            if ($item instanceof ActiveRecord) {
                return $item->getAttributeValue($indexBy);
            }

            return $item->$indexBy ?? null;
        }
        if (is_callable($indexBy)) {
            return $indexBy($item);
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null row (ActiveQuery hydrates a model)
     */
    public function one(): mixed
    {
        $row = $this->cached('one', fn (): ?array => $this->createCommand()->queryOne());

        return is_array($row) ? $row : null;
    }

    public function scalar(): mixed
    {
        return $this->cached('scalar', fn (): mixed => $this->createCommand()->queryScalar());
    }

    /**
     * @return list<mixed>
     */
    public function column(): array
    {
        /** @var list<mixed> $columns */
        $columns = $this->cached('column', fn (): array => $this->createCommand()->queryColumn());

        return $columns;
    }

    /**
     * Runs $fetch directly or through the Connection's Cache (M19).
     *
     * @param \Closure(): mixed $fetch
     */
    private function cached(string $type, \Closure $fetch): mixed
    {
        [$enabled, $ttl] = $this->resolveCacheTtl();
        if (!$enabled) {
            return $fetch();
        }
        if ($this->db === null) {
            throw new \Oikaze\Base\InvalidConfigException('Query caching requires a Connection.');
        }
        $cache = $this->db->getCache();
        if ($cache === null) {
            throw new \Oikaze\Base\InvalidConfigException(
                'Query caching requires a Cache configured on the Connection (set Connection::$cache).',
            );
        }

        return $cache->getOrSet($this->cacheKey($type), $fetch, $ttl);
    }

    /**
     * @return array{0: bool, 1: int|null} [enabled, ttl seconds (null = never expires)]
     */
    private function resolveCacheTtl(): array
    {
        $duration = $this->cacheDuration;
        if ($duration === null) {
            return [false, null];
        }
        if (is_int($duration)) {
            if ($duration < 0) {
                return [false, null];
            }

            return [true, $duration === 0 ? null : $duration];
        }

        $duration = trim($duration);
        if ($duration === '') {
            return [false, null];
        }
        if (ctype_digit($duration)) {
            $seconds = (int) $duration;

            return [true, $seconds === 0 ? null : $seconds];
        }
        $timestamp = strtotime($duration);
        if ($timestamp === false) {
            throw new \Oikaze\Cache\InvalidArgumentException('Invalid query cache duration "' . $duration . '".');
        }
        $seconds = $timestamp - time();
        if ($seconds <= 0) {
            return [false, null];
        }

        return [true, $seconds];
    }

    private function cacheKey(string $type): string
    {
        \assert($this->db !== null);
        [$sql, $params] = (new QueryBuilder($this->db))->build($this);

        // 監査修正: キーに DSN を含める(共有キャッシュストアで別 DB の結果が
        // 返る混線を防ぐ。schema キーは既に DSN を含む)
        $dsn = $this->db->dsn;

        return 'query.' . $type . '.' . hash('sha256', $dsn . "\0" . $sql . "\0" . serialize($params));
    }

    public function exists(): bool
    {
        // 監査修正: scalar() の NULL 判定では「先頭列が NULL の既存行」を誤 false
        // 判定する。SELECT 1 … LIMIT 1 形式で行の在存を直接見る
        \assert($this->db !== null);
        [$sql, $params] = (new QueryBuilder($this->db))->build($this);
        $probe = 'SELECT 1 FROM (' . $sql . ') AS __exists LIMIT 1';
        $first = $this->db->createCommand()->setSql($probe)->bindValues($params)->queryScalar();

        return $first !== false && $first !== null;
    }

    public function count(): int
    {
        // 監査修正: having / union /groupBy を含むクエリでは WHERE 転写だと総数が
        // 誤るため、元クエリを丸ごとサブクエリ化して COUNT する
        if ($this->having !== null || $this->union !== [] || $this->groupBy !== []) {
            \assert($this->db !== null);
            [$sql, $params] = (new QueryBuilder($this->db))->build($this);
            $wrapped = 'SELECT COUNT(*) FROM (' . rtrim($sql, ';') . ') AS __count';

            return (int) ($this->db->createCommand()->setSql($wrapped)->bindValues($params)->queryScalar() ?? 0);
        }

        $countQuery = new self($this->db);
        $countQuery->select = ['cnt' => 'COUNT(*)'];
        $countQuery->from = $this->from;
        $countQuery->where = $this->where;
        $countQuery->join = $this->join;
        // groupBy/orderBy do not affect the total count in the common case
        $countQuery->params = $this->params;
        $countQuery->cacheDuration = $this->cacheDuration;

        return (int) ($countQuery->scalar() ?? 0);
    }
}
