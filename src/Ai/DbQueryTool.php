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

        // Multi-statements are rejected outright (fail-closed): the connection
        // may fall back to emulated prepares where ";" splitting is possible.
        if (str_contains($sql, ';')) {
            throw new \InvalidArgumentException('Multiple statements (or ";") are not allowed.');
        }

        $trimmed = strtolower(ltrim(trim($sql), " \t\n\r("));
        if (str_starts_with($trimmed, '(select') || str_starts_with($trimmed, 'select')) {
            // ok: a single, pure SELECT statement
        } else {
            throw new \InvalidArgumentException('Only SELECT statements are allowed.');
        }

        // Keyword blacklist (fail-closed): anything that could mutate state,
        // read/write files, or lock the server is rejected even inside a SELECT.
        if (preg_match(
            '/\b(insert|update|delete|drop|alter|create|truncate|grant|revoke|attach|pragma|replace|call|into'
            . '|outfile|dumpfile|rename|handler|lock|unlock|flush|load|set|do|exec|prepare|execute)\b/i',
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
        $normalized = array_map(
            static fn (mixed $table): string => strtolower(trim((string) $table, '`" ')),
            $allowedTables,
        );

        if (!preg_match_all('/\b(?:from|join)\b/i', $sql, $matches, PREG_OFFSET_CAPTURE) || $matches[0] === []) {
            return; // no FROM/JOIN: the query touches no tables
        }

        foreach ($matches[0] as $match) {
            $cursor = substr($sql, $match[1] + strlen($match[0]));
            $cursor = $this->skipWs($cursor);

            // a table list may continue with ", <table>" — every entry must pass
            while (true) {
                $quote = ($cursor !== '' && in_array($cursor[0], ['`', '"', "'"], true)) ? $cursor[0] : '';
                $cursor = $quote !== '' ? $this->skipWs(substr($cursor, 1)) : $this->skipWs($cursor);

                if ($cursor === '' || $cursor[0] === '(') {
                    throw new \InvalidArgumentException('Subqueries and unparsable table references are not allowed.');
                }
                if (!preg_match('/[A-Za-z0-9_$]+(?:\.[A-Za-z0-9_$]+)*/', $cursor, $token)) {
                    throw new \InvalidArgumentException('Unable to parse a table reference (fail-closed).');
                }
                $dotPos = strrpos($token[0], '.');
                $name = strtolower($dotPos === false ? $token[0] : substr($token[0], (int) $dotPos + 1));
                if (!in_array($name, $normalized, true)) {
                    throw new \InvalidArgumentException("Table \"$name\" is not in the allowed list.");
                }

                $cursor = $this->skipWs(substr($cursor, strlen($token[0])));
                if ($quote !== '') {
                    if (!str_starts_with($cursor, $quote)) {
                        throw new \InvalidArgumentException('Unable to parse a quoted table reference (fail-closed).');
                    }
                    $cursor = $this->skipWs(substr($cursor, 1));
                }
                $cursor = $this->skipWs($cursor);

                // table list continuation: `FROM a, b` — check the next entry
                if (str_starts_with($cursor, ',')) {
                    $cursor = $this->skipWs(substr($cursor, 1));

                    continue;
                }

                // optional alias: `AS name` or a bare identifier that is not a clause keyword
                $alias = $this->peekWord($cursor);
                if (strtolower($alias) === 'as') {
                    $cursor = $this->skipWs(substr($cursor, 2));
                    $aliasWord = $this->peekWord($cursor);
                    if ($aliasWord === '') {
                        throw new \InvalidArgumentException('Unable to parse a table alias (fail-closed).');
                    }
                    $cursor = substr($cursor, strlen($aliasWord));
                } elseif ($alias !== '' && !self::isClauseKeyword(strtolower($alias))) {
                    $cursor = substr($cursor, strlen($alias));
                } else {
                    break;
                }
                $cursor = $this->skipWs($cursor);

                if (str_starts_with($cursor, ',')) {
                    $cursor = $this->skipWs(substr($cursor, 1));

                    continue;
                }
                break;
            }
        }
    }

    /** @return string next word (letters/digits/_), possibly empty */
    private function peekWord(string $text): string
    {
        return preg_match('/^[\w]*/', $text, $m) !== false ? $m[0] : '';
    }

    private function skipWs(string $text): string
    {
        return ltrim($text, " \t\n\r");
    }

    private static function isClauseKeyword(string $word): bool
    {
        return in_array($word, [
            'on', 'using', 'where', 'left', 'right', 'inner', 'outer', 'cross', 'natural',
            'straight_join', 'lateral', 'order', 'group', 'having', 'limit', 'offset',
            'union', 'set', 'values', 'into', 'for', 'window', 'with',
        ], true);
    }
}
