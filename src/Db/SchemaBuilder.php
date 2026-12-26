<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * DDL builder executing schema operations (used by {@see \Oikaze\Db\Migration}).
 */
final class SchemaBuilder
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @param array<string, Column> $columns name => column definition
     */
    public function createTable(string $table, array $columns): void
    {
        $driver = $this->connection->getDriverName();
        $lines = [];
        $primaryKeys = [];
        $uniques = [];

        foreach ($columns as $name => $column) {
            $line = $this->columnToSql((string) $name, $column);
            $lines[] = $line;

            if (in_array($column->type, ['pk', 'pk-big'], true)) {
                // SQLite: PRIMARY KEY AUTOINCREMENT is already inline
                if ($driver !== 'sqlite') {
                    $primaryKeys[] = (string) $name;
                }
            } elseif ($column->type === 'pk-string' || $column->type === 'pk-integer') {
                $primaryKeys[] = (string) $name;
            }
            if ($column->unique) {
                $uniques[] = (string) $name;
            }
        }

        if ($primaryKeys !== []) {
            // MySQL needs an explicit table constraint for AUTO_INCREMENT keys
            $lines[] = 'PRIMARY KEY (' . implode(', ', array_map(
                $this->connection->quoteColumnName(...),
                $primaryKeys,
            )) . ')';
        }

        $sql = 'CREATE TABLE ' . $this->connection->quoteTableName($table) . " (\n  "
            . implode(",\n  ", $lines) . "\n)";

        if ($driver === 'mysql') {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=' . ($this->connection->charset ?: 'utf8mb4');
        }

        $this->connection->createCommand()->setSql($sql)->execute();

        // PostgreSQL: column comments are separate statements (MySQL は inline)
        foreach ($columns as $name => $column) {
            if (!$column->hasComment()) {
                continue;
            }
            \assert($column->comment !== null);
            if ($driver === 'pgsql') {
                $this->connection->createCommand()
                    ->setSql($this->sqlCommentOnColumn($table, (string) $name, $column->comment))
                    ->execute();
            }
        }

        foreach ($uniques as $unique) {
            $this->createIndex("uk_{$unique}", $table, [$unique], unique: true);
        }
    }

    /**
     * @param array<string, Column> $columns
     */
    public function addColumns(string $table, array $columns): void
    {
        foreach ($columns as $name => $column) {
            \assert($column instanceof Column);
            $this->connection->createCommand()
                ->setSql($this->sqlAddColumn($table, (string) $name, $column))
                ->execute();
            if ($this->connection->getDriverName() === 'pgsql' && $column->hasComment()) {
                \assert($column->comment !== null);
                $this->connection->createCommand()
                    ->setSql($this->sqlCommentOnColumn($table, (string) $name, $column->comment))
                    ->execute();
            }
        }
    }

    /** Renders `ALTER TABLE <table> ADD COLUMN <def>` (MySQL: + `AFTER <after>`). */
    public function sqlAddColumn(string $table, string $name, Column $column): string
    {
        $sql = 'ALTER TABLE ' . $this->connection->quoteTableName($table)
            . ' ADD COLUMN ' . $this->columnToSql($name, $column);
        if ($this->connection->getDriverName() === 'mysql' && $column->after !== null) {
            $sql .= ' AFTER ' . $this->connection->quoteColumnName($column->after);
        }

        return $sql;
    }

    /** PostgreSQL の `COMMENT ON COLUMN` 文(MySQL は inline・SQLite は非対応)。 */
    public function sqlCommentOnColumn(string $table, string $name, string $comment): string
    {
        return 'COMMENT ON COLUMN ' . $this->connection->quoteTableName($table)
            . '.' . $this->connection->quoteColumnName($name)
            . ' IS ' . self::quoteLiteral($comment);
    }

    public function dropTable(string $table): void
    {
        $this->connection->createCommand()
            ->setSql('DROP TABLE IF EXISTS ' . $this->connection->quoteTableName($table))
            ->execute();
    }

    /**
     * @param list<string> $columns
     */
    public function createIndex(string $name, string $table, array $columns, bool $unique = false): void
    {
        $indexName = $this->connection->quoteTableName($name);

        if ($this->connection->getDriverName() === 'mysql') {
            $this->connection->createCommand()
                ->setSql(($unique ? 'CREATE UNIQUE INDEX ' : 'CREATE INDEX ') . $indexName
                    . ' ON ' . $this->connection->quoteTableName($table)
                    . ' (' . implode(', ', array_map($this->connection->quoteColumnName(...), $columns)) . ')')
                ->execute();

            return;
        }

        // SQLite: quoted index names must not be schema-quoted
        $this->connection->createCommand()
            ->setSql(($unique ? 'CREATE UNIQUE INDEX ' : 'CREATE INDEX ') . "\"{$name}\""
                . ' ON ' . $this->connection->quoteTableName($table)
                . ' (' . implode(', ', array_map($this->connection->quoteColumnName(...), $columns)) . ')')
            ->execute();
    }

    public function dropIndex(string $name, string $table): void
    {
        if ($this->connection->getDriverName() === 'mysql') {
            $this->connection->createCommand()
                ->setSql('DROP INDEX ' . $this->connection->quoteTableName($name)
                    . ' ON ' . $this->connection->quoteTableName($table))
                ->execute();

            return;
        }

        $this->connection->createCommand()
            ->setSql('DROP INDEX IF EXISTS "' . $name . '"')
            ->execute();
    }

    // ---- M27: structural migration operations ---------------------------------

    /**
     * Adds a named FOREIGN KEY constraint. SQLite cannot alter an existing
     * table's constraints (declare the reference in createTable instead).
     *
     * @param list<string> $columns
     * @param list<string> $refColumns
     */
    public function addForeignKey(
        string $name,
        string $table,
        array $columns,
        string $refTable,
        array $refColumns,
        ?string $onDelete = null,
        ?string $onUpdate = null,
    ): void {
        $this->connection->createCommand()
            ->setSql($this->sqlAddForeignKey($name, $table, $columns, $refTable, $refColumns, $onDelete, $onUpdate))
            ->execute();
    }

    /**
     * @param list<string> $columns
     * @param list<string> $refColumns
     */
    public function sqlAddForeignKey(
        string $name,
        string $table,
        array $columns,
        string $refTable,
        array $refColumns,
        ?string $onDelete = null,
        ?string $onUpdate = null,
    ): string {
        if ($this->connection->getDriverName() === 'sqlite') {
            throw new DbException(
                'SQLite cannot add a foreign key to an existing table; declare it in createTable()'
                . ' (raw column SQL like "INTEGER NOT NULL REFERENCES users(id)") instead.',
            );
        }

        $constraint = 'CONSTRAINT ' . $this->connection->quoteColumnName($name)
            . ' FOREIGN KEY (' . $this->columnList($columns) . ')'
            . ' REFERENCES ' . $this->connection->quoteTableName($refTable)
            . ' (' . $this->columnList($refColumns) . ')';

        if ($onDelete !== null && $onDelete !== '') {
            $constraint .= ' ON DELETE ' . strtoupper($onDelete);
        }
        if ($onUpdate !== null && $onUpdate !== '') {
            $constraint .= ' ON UPDATE ' . strtoupper($onUpdate);
        }

        return 'ALTER TABLE ' . $this->connection->quoteTableName($table) . ' ADD ' . $constraint;
    }

    public function dropForeignKey(string $name, string $table): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlDropForeignKey($name, $table))
            ->execute();
    }

    public function sqlDropForeignKey(string $name, string $table): string
    {
        $driver = $this->connection->getDriverName();
        if ($driver === 'sqlite') {
            throw new DbException(
                'SQLite cannot drop a foreign key from an existing table (full table recreation is required).',
            );
        }

        $keyword = $driver === 'mysql' ? 'FOREIGN KEY' : 'CONSTRAINT';

        return 'ALTER TABLE ' . $this->connection->quoteTableName($table)
            . " DROP $keyword " . $this->connection->quoteColumnName($name);
    }

    /** Supported on all three drivers (SQLite 3.25+). */
    public function renameColumn(string $table, string $old, string $new): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlRenameColumn($table, $old, $new))
            ->execute();
    }

    public function sqlRenameColumn(string $table, string $old, string $new): string
    {
        return 'ALTER TABLE ' . $this->connection->quoteTableName($table)
            . ' RENAME COLUMN ' . $this->connection->quoteColumnName($old)
            . ' TO ' . $this->connection->quoteColumnName($new);
    }

    /** `DROP COLUMN` (SQLite 3.35+). */
    public function dropColumn(string $table, string $column): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlDropColumn($table, $column))
            ->execute();
    }

    public function sqlDropColumn(string $table, string $column): string
    {
        return 'ALTER TABLE ' . $this->connection->quoteTableName($table)
            . ' DROP COLUMN ' . $this->connection->quoteColumnName($column);
    }

    /**
     * Changes a column definition (type/NOT NULL/DEFAULT).
     * MySQL: `MODIFY COLUMN` (full definition); PostgreSQL: `ALTER COLUMN TYPE`
     * (type only — nullability/default need separate clauses; documented limit);
     * SQLite: not supported without table recreation.
     */
    public function alterColumn(string $table, string $column, Column $columnDefinition): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlAlterColumn($table, $column, $columnDefinition))
            ->execute();
    }

    public function sqlAlterColumn(string $table, string $column, Column $columnDefinition): string
    {
        $driver = $this->connection->getDriverName();
        if ($driver === 'sqlite') {
            throw new DbException(
                'SQLite cannot alter a column type in place (the table would have to be recreated).',
            );
        }

        $definition = $this->columnToSql($column, $columnDefinition);

        if ($driver === 'mysql') {
            return 'ALTER TABLE ' . $this->connection->quoteTableName($table)
                . ' MODIFY COLUMN ' . $definition;
        }

        // PostgreSQL: TYPE only (the definition's NOT NULL / DEFAULT are not part of syntax)
        $type = $columnDefinition->type;
        $mapped = match ($type) {
            'string' => 'VARCHAR(' . ($columnDefinition->length ?? 255) . ')',
            'text' => 'TEXT',
            'smallInteger' => 'SMALLINT',
            'integer' => 'INTEGER',
            'bigInteger' => 'BIGINT',
            'boolean' => 'BOOLEAN',
            'float' => 'DOUBLE PRECISION',
            'double' => 'DOUBLE PRECISION',
            'money' => 'NUMERIC(19,4)',
            'decimal' => 'NUMERIC(' . ($columnDefinition->precision ?? 10)
                . ',' . ($columnDefinition->scale ?? 2) . ')',
            'dateTime' => 'TIMESTAMP',
            'date' => 'DATE',
            'time' => 'TIME',
            'timestamp' => 'TIMESTAMP',
            'binary' => 'BYTEA',
            'char' => 'CHAR',
            'json' => 'JSONB',
            default => preg_match('/[\s(]/', $type) === 1 ? $type : strtoupper($type),
        };

        return 'ALTER TABLE ' . $this->connection->quoteTableName($table)
            . ' ALTER COLUMN ' . $this->connection->quoteColumnName($column)
            . ' TYPE ' . $mapped;
    }

    /** Supported on all three drivers. */
    public function renameTable(string $old, string $new): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlRenameTable($old, $new))
            ->execute();
    }

    public function sqlRenameTable(string $old, string $new): string
    {
        return 'ALTER TABLE ' . $this->connection->quoteTableName($old)
            . ' RENAME TO ' . $this->connection->quoteTableName($new);
    }

    /** SQLite: `DELETE FROM` (no TRUNCATE); MySQL / PostgreSQL: `TRUNCATE TABLE`. */
    public function truncateTable(string $table): void
    {
        $this->connection->createCommand()
            ->setSql($this->sqlTruncateTable($table))
            ->execute();
    }

    public function sqlTruncateTable(string $table): string
    {
        if ($this->connection->getDriverName() === 'sqlite') {
            return 'DELETE FROM ' . $this->connection->quoteTableName($table);
        }

        return 'TRUNCATE TABLE ' . $this->connection->quoteTableName($table);
    }

    /**
     * @param list<string> $columns
     */
    private function columnList(array $columns): string
    {
        return implode(', ', array_map($this->connection->quoteColumnName(...), $columns));
    }

    /**
     * Renders one column definition (`"name" TYPE [NOT NULL] [DEFAULT ...]`).
     * Public for reuse by alterColumn-style operations and tests.
     */
    public function columnToSql(string $name, Column $column): string
    {
        $driver = $this->connection->getDriverName();
        $sql = $this->connection->quoteColumnName($name) . ' ';
        if ($column->type === 'pk' || $column->type === 'pk-big') {
            // AUTOINCREMENT is SQLite-only syntax; MySQL and PostgreSQL need
            // their own auto-increment forms
            return $sql . match ($driver) {
                'mysql' => ($column->type === 'pk' ? 'INT' : 'BIGINT') . ' NOT NULL AUTO_INCREMENT',
                'pgsql' => ($column->type === 'pk' ? 'SERIAL' : 'BIGSERIAL') . ' PRIMARY KEY',
                default => (
                    $column->type === 'pk-big'
                        ? 'BIGINT NOT NULL PRIMARY KEY AUTOINCREMENT'
                        : 'INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT'
                ),
            };
        }

        if ($column->type === 'pk-string') {
            $sql .= 'VARCHAR(180) NOT NULL';
        } elseif ($column->type === 'pk-integer') {
            $sql .= $driver === 'mysql' ? 'INT ' . ($column->unsigned ? 'UNSIGNED ' : '') . 'NOT NULL' : 'INTEGER NOT NULL';
        } else {
            $sql .= match ($column->type) {
            'string' => 'VARCHAR(' . ($column->length ?? 255) . ')',
            'char' => 'CHAR(' . ($column->length ?? 255) . ')',
            'text' => 'TEXT',
            'smallInteger' => 'SMALLINT',
            'integer' => $driver === 'mysql' ? 'INT' : 'INTEGER',
            'bigInteger' => 'BIGINT',
            'boolean' => $driver === 'mysql' ? 'TINYINT(1)' : 'INTEGER',
            'float' => 'DOUBLE',
            'double' => $driver === 'mysql' ? 'DOUBLE' : 'DOUBLE PRECISION',
            'money' => 'DECIMAL(' . ($column->precision ?? 19)
                . ',' . ($column->scale ?? 4) . ')',
            'decimal' => 'DECIMAL(' . ($column->precision ?? 10)
                . ',' . ($column->scale ?? 2) . ')',
            'dateTime' => $driver === 'mysql' ? 'DATETIME' : 'TEXT',
            'date' => $driver === 'mysql' ? 'DATE' : 'TEXT',
            'time' => $driver === 'mysql' ? 'TIME' : 'TEXT',
            'timestamp' => 'TIMESTAMP',
            'binary' => $driver === 'pgsql' ? 'BYTEA' : 'BLOB',
            'json' => $driver === 'mysql' ? 'JSON' : 'TEXT',
            // 生 SQL（例: "INTEGER NOT NULL REFERENCES users(id)"）はそのまま使う
            default => preg_match('/[\s(]/', $column->type) === 1 ? $column->type : strtoupper($column->type),
            };
        }

        // M90: UNSIGNED は MySQL/MariaDB のみ(他ドライバは黙って無視 → Yii2 と同じ挙動)
        if ($column->unsigned && $driver === 'mysql') {
            $sql .= ' UNSIGNED';
        }

        if ($column->notNull) {
            $sql .= ' NOT NULL';
        }

        if ($column->isDefaultSet()) {
            $default = $column->default;
            $sql .= ' DEFAULT ' . match (true) {
                $default === null => 'NULL',
                is_int($default) || is_float($default) || is_bool($default) => (string) (int) $default,
                is_string($default) && str_starts_with($default, '(') => $default, // raw SQL expression
                default => self::quoteLiteral($default),
            };
        }

        // M90: comment(MySQL は inline・PostgreSQL は CREATE後に別文・SQLite は非対応)
        if ($column->hasComment() && $driver === 'mysql') {
            \assert($column->comment !== null);
            $sql .= ' COMMENT ' . self::quoteLiteral($column->comment);
        }

        if ($column->append !== null && $column->append !== '') {
            $sql .= ' ' . $column->append;
        }

        return $sql;
    }

    private static function quoteLiteral(mixed $value): string
    {
        if (is_bool($value)) {
            return (string) (int) $value;
        }

        $escaped = str_replace(['\\', "'"], ['\\\\', "''"], (string) $value);

        return "'$escaped'";
    }
}
