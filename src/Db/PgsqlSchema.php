<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * PostgreSQL schema introspection (M27) via information_schema / pg_catalog.
 * The SQL templates are exposed as public static methods so they can be
 * checked in tests without a live server (same approach as MySqlSchema).
 */
final class PgsqlSchema extends Schema
{
    public function getTableNames(): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(self::tablesSql())
            ->queryColumn();

        return array_map(static fn (mixed $row): string => (string) $row, $rows);
    }

    public static function tablesSql(): string
    {
        return 'SELECT tablename FROM pg_catalog.pg_tables'
            . ' WHERE schemaname = ANY (current_schemas(false))';
    }

    public static function columnsSql(string $table): string
    {
        return 'SELECT column_name, data_type, udt_name, is_nullable, column_default,'
            . ' character_maximum_length, numeric_precision, numeric_scale'
            . ' FROM information_schema.COLUMNS'
            . ' WHERE table_name = :name'
            . ' AND table_schema = ANY (current_schemas(false))'
            . ' -- table: ' . $table
            . ' ORDER BY ordinal_position';
    }

    public static function primaryKeySql(string $table): string
    {
        return 'SELECT kcu.column_name'
            . ' FROM information_schema.table_constraints tc'
            . ' JOIN information_schema.key_column_usage kcu'
            . '   ON tc.constraint_name = kcu.constraint_name'
            . '  AND tc.table_schema = kcu.table_schema'
            . ' WHERE tc.constraint_type = \'PRIMARY KEY\''
            . ' AND tc.table_name = :name'
            . ' AND tc.table_schema = ANY (current_schemas(false))'
            . ' -- table: ' . $table
            . ' ORDER BY kcu.ordinal_position';
    }

    public static function foreignKeysSql(string $table): string
    {
        return 'SELECT tc.constraint_name, kcu.column_name, ccu.table_name AS ref_table,'
            . ' ccu.column_name AS ref_column'
            . ' FROM information_schema.table_constraints tc'
            . ' JOIN information_schema.key_column_usage kcu'
            . '   ON tc.constraint_name = kcu.constraint_name'
            . '  AND tc.table_schema = kcu.table_schema'
            . ' JOIN information_schema.constraint_column_usage ccu'
            . '   ON tc.constraint_name = ccu.constraint_name'
            . '  AND tc.constraint_schema = ccu.constraint_schema'
            . ' WHERE tc.constraint_type = \'FOREIGN KEY\''
            . ' AND tc.table_name = :name'
            . ' AND tc.table_schema = ANY (current_schemas(false))'
            . ' -- table: ' . $table
            . ' ORDER BY kcu.ordinal_position';
    }

    public static function indexesSql(string $table): string
    {
        return 'SELECT indexname FROM pg_indexes'
            . ' WHERE tablename = :name'
            . " AND tablename || '_pkey' <> indexname"
            . ' -- table: ' . $table;
    }

    protected function loadTableSchema(string $name): ?TableSchema
    {
        $columns = $this->connection->createCommand()
            ->setSql(self::columnsSql($name))
            ->bindValue('name', $name)
            ->queryAll();

        if ($columns === []) {
            return null;
        }

        $primaryKey = array_map(
            static fn (mixed $row): string => (string) $row['column_name'],
            $this->connection->createCommand()
                ->setSql(self::primaryKeySql($name))
                ->bindValue('name', $name)
                ->queryAll(),
        );

        $schemaColumns = [];
        foreach ($columns as $row) {
            $columnName = (string) $row['column_name'];
            $dbType = self::fullDbType($row);
            $default = $row['column_default'];
            $schemaColumns[$columnName] = new ColumnSchema(
                name: $columnName,
                dbType: $dbType,
                phpType: self::phpTypeOf($dbType, (string) $row['udt_name']),
                isPrimaryKey: in_array($columnName, $primaryKey, true),
                isNullable: $row['is_nullable'] === 'YES',
                defaultValue: $default,
                isAutoIncrement: is_string($default) && str_contains($default, "nextval('"),
            );
        }

        return new TableSchema(
            $name,
            $schemaColumns,
            $primaryKey,
            $this->loadForeignKeys($name),
            $this->loadIndexes($name),
        );
    }

    /** @param array<string, mixed> $row information_schema.COLUMNS row */
    private static function fullDbType(array $row): string
    {
        $type = (string) $row['data_type'];
        if ($type === 'character varying' || $type === 'character') {
            $length = $row['character_maximum_length'];

            return $type === 'character' && $length === null
                ? 'character'
                : 'character varying(' . (int) $length . ')';
        }
        if (in_array($type, ['numeric', 'decimal'], true)) {
            return $type . '(' . (int) $row['numeric_precision'] . ',' . (int) $row['numeric_scale'] . ')';
        }

        return $type;
    }

    /**
     * PostgreSQL type → Oikaze PHP type.
     */
    public static function phpTypeOf(string $dbType, string $udtName = ''): string
    {
        $t = strtolower(trim(preg_replace('/\(.*/', '', $dbType) ?? $dbType));
        $u = strtolower($udtName);

        if (in_array($t, ['smallint', 'integer', 'bigint'], true) || in_array($u, ['int2', 'int4', 'int8'], true)) {
            return 'integer';
        }
        if (in_array($t, ['numeric', 'decimal', 'real', 'double precision', 'money'], true)) {
            return 'float';
        }
        if ($t === 'boolean' || $u === 'bool') {
            return 'boolean';
        }

        return 'string';
    }

    /**
     * Composite foreign keys are grouped into one entry per constraint.
     *
     * @return list<array<string, mixed>>
     */
    private function loadForeignKeys(string $name): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(self::foreignKeysSql($name))
            ->bindValue('name', $name)
            ->queryAll();

        $keys = [];
        foreach ($rows as $row) {
            $constraint = (string) $row['constraint_name'];
            $keys[$constraint]['columns'][] = (string) $row['column_name'];
            $keys[$constraint]['refTable'] = (string) $row['ref_table'];
            $keys[$constraint]['refColumns'][] = (string) $row['ref_column'];
        }

        return array_map(
            static fn (array $entry): array => [
                'columns' => array_values($entry['columns']),
                'refTable' => $entry['refTable'],
                'refColumns' => array_values($entry['refColumns']),
            ],
            array_values($keys),
        );
    }

    /**
     * @return list<string> index names (the primary key index is excluded)
     */
    private function loadIndexes(string $name): array
    {
        return array_map(
            static fn (mixed $row): string => (string) $row['indexname'],
            $this->connection->createCommand()
                ->setSql(self::indexesSql($name))
                ->bindValue('name', $name)
                ->queryAll(),
        );
    }
}
