<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * SQLite schema introspection via PRAGMA statements.
 */
final class SqliteSchema extends Schema
{
    public function getTableNames(): array
    {
        $rows = $this->connection->createCommand()
            ->setSql("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
            ->queryColumn();

        return array_map(static fn (mixed $row): string => (string) $row, $rows);
    }

    protected function loadTableSchema(string $name): ?TableSchema
    {
        if (!in_array($name, $this->getTableNames(), true)) {
            return null;
        }

        $info = $this->connection->createCommand()
            ->setSql("PRAGMA table_info({$this->connection->quoteColumnName($name)})")
            ->queryAll();

        if ($info === []) {
            return null;
        }

        $columns = [];
        $primaryKey = [];

        // first pass: order primary keys by their pk ordinal
        $pkColumns = array_filter($info, static fn (array $row): bool => (int) $row['pk'] > 0);
        usort($pkColumns, static fn (array $a, array $b): int => (int) $a['pk'] <=> (int) $b['pk']);
        foreach ($pkColumns as $row) {
            $primaryKey[] = (string) $row['name'];
        }

        foreach ($info as $row) {
            $dbType = (string) $row['type'];
            $isSingleIntPk = count($primaryKey) === 1
                && in_array((string) $row['name'], $primaryKey, true)
                && stripos($dbType, 'int') !== false;
            // SQLite treats a single-column INTEGER PRIMARY KEY as a rowid alias
            // (autoincrement-like). The AUTOINCREMENT keyword / whole-statement
            // regex must NOT leak onto every column (M62: the broken :t binding
            // below had masked this by always yielding an empty $createSql).
            $isAutoIncrement = $isSingleIntPk;
            $columns[(string) $row['name']] = new ColumnSchema(
                name: (string) $row['name'],
                dbType: $dbType,
                phpType: $this->sqlitePhpType($dbType),
                isPrimaryKey: in_array((string) $row['name'], $primaryKey, true),
                isNullable: !((bool) $row['notnull']),
                defaultValue: $row['dflt_value'],
                isAutoIncrement: $isAutoIncrement,
            );
        }

        $foreignKeys = [];
        foreach ($this->connection->createCommand()
            ->setSql("PRAGMA foreign_key_list({$this->connection->quoteColumnName($name)})")
            ->queryAll() as $row) {
            $foreignKeys[] = [
                'columns' => [(string) $row['from']],
                'refTable' => (string) $row['table'],
                'refColumns' => [(string) $row['to']],
            ];
        }

        $indexes = [];
        foreach ($this->connection->createCommand()
            ->setSql("PRAGMA index_list({$this->connection->quoteColumnName($name)})")
            ->queryAll() as $row) {
            $indexes[] = (string) $row['name'];
        }

        return new TableSchema($name, $columns, $primaryKey, $foreignKeys, $indexes);
    }

    private function sqlitePhpType(string $dbType): string
    {
        $t = strtolower(preg_replace('/\(.*\)/', '', $dbType) ?? $dbType);

        return match (true) {
            str_contains($t, 'int') => 'integer',
            str_contains($t, 'float') || str_contains($t, 'double') || str_contains($t, 'real') || str_contains($t, 'num') => 'float',
            str_contains($t, 'bool') => 'boolean',
            default => 'string',
        };
    }
}
