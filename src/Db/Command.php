<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Executes raw SQL statements with bound parameters.
 */
final class Command
{
    /** @var array<string, mixed> */
    private array $params = [];

    private string $sql = '';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function setSql(string $sql): static
    {
        $this->sql = $sql;

        return $this;
    }

    public function getRawSql(): string
    {
        return $this->sql;
    }

    /**
     * Binds a value; the PDO type is inferred from PHP type.
     */
    public function bindValue(string $name, mixed $value): static
    {
        $this->params[$name] = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function bindValues(array $values): static
    {
        foreach ($values as $name => $value) {
            $this->bindValue((string) $name, $value);
        }

        return $this;
    }

    /**
     * Prepares the statement (named placeholders are rewritten to positional
     * ones for PDO compatibility with repeated names).
     */
    private function prepare(): \PDOStatement
    {
        $this->connection->recordQuery();

        [$sql, $params] = self::rewriteNamedParams($this->sql, $this->params);

        $statement = $this->connection->getPdo()->prepare($sql);

        foreach ($params as $position => $value) {
            $type = \PDO::PARAM_STR;
            if (is_int($value) || is_bool($value)) {
                $type = \PDO::PARAM_INT;
                $value = is_bool($value) ? (int) $value : $value;
            } elseif ($value === null) {
                $type = \PDO::PARAM_NULL;
            }

            $statement->bindValue($position, $value, $type);
        }

        return $statement;
    }

    /**
     * Executes the statement and returns the number of affected rows.
     */
    public function execute(): int
    {
        try {
            $statement = $this->prepare();
            $affected = $statement->execute() ? $statement->rowCount() : 0;
            $this->connection->recordQueryDone();

            return $affected;
        } catch (\PDOException $e) {
            throw new DbException($e->getMessage(), $this->sql, $e->errorInfo ?: [], $e);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function queryAll(): array
    {
        try {
            $statement = $this->prepare();
            $statement->execute();
            $this->connection->recordQueryDone();
            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw new DbException($e->getMessage(), $this->sql, $e->errorInfo ?: [], $e);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function queryOne(): ?array
    {
        $rows = $this->queryAll();

        return $rows === [] ? null : $rows[0];
    }

    /**
     * Fetches a single column as a list.
     *
     * @return list<mixed>
     */
    public function queryColumn(int $columnIndex = 0): array
    {
        try {
            $statement = $this->prepare();
            $statement->execute();
            $this->connection->recordQueryDone();
            $rows = $statement->fetchAll(\PDO::FETCH_COLUMN, $columnIndex);
        } catch (\PDOException $e) {
            throw new DbException($e->getMessage(), $this->sql, $e->errorInfo ?: [], $e);
        }

        return $rows;
    }

    /**
     * Fetches the first column of the first row (COUNT(*) and friends).
     */
    public function queryScalar(): mixed
    {
        $rows = $this->queryColumn();

        return $rows === [] ? null : $rows[0];
    }

    /**
     * Rewrites named placeholders to positional ones so that the same name
     * may occur more than once (PDO native prepares do not allow repeats).
     *
     * @param array<string, mixed> $params
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function rewriteNamedParams(string $sql, array $params): array
    {
        if ($params === []) {
            return [$sql, []];
        }

        $bound = [];
        $sql = preg_replace_callback(
            '/:([a-zA-Z_][a-zA-Z0-9_]*)/',
            static function (array $match) use (&$bound, $params): string {
                $name = $match[1];
                // accept both bindValues(['id' => v]) and ([':id' => v]) — the
                // colon-prefixed form must not silently drop the binding
                if (array_key_exists($name, $params)) {
                    $value = $params[$name];
                } elseif (array_key_exists(':' . $name, $params)) {
                    $value = $params[':' . $name];
                } else {
                    return $match[0]; // unknown marker, left as-is
                }
                $marker = ':p' . (\count($bound) + 1);
                $bound[$marker] = $value;

                return $marker;
            },
            $sql,
        );

        return [$sql ?? '', $bound];
    }
}
