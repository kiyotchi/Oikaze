<?php

declare(strict_types=1);

namespace Oikaze\Web\StaticTemplate;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\Query;

/**
 * Runtime behind the globals `loadModelTemplate()` / `createModelObject()` (M17).
 *
 * Started by StaticTemplateHandler while a public/*.php template is included;
 * `current()` throws outside that context.
 *
 * @phpstan-import-type RelationDef from ModelRecord
 */
final class ModelTemplateRuntime
{
    private static ?self $current = null;

    private bool $loaded = false;

    /**
     * @param array<string, mixed> $queryParams
     */
    private function __construct(
        private readonly ?Connection $connection,
        private readonly array $queryParams,
    ) {
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    public static function begin(?Connection $connection, array $queryParams = []): self
    {
        return self::$current = new self($connection, $queryParams);
    }

    public static function end(): void
    {
        self::$current = null;
    }

    public static function current(): self
    {
        return self::$current
            ?? throw new StaticTemplateException('loadModelTemplate() / createModelObject() can only be used inside a static template.');
    }

    public function markLoaded(): void
    {
        $this->loaded = true;
    }

    /**
     * @param array<string, mixed> $modelTemplate
     * @return array{count: int, offset: int, limit: int, model: list<ModelRecord>}
     */
    public function createModelObject(array $modelTemplate): array
    {
        if (!$this->loaded) {
            throw new StaticTemplateException('loadModelTemplate() must be called before createModelObject().');
        }

        $table = self::identifier($modelTemplate['tableName'] ?? null, 'tableName');
        $keyColumns = self::keyColumns($modelTemplate['key'] ?? null, 'key');
        $where = self::whereCondition($modelTemplate['query'] ?? [], 'query');
        $orderBy = self::orderBy($modelTemplate['orderBy'] ?? [], 'orderBy');
        $sortable = self::stringList($modelTemplate['sortable'] ?? [], 'sortable');
        $sortKey = self::stringOption($modelTemplate['sortKey'] ?? 'sort', 'sortKey');
        $offsetKey = self::stringOption($modelTemplate['offsetKey'] ?? 'offset', 'offsetKey');
        $limit = self::limit($modelTemplate['limit'] ?? 25);
        $relations = self::relations($modelTemplate['relation'] ?? []);

        $connection = $this->connection();

        $offset = self::resolveOffset($this->queryParams[$offsetKey] ?? null);
        $resolvedOrder = self::resolveSort(
            $this->queryParams[$sortKey] ?? null,
            $sortable,
            $orderBy,
            $keyColumns,
        );

        $countQuery = new Query($connection);
        $countQuery->select(['cnt' => 'COUNT(*)'])->from($table);
        if ($where !== null) {
            $countQuery->where($where);
        }
        $count = (int) ($countQuery->scalar() ?? 0);

        $query = new Query($connection);
        $query->select('*')->from($table);
        if ($where !== null) {
            $query->where($where);
        }
        if ($resolvedOrder !== []) {
            $query->orderBy($resolvedOrder);
        }
        $query->limit($limit)->offset($offset);

        $rows = $query->all();
        $models = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    /** @var array<string, mixed> $row */
                    $models[] = new ModelRecord($row, $keyColumns, $relations, $connection);
                }
            }
        }

        return [
            'count' => $count,
            'offset' => $offset,
            'limit' => $limit,
            'model' => $models,
        ];
    }

    private function connection(): Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }
        if (ActiveRecord::hasDb()) {
            return ActiveRecord::getDb();
        }

        throw new StaticTemplateException(
            'No database connection is available: register Oikaze\\Db\\Connection in Application components or call ActiveRecord::setDb().',
        );
    }

    private static function identifier(mixed $value, string $label): string
    {
        if (!is_string($value) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) !== 1) {
            throw new StaticTemplateException('Invalid identifier for "' . $label . '".');
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private static function keyColumns(mixed $value, string $label): array
    {
        if (is_string($value)) {
            return [self::identifier($value, $label)];
        }
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            $columns = [];
            foreach ($value as $column) {
                $columns[] = self::identifier($column, $label);
            }

            return $columns;
        }

        throw new StaticTemplateException('"' . $label . '" must be a column name or a non-empty list of column names.');
    }

    private static function stringOption(mixed $value, string $label): string
    {
        if (!is_string($value) || $value === '') {
            throw new StaticTemplateException('"' . $label . '" must be a non-empty string.');
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value, string $label): array
    {
        if (!is_array($value)) {
            throw new StaticTemplateException('"' . $label . '" must be a list of column names.');
        }
        $list = [];
        foreach ($value as $item) {
            $list[] = self::identifier($item, $label);
        }

        return $list;
    }

    private static function limit(mixed $value): int
    {
        if (!is_int($value) || $value < 1) {
            throw new StaticTemplateException('"limit" must be an integer of 1 or more.');
        }

        return $value;
    }

    private static function whereCondition(mixed $query, string $label): mixed
    {
        if ($query === null) {
            return null;
        }
        if (!is_array($query)) {
            throw new StaticTemplateException('"' . $label . '" must be an array of conditions.');
        }
        if ($query === []) {
            return null;
        }
        if (!array_is_list($query)) {
            return $query; // a single hash condition
        }
        $conditions = array_values($query);
        if (\count($conditions) === 1) {
            return $conditions[0];
        }

        return ['and', ...$conditions];
    }

    /**
     * @return array<string, string> column => ASC|DESC
     */
    private static function orderBy(mixed $orderBy, string $label): array
    {
        if ($orderBy === null || $orderBy === []) {
            return [];
        }
        if (!is_array($orderBy)) {
            throw new StaticTemplateException('"' . $label . '" must be an array.');
        }

        $normalized = [];
        foreach ($orderBy as $key => $value) {
            if (is_int($key)) {
                $column = self::identifier($value, $label);
                $normalized[$column] = 'ASC';

                continue;
            }
            $column = self::identifier($key, $label);
            if (!is_string($value) || !in_array(strtoupper($value), ['ASC', 'DESC'], true)) {
                throw new StaticTemplateException('Invalid order direction for "' . $column . '" (use ASC or DESC).');
            }
            $normalized[$column] = strtoupper($value);
        }

        return $normalized;
    }

    /**
     * @return array<string, RelationDef>
     */
    private static function relations(mixed $relations): array
    {
        if ($relations === null) {
            return [];
        }
        if (!is_array($relations)) {
            throw new StaticTemplateException('"relation" must be a list of relation definitions.');
        }

        $normalized = [];
        foreach ($relations as $relation) {
            if (!is_array($relation)) {
                throw new StaticTemplateException('Each relation definition must be an array.');
            }

            $table = self::identifier($relation['tableName'] ?? null, 'relation.tableName');
            $key = self::keyColumns($relation['key'] ?? null, 'relation.key');

            $objectName = $relation['objectName'] ?? null;
            if (!is_string($objectName)
                || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $objectName) !== 1
                || str_starts_with($objectName, '__')
                || method_exists(ModelRecord::class, $objectName)
            ) {
                throw new StaticTemplateException('Invalid relation "objectName".');
            }
            if (isset($normalized[$objectName])) {
                throw new StaticTemplateException('Duplicate relation objectName "' . $objectName . '".');
            }

            $map = $relation['relation'] ?? null;
            if (!is_array($map) || $map === []) {
                throw new StaticTemplateException('"relation.relation" must be a non-empty map of related column => parent column.');
            }
            $normalizedMap = [];
            foreach ($map as $relatedColumn => $parentColumn) {
                $normalizedMap[self::identifier((string) $relatedColumn, 'relation.relation')]
                    = self::identifier($parentColumn, 'relation.relation');
            }

            $normalized[$objectName] = [
                'tableName' => $table,
                'key' => $key,
                'relation' => $normalizedMap,
                'where' => self::whereCondition($relation['query'] ?? [], 'relation.query'),
                'orderBy' => self::orderBy($relation['orderBy'] ?? [], 'relation.orderBy'),
            ];
        }

        return $normalized;
    }

    private static function resolveOffset(mixed $raw): int
    {
        if (is_int($raw)) {
            return max(0, $raw);
        }
        if (is_string($raw) && preg_match('/^\d+$/', trim($raw)) === 1) {
            return (int) trim($raw);
        }

        return 0;
    }

    /**
     * @param list<string> $sortable whitelist
     * @param array<string, string> $staticOrder
     * @param list<string> $keyColumns
     * @return array<string, string>
     */
    private static function resolveSort(mixed $raw, array $sortable, array $staticOrder, array $keyColumns): array
    {
        if (!is_string($raw) || $sortable === []) {
            return $staticOrder;
        }

        $whitelist = array_flip($sortable);
        $resolved = [];
        foreach (explode(',', $raw) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }

            $direction = 'ASC';
            if (str_starts_with($token, '-')) {
                $direction = 'DESC';
                $token = substr($token, 1);
            } elseif (str_starts_with($token, '+')) {
                $token = substr($token, 1);
            }
            $column = trim($token);

            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column) !== 1) {
                continue;
            }
            if (!isset($whitelist[$column]) || array_key_exists($column, $resolved)) {
                continue;
            }

            $resolved[$column] = $direction;
        }

        if ($resolved === []) {
            return $staticOrder;
        }

        // Stable paging: append the primary key as a tie-breaker when missing.
        foreach ($keyColumns as $keyColumn) {
            if (!array_key_exists($keyColumn, $resolved)) {
                $resolved[$keyColumn] = 'ASC';
            }
        }

        return $resolved;
    }
}
