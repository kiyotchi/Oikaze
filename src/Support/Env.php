<?php

declare(strict_types=1);

namespace Oikaze\Support;

/**
 * Minimal .env loader (phpdotenv-compatible subset).
 *
 *   KEY=value
 *   export KEY="value with ${OTHER}"
 *   # comment
 *
 * Rules:
 * - `KEY=single' | "double"` quotes are stripped; double quotes process
 *   `\n \r \t \\ \"` escapes and `${VAR}` interpolation.
 * - Unquoted values treat a whitespace-preceded `#` as an inline comment.
 * - Interpolation looks up other keys loaded from this file first, then the
 *   process environment.
 * - Immutable by default: existing environment variables are NOT overwritten,
 *   so real environment beats the .env file (dotenv convention).
 * - Values are strings; cast booleans/ints at the consumer
 *   (filter_var($v, FILTER_VALIDATE_BOOL)).
 *
 * Apps that prefer vlucas/phpdotenv can use it instead — load() is deliberately
 * small; getenv()/$_ENV work either way.
 */
final class Env
{
    /** @var array<string, string|null> loaded keys and their effective values */
    private static array $loaded = [];

    /**
     * Loads the .env file (missing files are skipped silently).
     *
     * @param string $path absolute or CWD-relative .env path
     * @param bool $immutable do not overwrite variables already in the environment
     * @return int number of variables made effective
     */
    public static function load(string $path = '.env', bool $immutable = true): int
    {
        if (!is_file($path)) {
            return 0;
        }

        $content = (string) file_get_contents($path);
        $values = self::parse($content);

        $count = 0;
        foreach ($values as $key => $value) {
            if ($immutable && self::get($key) !== null) {
                // environment wins; record the effective value
                self::$loaded[$key] = self::get($key);
                continue;
            }

            self::$loaded[$key] = $value;
            \putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            $count++;
        }

        return $count;
    }

    /**
     * Reads an environment variable (process env first, then the loaded .env).
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = \getenv($key);

        if ($value === false) {
            return self::$loaded[$key] ?? ($_ENV[$key] ?? $default);
        }

        return $value;
    }

    public static function has(string $key): bool
    {
        return self::get($key) !== null;
    }

    /**
     * Reads an environment variable as a strict boolean ("1", "true", "on",
     * "yes" — exact, no substring matching; missing value falls back to $default).
     */
    public static function boolean(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /**
     * Values that this file made effective (for diagnostics/tests).
     *
     * @return array<string, string|null>
     */
    public static function loadedValues(): array
    {
        return self::$loaded;
    }

    /** Removes every variable this load introduced (tests). */
    public static function reset(): void
    {
        foreach (array_keys(self::$loaded) as $key) {
            \putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
        self::$loaded = [];
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $content): array
    {
        $content = str_replace("\r\n", "\n", $content);
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $values = [];
        foreach (explode("\n", $content) as $raw) {
            $line = trim($raw);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $equals = strpos($line, '=');
            if ($equals === false) {
                continue;
            }

            $key = trim(substr($line, 0, $equals));
            if ($key === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $key) !== 1) {
                continue;
            }

            $values[$key] = self::parseValue(trim(substr($line, $equals + 1)), $values);
        }

        return $values;
    }

    /**
     * @param array<string, string> $loaded already-parsed values (for interpolation)
     */
    private static function parseValue(string $value, array $loaded): string
    {
        $first = $value !== '' ? $value[0] : '';

        if ($first === '"') {
            $inner = str_ends_with($value, '"') && \strlen($value) > 1
                ? substr($value, 1, -1)
                : substr($value, 1);

            // 監査修正: エスケープは 1 パスで処理する(連続 str_replace だと
            // "\\\\n" のようなリテラル \n が実改行に化けていた)
            $unescaped = '';
            $length = \strlen($inner);
            for ($i = 0; $i < $length; $i++) {
                $char = $inner[$i];
                if ($char === '\\' && $i + 1 < $length) {
                    $next = $inner[$i + 1];
                    $unescaped .= match ($next) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        '"' => '"',
                        '\\' => '\\',
                        default => $char . $next,
                    };
                    $i++;

                    continue;
                }
                $unescaped .= $char;
            }

            return self::interpolate($unescaped, $loaded);
        }

        if ($first === "'") {
            $inner = str_ends_with($value, "'") && \strlen($value) > 1
                ? substr($value, 1, -1)
                : substr($value, 1);

            return $inner;
        }

        // unquoted: whitespace-preceded '#' starts an inline comment
        if (preg_match('/^(.*?)(\s+#.*)$/s', $value, $matches) === 1) {
            $value = $matches[1];
        }

        return self::interpolate(trim($value), $loaded);
    }

    /**
     * @param array<string, string> $loaded
     */
    private static function interpolate(string $value, array $loaded): string
    {
        return preg_replace_callback(
            '/\$\{([A-Za-z_][A-Za-z0-9_]*)\}/',
            static function (array $match) use ($loaded): string {
                $name = (string) $match[1];

                return $loaded[$name] ?? (self::get($name) ?? '');
            },
            $value,
        ) ?? $value;
    }
}
