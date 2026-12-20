<?php

declare(strict_types=1);

namespace Oikaze\Web\StaticTemplate;

use Oikaze\Db\Connection;
use Oikaze\Db\Query;

/**
 * Read-only row object returned by `createModelObject()` (M17).
 *
 * - `$model->column` / `$model['column']`: column value (columns win over relation names)
 * - `$model->relationName`: lazily loaded list of related ModelRecords (hasMany,
 *   always an array) cached on the instance
 * - unknown properties read as null; assignment throws
 *
 * @phpstan-type RelationDef array{
 *     tableName: string,
 *     key: list<string>,
 *     relation: array<string, string>,
 *     where: mixed,
 *     orderBy: array<string, string>
 * }
 *
 * @implements \ArrayAccess<string, mixed>
 */
final class ModelRecord implements \ArrayAccess
{
    /** @var array<string, list<ModelRecord>> */
    private array $relationCache = [];

    /**
     * @param array<string, mixed> $attributes column => value
     * @param list<string> $keyColumns primary key column names
     * @param array<string, RelationDef> $relations objectName => normalized relation definition
     */
    public function __construct(
        private readonly array $attributes,
        private readonly array $keyColumns = [],
        private readonly array $relations = [],
        private readonly ?Connection $connection = null,
    ) {
    }

    public function __get(string $name): mixed
    {
        if (array_key_exists($name, $this->attributes)) {
            return $this->attributes[$name];
        }
        if (isset($this->relations[$name])) {
            return $this->relationCache[$name] ??= $this->loadRelation($name);
        }

        return null;
    }

    public function __isset(string $name): bool
    {
        if (array_key_exists($name, $this->attributes)) {
            return $this->attributes[$name] !== null;
        }

        return isset($this->relations[$name]);
    }

    public function __set(string $name, mixed $value): void
    {
        throw new StaticTemplateException('ModelRecord is read-only: cannot set "' . $name . '".');
    }

    public function __unset(string $name): void
    {
        throw new StaticTemplateException('ModelRecord is read-only: cannot unset "' . $name . '".');
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * Primary key value (scalar for a single-column key, key => value map for composite keys).
     */
    public function getKey(): mixed
    {
        if ($this->keyColumns === []) {
            return null;
        }
        if (\count($this->keyColumns) === 1) {
            return $this->attributes[$this->keyColumns[0]] ?? null;
        }

        $key = [];
        foreach ($this->keyColumns as $column) {
            $key[$column] = $this->attributes[$column] ?? null;
        }

        return $key;
    }

    /**
     * @return list<ModelRecord>
     */
    private function loadRelation(string $name): array
    {
        $definition = $this->relations[$name];
        if ($this->connection === null) {
            throw new StaticTemplateException('No database connection is available for relation "' . $name . '".');
        }

        $conditions = [];
        foreach ($definition['relation'] as $relatedColumn => $parentColumn) {
            $conditions[$relatedColumn] = $this->attributes[$parentColumn] ?? null;
        }

        $where = $conditions;
        if ($definition['where'] !== null && $definition['where'] !== []) {
            $where = ['and', $conditions, $definition['where']];
        }

        $query = new Query($this->connection);
        $query->select('*')->from($definition['tableName'])->where($where);
        if ($definition['orderBy'] !== []) {
            $query->orderBy($definition['orderBy']);
        }

        $rows = $query->all();
        $records = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    /** @var array<string, mixed> $row */
                    $records[] = new self($row, $definition['key'], [], $this->connection);
                }
            }
        }

        return $records;
    }

    public function offsetExists(mixed $offset): bool
    {
        return is_string($offset) && $this->__isset($offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->__get((string) $offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new StaticTemplateException('ModelRecord is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new StaticTemplateException('ModelRecord is read-only.');
    }
}
