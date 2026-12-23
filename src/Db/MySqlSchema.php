<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * MySQL / MariaDB schema introspection via information_schema (M27: foreign
 * keys, secondary indexes and comments are now loaded). The SQL templates are
 * public static methods so tests can verify them without a live server.
 */
final class MySqlSchema extends Schema
{
    public function getTableNames(): array
    {
        $rows = $this->connection->createCommand()
            ->setSql('SHOW TABLES')
            ->queryColumn();

        return array_map(static fn (mixed $row): string => (string) $row, $rows);
    }

    public static function foreignKeysSql(string $table): string
    {
        return 'SELECT CONSTRAINT_NAME, ORDINAL_POSITION, COLUMN_NAME,'
            . ' REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME'
            . ' FROM information_schema.KEY_COLUMN_USAGE'
            . ' WHERE TABLE_SCHEMA = DATABASE()'
            . ' AND TABLE_NAME = :name'
            . ' AND REFERENCED_TABLE_NAME IS NOT NULL'
            . ' -- table: ' . $table
            . ' ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION';
    }

    public static function indexesSql(string $table): string
    {
        return 'SELECT DISTINCT INDEX_NAME, SEQ_IN_INDEX'
            . ' FROM information_schema.STATISTICS'
            . ' WHERE TABLE_SCHEMA = DATABASE()'
            . ' AND TABLE_NAME = :name'
            . " AND INDEX_NAME <> 'PRIMARY'"
            . ' -- table: ' . $table
            . ' ORDER BY INDEX_NAME, SEQ_IN_INDEX';
    }

    protected function loadTableSchema(string $name): ?TableSchema
    {
        $columns = $this->connection->createCommand()
            ->setSql('SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA, COLUMN_COMMENT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :name ORDER BY ORDINAL_POSITION')
            ->bindValue('name', $name)
            ->queryAll();

        if ($columns === []) {
            return null;
        }

        $schemaColumns = [];
        $primaryKey = [];

        foreach ($columns as $row) {
            // 列ループではテーブル名 $name を上書きしない（上書きすると後段の
            // loadForeignKeys/loadIndexes に最後の列名が渡り、FK・索引が常に空になる）
            $colName = (string) $row['COLUMN_NAME'];
            $dbType = strtolower((string) ($row['COLUMN_TYPE'] ?? $row['DATA_TYPE']));

            if ($row['COLUMN_KEY'] === 'PRI') {
                $primaryKey[] = $colName;
            }

            $schemaColumns[$colName] = new ColumnSchema(
                name: $colName,
                dbType: $dbType,
                phpType: self::phpType((string) $row['DATA_TYPE']),
                isPrimaryKey: $row['COLUMN_KEY'] === 'PRI',
                isNullable: $row['IS_NULLABLE'] === 'YES',
                defaultValue: $row['COLUMN_DEFAULT'],
                isAutoIncrement: str_contains((string) $row['EXTRA'], 'auto_increment'),
                isUnsigned: str_contains($dbType, 'unsigned'),
                enumValues: str_starts_with($dbType, 'enum(')
                    ? array_map(
                        static fn (mixed $v): string => trim((string) $v, "'\""),
                        str_getcsv(substr($dbType, 6, -1)),
                    )
                    : null,
                comment: $row['COLUMN_COMMENT'] !== null ? (string) $row['COLUMN_COMMENT'] : null,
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

    /**
     * Composite foreign keys are grouped into one entry per constraint
     * (columns keep their ordinal order).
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
            $constraint = (string) $row['CONSTRAINT_NAME'];
            $keys[$constraint]['columns'][] = (string) $row['COLUMN_NAME'];
            $keys[$constraint]['refTable'] = (string) $row['REFERENCED_TABLE_NAME'];
            $keys[$constraint]['refColumns'][] = (string) $row['REFERENCED_COLUMN_NAME'];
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
     * @return list<string> secondary index names (PRIMARY is excluded)
     */
    private function loadIndexes(string $name): array
    {
        $rows = $this->connection->createCommand()
            ->setSql(self::indexesSql($name))
            ->bindValue('name', $name)
            ->queryAll();

        $names = [];
        foreach ($rows as $row) {
            $names[(string) $row['INDEX_NAME']] = true;
        }

        return array_keys($names);
    }
}
