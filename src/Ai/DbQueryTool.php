<?php

declare(strict_types=1);

namespace Oikaze\Ai;

use Oikaze\Db\Connection;

/**
 * SELECT-only DB tool with table whitelisting, meant for AI agents and
 * Soyokaze context building. Anything other than a single SELECT statement
 * against allowed tables is rejected.
 */
final class DbQueryTool
{
    public function __construct(
        private readonly ?Connection $connection = null,
        public int $maxRows = 50,
    ) {
    }

    /**
     * @param list<string> $allowedTables null = any table
     */
    /**
     * @param list<string>|null $allowedTables
     * @return list<array<string, mixed>>
     */
    public function query(string $sql, ?array $allowedTables = null): array
    {
        if ($this->connection === null) {
            throw new \Oikaze\Di\InvalidConfigException('DbQueryTool requires a database connection.');
        }

        $trimmed = strtolower(ltrim(trim($sql), " \t\n\r;("));
        if (str_starts_with($trimmed, '(select') || str_starts_with($trimmed, 'select')) {
            // ok: SELECT (including WITH? no — restrict to pure SELECT)
        } else {
            throw new \InvalidArgumentException('Only SELECT statements are allowed.');
        }

        if (preg_match(
            '/\b(insert|update|delete|drop|alter|create|truncate|grant|revoke|attach|pragma|replace)\b/i',
            $sql,
        ) === 1) {
            throw new \InvalidArgumentException('Non-SELECT keywords are not allowed.');
        }

        if ($allowedTables !== null) {
            $this->assertTableWhitelist($sql, $allowedTables);
        }

        $rows = $this->connection->createCommand()
            ->setSql($sql)
            ->queryAll();

        return array_slice($rows, 0, $this->maxRows);
    }

    /**
     * Runs a whitelisted query and returns compact JSON for prompt context.
     */
    /**
     * @param list<string>|null $allowedTables
     */
    public function context(string $sql, ?array $allowedTables = null): string
    {
        $rows = $this->query($sql, $allowedTables);
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return (string) ($json === false ? '[]' : $json);
    }

    /**
     * @param list<string> $allowedTables
     */
    private function assertTableWhitelist(string $sql, array $allowedTables): void
    {
        if (preg_match_all('/\b(?:from|join)\s+([a-zA-Z_][a-zA-Z0-9_]*)/i', $sql, $matches) === false) {
            return;
        }

        $normalized = array_map(
            static fn (string $table): string => strtolower(trim($table, '`"')),
            $allowedTables,
        );

        foreach ($matches[1] as $table) {
            if (!in_array(strtolower((string) $table), $normalized, true)) {
                throw new \InvalidArgumentException("Table \"$table\" is not in the allowed list.");
            }
        }
    }
}
