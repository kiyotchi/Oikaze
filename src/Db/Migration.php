<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Exception;

/**
 * Base class for migrations. Subclasses implement up()/down().
 */
abstract class Migration extends \Oikaze\Base\Component
{
    abstract public function up(): void;

    abstract public function down(): void;

    public function __construct(protected readonly Connection $connection)
    {
    }

    protected function schema(): SchemaBuilder
    {
        return new SchemaBuilder($this->connection);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        $command = $this->connection->createCommand()->setSql($sql);
        if ($params !== []) {
            $command->bindValues($params);
        }

        return $command->execute();
    }

    /**
     * @param array<string, Column> $columns
     */
    public function createTable(string $table, array $columns): void
    {
        $this->schema()->createTable($table, $columns);
    }

    public function dropTable(string $table): void
    {
        $this->schema()->dropTable($table);
    }

    /**
     * @param array<string, Column> $columns
     */
    public function addColumns(string $table, array $columns): void
    {
        $this->schema()->addColumns($table, $columns);
    }

    /** M90: 単一列追加 Yii2 `addColumn` 相当。`$definition->after()` は MySQL で反映。 */
    public function addColumn(string $table, string $column, Column $definition): void
    {
        $this->schema()->addColumns($table, [$column => $definition]);
    }

    /** M90: Yii2 `dropIndex` 相当(driver 差分は {@see SchemaBuilder::dropIndex} が吸収)。 */
    public function dropIndex(string $name, string $table): void
    {
        $this->schema()->dropIndex($name, $table);
    }

    /**
     * @param list<string> $columns
     */
    public function createIndex(string $name, string $table, array $columns, bool $unique = false): void
    {
        $this->schema()->createIndex($name, $table, $columns, $unique);
    }

    /**
     * @param array<string, mixed> $row
     */
    public function insert(string $table, array $row): int
    {
        [$sql, $params] = (new QueryBuilder($this->connection))->buildInsert($table, $row);

        return $this->connection->createCommand()
            ->setSql($sql)
            ->bindValues($params)
            ->execute();
    }

    // ---- M27: structural operations ------------------------------------------

    /**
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
        $this->schema()->addForeignKey($name, $table, $columns, $refTable, $refColumns, $onDelete, $onUpdate);
    }

    public function dropForeignKey(string $name, string $table): void
    {
        $this->schema()->dropForeignKey($name, $table);
    }

    public function renameColumn(string $table, string $old, string $new): void
    {
        $this->schema()->renameColumn($table, $old, $new);
    }

    public function dropColumn(string $table, string $column): void
    {
        $this->schema()->dropColumn($table, $column);
    }

    public function alterColumn(string $table, string $column, Column $columnDefinition): void
    {
        $this->schema()->alterColumn($table, $column, $columnDefinition);
    }

    public function renameTable(string $old, string $new): void
    {
        $this->schema()->renameTable($old, $new);
    }

    public function truncateTable(string $table): void
    {
        $this->schema()->truncateTable($table);
    }

    /**
     * @param list<array<string, mixed>> $rows each row: name => value
     */
    public function batchInsert(string $table, array $rows): int
    {
        $builder = (new QueryBuilder($this->connection));
        [$sql, $params] = $builder->buildBatchInsert($table, $rows);
        $command = $this->connection->createCommand()->setSql($sql)->bindValues($params);

        return $command->execute();
    }

    // ---- Column type helpers ------------------------------------------------

    public function primaryKey(): Column
    {
        return new Column('pk');
    }

    public function bigPrimaryKey(): Column
    {
        return new Column('pk-big');
    }

    public function stringPrimaryKey(): Column
    {
        return new Column('pk-string');
    }

    public function integerPrimaryKey(): Column
    {
        return new Column('pk-integer');
    }

    public function string(?int $length = null): Column
    {
        return new Column('string', length: $length ?? 255);
    }

    public function char(?int $length = null): Column
    {
        return new Column('char', length: $length ?? 255);
    }

    public function text(): Column
    {
        return new Column('text');
    }

    public function smallInteger(): Column
    {
        return new Column('smallInteger');
    }

    public function integer(): Column
    {
        return new Column('integer');
    }

    /** M90: `integer()` のエイリアス(`int()` と書きたくなるケース向け)。 */
    public function int(): Column
    {
        return $this->integer();
    }

    public function bigInteger(): Column
    {
        return new Column('bigInteger');
    }

    public function boolean(): Column
    {
        return new Column('boolean');
    }

    public function decimal(?int $precision = null, ?int $scale = null): Column
    {
        return new Column('decimal', precision: $precision, scale: $scale);
    }

    public function float(): Column
    {
        return new Column('float');
    }

    public function double(): Column
    {
        return new Column('double');
    }

    public function money(?int $precision = null, ?int $scale = null): Column
    {
        return new Column('money', precision: $precision, scale: $scale);
    }

    public function binary(): Column
    {
        return new Column('binary');
    }

    public function timestamp(): Column
    {
        return new Column('timestamp');
    }

    public function dateTime(): Column
    {
        return new Column('dateTime');
    }

    public function date(): Column
    {
        return new Column('date');
    }

    public function time(): Column
    {
        return new Column('time');
    }

    public function json(): Column
    {
        return new Column('json');
    }

    /** Nullable soft-delete timestamp column (M43): `'deleted_at' => $this->softDeletes()`. */
    public function softDeletes(): Column
    {
        return new Column('integer');
    }
}
