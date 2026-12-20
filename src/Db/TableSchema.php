<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Introspected table metadata (used by ActiveRecord and Soyokaze).
 */
final class TableSchema
{
    /** @param array<string, ColumnSchema> $columns column name => schema */
    public function __construct(
        public readonly string $name,
        public readonly array $columns,
        /** @var list<string> */
        public readonly array $primaryKey = [],
        /** @var list<array<string, mixed>> */
        public readonly array $foreignKeys = [],
        /** @var list<string> */
        public readonly array $indexes = [],
    ) {
    }

    /** @return list<string> */
    public function getColumnNames(): array
    {
        return array_keys($this->columns);
    }

    public function getColumn(string $name): ?ColumnSchema
    {
        return $this->columns[$name] ?? null;
    }
}
