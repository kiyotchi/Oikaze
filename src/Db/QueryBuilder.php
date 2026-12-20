<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Compiles a fluent query into SQL + bound parameters.
 *
 * Condition syntax follows Yii2:
 *   ['id' => 3]                       hash (AND of `col = value`)
 *   ['>', 'age', 20]                  three-operand comparison
 *   ['in', 'id', [1, 2, 3]]           IN
 *   ['like', 'name', 'foo']           LIKE (auto-wrapped)
 *   ['between', 'age', 10, 20]        BETWEEN
 *   ['and', condA, condB]             nested AND
 */
final class QueryBuilder
{
    /** @internal unique parameter counter */
    private int $paramCounter = 0;

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @param array<int|string, mixed>|string $columns
     */
    public function buildSelect(array|string $columns): string
    {
        if (is_string($columns)) {
            $columns = [$columns];
        }
        if ($columns === []) {
            $columns = ['*'];
        }

        $parts = [];
        foreach ($columns as $key => $column) {
            if (is_int($key)) {
                $parts[] = $column === '*' ? '*' : $this->connection->quoteColumnName((string) $column);

                continue;
            }
            // Yii2-style: ['alias' => 'EXPRESSION']
            $parts[] = (string) $column . ' AS ' . $this->connection->quoteColumnName((string) $key);
        }

        return implode(', ', $parts);
    }

    /**
     * @param mixed $column a column name string or an expression
     */
    public function quoteColumnOf(mixed $column): string
    {
        return $this->connection->quoteColumnName((string) $column);
    }

    public function buildFrom(mixed $tables): string
    {
        if (is_string($tables)) {
            return $this->connection->quoteTableName($tables);
        }
        $parts = [];

        foreach ($tables as $key => $table) {
            $quoted = $this->connection->quoteTableName((string) $table);
            $parts[] = is_int($key) ? $quoted : $quoted . ' ' . $key;
        }

        return implode(', ', $parts);
    }

    /**
     * @param list<array{0: string, 1: string, 2: mixed}> $joins
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildJoins(array $joins): array
    {
        $parts = [];
        $params = [];
        foreach ($joins as $join) {
            [$type, $table, $on] = $join;
            [$onSql, $onParams] = $this->buildCondition($on);
            $parts[] = strtoupper($type) . ' JOIN ' . $this->connection->quoteTableName($table)
                . ' ON ' . $onSql;
            $params = array_merge($params, $onParams);
        }

        return [implode(' ', $parts), $params];
    }

    /**
     * @param array<int|string, string|int> $columns
     */
    public function buildOrderBy(array $columns): string
    {
        if ($columns === []) {
            return '';
        }
        $parts = [];
        foreach ($columns as $key => $value) {
            if (is_int($key)) {
                $parts[] = $this->connection->quoteColumnName((string) $value);
            } else {
                $direction = in_array(strtoupper((string) $value), ['ASC', 'DESC'], true)
                    ? ' ' . strtoupper((string) $value)
                    : '';
                $parts[] = $this->connection->quoteColumnName((string) $key) . $direction;
            }
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function build(\Oikaze\Db\Query $query): array
    {
        $params = [];
        $clauses = [];

        $clauses[] = 'SELECT '
            . ($query->distinct ? 'DISTINCT ' : '')
            . $this->buildSelect($query->select ?? []);
        $clauses[] = 'FROM ' . $this->buildFrom($query->from);

        [$joinSql, $joinParams] = $this->buildJoins($query->join);
        if ($joinSql !== '') {
            $clauses[] = $joinSql;
            $params = array_merge($params, $joinParams);
        }

        $where = $query->where;
        if ($where !== null && $where !== []) {
            $condition = $this->whereCondition($where);
            $clauses[] = 'WHERE ' . $condition[0];
            $params = array_merge($params, $condition[1]);
        }

        if ($query->groupBy !== []) {
            $clauses[] = 'GROUP BY ' . implode(', ', array_map(
                $this->quoteColumnOf(...),
                $query->groupBy,
            ));
        }

        if ($query->having !== null && $query->having !== []) {
            $condition = $this->whereCondition($query->having);
            $clauses[] = 'HAVING ' . $condition[0];
            $params = array_merge($params, $condition[1]);
        }

        $orderBy = $this->buildOrderBy($query->orderBy);
        if ($orderBy !== '') {
            $clauses[] = $orderBy;
        }

        $sql = implode(' ', $clauses);

        foreach ($query->union as $sub) {
            [$subSql, $subParams] = $sub instanceof \Oikaze\Db\Query
                ? $this->build($sub)
                : [(string) $sub, []];
            $sql .= ' UNION ' . $subSql;
            $params = array_merge($params, $subParams);
        }

        if ($query->limit !== null) {
            $sql .= ' LIMIT ' . (int) $query->limit;
        }
        if ($query->offset !== null && $query->offset > 0) {
            $sql .= ' OFFSET ' . (int) $query->offset;
        }

        return [$sql, array_merge($params, $query->params)];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function whereCondition(mixed $condition): array
    {
        [$sql, $params] = $this->buildCondition($condition);

        return [$sql, $params];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildCondition(mixed $condition): array
    {
        if ($condition === null || $condition === []) {
            return ['1', []];
        }

        if (is_string($condition)) {
            return ["($condition)", []];
        }

        $first = array_key_first($condition);

        if ($first !== null && is_int($first)) {
            $operator = (string) ($condition[0] ?? 'and');

            return match (true) {
                in_array(strtolower($operator), ['and', '&&'], true),
                in_array(strtolower($operator), ['or', '||'], true) => $this->buildLogical($operator, $condition),
                strtolower($operator) === 'not' => $this->buildNot($condition),
                in_array(strtolower($operator), ['in', 'not in'], true) => $this->buildIn($condition, strtolower($operator) === 'not in'),
                in_array(strtolower($operator), ['between', 'not between'], true) => $this->buildBetween($condition, str_contains(strtolower($operator), 'not')),
                str_starts_with(strtolower($operator), 'like') || str_starts_with(strtolower($operator), 'ilike') => $this->buildLike($condition),
                str_starts_with(strtolower($operator), 'exists') => ['EXISTS (' . (string) $condition[1] . ')', []],
                in_array($operator, ['=', '<', '>', '<=', '>=', '<>', '!='], true) => $this->buildComparison($condition),
                default => throw new DbException("Unknown condition operator \"$operator\"."),
            };
        }

        // Hash conditions: AND of `col = value`
        $sqls = [];
        $params = [];
        foreach ($condition as $column => $value) {
            $this->buildWhereForValue((string) $column, $value, $sqls, $params);
        }

        return ['(' . implode(' AND ', $sqls) . ')', $params];
    }

    /**
     * @param list<mixed> $sqls
     * @param array<string, mixed> $params
     */
    public function buildWhereForValue(string $column, mixed $value, array &$sqls, array &$params): void
    {
        $quoted = $this->connection->quoteColumnName($column);

        if ($value === null) {
            $sqls[] = "$quoted IS NULL";

            return;
        }

        if (is_array($value)) {
            [$inSql, $inParams] = $this->buildIn(['in', $column, $value]);
            $sqls[] = $inSql;
            $params = array_merge($params, $inParams);

            return;
        }

        $paramName = 'p' . (++$this->paramCounter);
        $params[$paramName] = $value;
        $sqls[] = "$quoted = :$paramName";
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildLogical(string $operator, array $condition): array
    {
        $glue = strtolower($operator) === 'or' ? 'OR' : 'AND';
        $parts = [];
        $params = [];

        foreach ($condition as $key => $sub) {
            if (!is_int($key)) {
                throw new DbException("Logical condition \"$operator\" requires list operands.");
            }
            if (is_int($sub)) {
                continue; // skip operator element
            }
            if (is_string($sub)) {
                // raw SQL condition (e.g. soft-delete scope appended via andWhere)
                if ($key === 0) {
                    continue; // operator slot
                }
                $parts[] = "($sub)";

                continue;
            }

            [$subSql, $subParams] = $this->buildCondition($sub);
            $parts[] = "($subSql)";
            $params = array_merge($params, $subParams);
        }

        return [implode(" $glue ", $parts), $params];
    }

    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildNot(array $condition): array
    {
        [$subSql, $subParams] = $this->buildCondition($condition[1]);

        return ['NOT (' . $subSql . ')', $subParams];
    }

    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildIn(array $condition, bool $negated = false): array
    {
        $column = (string) $condition[1];
        $values = $condition[2] ?? [];
        $quoted = $this->connection->quoteColumnName($column);
        $word = $negated ? 'NOT IN' : 'IN';

        if ($values === []) {
            return [$negated ? '1' : '0', []];
        }

        $params = [];
        $placeholders = [];
        if (!is_array($values)) {
            throw new DbException('IN condition values must be an array.');
        }
        foreach ($values as $i => $value) {
            $paramName = 'p' . (++$this->paramCounter);
            $params[$paramName] = $value;
            $placeholders[] = ':' . $paramName;
        }

        return ["$quoted $word (" . implode(', ', $placeholders) . ')', $params];
    }

    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildBetween(array $condition, bool $negated = false): array
    {
        $column = (string) $condition[1];
        $from = $condition[2] ?? null;
        $to = $condition[3] ?? null;
        $quoted = $this->connection->quoteColumnName($column);
        $word = $negated ? 'NOT BETWEEN' : 'BETWEEN';
        // unique param names — fixed ":from"/":to" collide when a query carries
        // more than one BETWEEN (the later value silently overwrote the earlier)
        $p1 = 'p' . (++$this->paramCounter);
        $p2 = 'p' . (++$this->paramCounter);

        return [
            "$quoted $word :$p1 AND :$p2",
            [$p1 => $from, $p2 => $to],
        ];
    }

    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildLike(array $condition): array
    {
        $column = (string) $condition[1];
        $value = (string) $condition[2];
        $quoted = $this->connection->quoteColumnName($column);
        $like = str_starts_with((string) $condition[0], 'ilike') ? 'ILIKE' : 'LIKE';

        if (!str_contains($value, '%') && !str_contains($value, '_')) {
            $value = '%' . $value . '%';
        }
        $paramName = 'p' . (++$this->paramCounter);

        return ["$quoted $like :$paramName", [$paramName => $value]];
    }

    /**
     * @param array<int, mixed> $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildComparison(array $condition): array
    {
        [$operator, $column, $value] = [$condition[0], (string) $condition[1], $condition[2] ?? null];
        $quoted = $this->connection->quoteColumnName($column);

        if ($value === null) {
            $nullOp = $operator === '=' ? 'IS NULL' : 'IS NOT NULL';

            return ["$quoted $nullOp", []];
        }

        $paramName = 'p' . (++$this->paramCounter);

        return ["$quoted $operator :$paramName", [$paramName => $value]];
    }

    /**
     * Builds a single-row INSERT with bound parameters.
     *
     * @param array<string, string|int|float|bool|null|\Oikaze\Db\Query> $row
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildInsert(string $table, array $row): array
    {
        if ($row === []) {
            throw new DbException('Cannot insert an empty row.');
        }

        $columns = [];
        $placeholders = [];
        $params = [];
        foreach ($row as $name => $value) {
            $columns[] = $this->connection->quoteColumnName((string) $name);

            if ($value instanceof \Oikaze\Db\Query) {
                [$subSql, $subParams] = $this->build($value);
                $placeholders[] = "($subSql)";
                $params = array_merge($params, $subParams);
                continue;
            }
            $paramName = 'p' . (++$this->paramCounter);
            $params[$paramName] = $value;
            $placeholders[] = ':' . $paramName;
        }

        $sql = 'INSERT INTO ' . $this->connection->quoteTableName($table)
            . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';

        return [$sql, $params];
    }

    /**
     * Builds a multi-row batch INSERT.
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildBatchInsert(string $table, array $rows): array
    {
        if ($rows === []) {
            throw new DbException('Cannot batch insert an empty row set.');
        }

        $columns = [];
        $valueSets = [];
        $params = [];

        foreach (array_keys($rows[0]) as $name) {
            $columns[] = $this->connection->quoteColumnName((string) $name);
        }

        foreach ($rows as $row) {
            $placeholders = [];
            foreach ($row as $name => $value) {
                $paramName = 'p' . (++$this->paramCounter);
                $params[$paramName] = $value;
                $placeholders[] = ':' . $paramName;
            }
            $valueSets[] = '(' . implode(', ', $placeholders) . ')';
        }

        $sql = 'INSERT INTO ' . $this->connection->quoteTableName($table)
            . ' (' . implode(', ', $columns) . ') VALUES ' . implode(', ', $valueSets);

        return [$sql, $params];
    }

    /**
     * @param array<string, mixed> $columns
     * @param array<int|string, mixed>|string|null $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildUpdate(string $table, array $columns, array|string|null $condition = null): array
    {
        $sets = [];
        $params = [];
        foreach ($columns as $name => $value) {
            $paramName = 'p' . (++$this->paramCounter);
            $sets[] = $this->connection->quoteColumnName((string) $name) . ' = :' . $paramName;
            $params[$paramName] = $value;
        }

        $sql = 'UPDATE ' . $this->connection->quoteTableName($table) . ' SET ' . implode(', ', $sets);

        if ($condition !== null && $condition !== [] && $condition !== '') {
            [$whereSql, $whereParams] = $this->buildCondition($condition);
            $sql .= ' WHERE ' . $whereSql;
            $params = array_merge($params, $whereParams);
        }

        return [$sql, $params];
    }

    /**
     * Counter update: `SET col = col + :delta, ...` (M27).
     *
     * @param array<string, int> $counters column => delta
     * @param array<int|string, mixed>|string|null $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildUpdateCounters(string $table, array $counters, array|string|null $condition = null): array
    {
        $sets = [];
        $params = [];
        foreach ($counters as $column => $delta) {
            $quoted = $this->connection->quoteColumnName((string) $column);
            $paramName = 'p' . (++$this->paramCounter);
            $sets[] = "$quoted = $quoted + :$paramName";
            $params[$paramName] = $delta;
        }

        $sql = 'UPDATE ' . $this->connection->quoteTableName($table) . ' SET ' . implode(', ', $sets);

        if ($condition !== null && $condition !== [] && $condition !== '') {
            [$whereSql, $whereParams] = $this->buildCondition($condition);
            $sql .= ' WHERE ' . $whereSql;
            $params = array_merge($params, $whereParams);
        }

        return [$sql, $params];
    }

    /**
     * @param array<int|string, mixed>|string|null $condition
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function buildDelete(string $table, array|string|null $condition = null): array
    {
        $sql = 'DELETE FROM ' . $this->connection->quoteTableName($table);
        $params = [];

        if ($condition !== null && $condition !== [] && $condition !== '') {
            [$whereSql, $whereParams] = $this->buildCondition($condition);
            $sql .= ' WHERE ' . $whereSql;
            $params = $whereParams;
        }

        return [$sql, $params];
    }
}
