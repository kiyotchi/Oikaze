<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for Console (M69), Yii2 `BaseConsole` style: ANSI colors and
 * interactive prompts for CLI commands.
 *
 * Streams are injectable via {@see setStreams()} for tests; interactive
 * prompts degrade to their defaults when stdin is not reading a terminal.
 */
class BaseConsole
{
    /** @var resource|null */
    protected static $stdin = null;

    /** @var resource|null */
    protected static $stdout = null;

    /** @var resource|null */
    protected static $stderr = null;

    /** Foreground color format options (Yii2-style). */
    public const FG_BLACK = 30;
    public const FG_GREEN = 32;
    public const FG_YELLOW = 33;
    public const FG_BLUE = 34;
    public const FG_MAGENTA = 35;
    public const FG_CYAN = 36;
    public const FG_RED = 31;
    public const BG_GREEN = 42;
    public const BG_YELLOW = 43;
    public const BG_RED = 41;
    public const BOLD = 1;

    /**
     * Replaces the interactive streams (tests); `null` clears an injected
     * stream so the real standard handle is used again.
     *
     * @param resource|null $stdin
     * @param resource|null $stdout
     * @param resource|null $stderr
     */
    public static function setStreams($stdin, $stdout, $stderr): void
    {
        static::$stdin = $stdin;
        static::$stdout = $stdout;
        static::$stderr = $stderr;
    }

    /**
     * Resets streams to the real standard handles.
     */
    public static function resetStreams(): void
    {
        static::setStreams(null, null, null);
    }

    /**
     * Wraps a string in the given ANSI codes, only when writing to a TTY-capable
     * stream is safe (always wraps — callers print to terminals).
     *
     * @param string $string text to format
     * @param list<int> $format ANSI codes ({@see FG_*}, {@see BOLD})
     */
    protected static function ansiFormat(string $string, array $format = []): string
    {
        if ($format === []) {
            return static::resetAnsi() . $string . static::resetAnsi();
        }

        return static::beginAnsiFormat($format) . $string . static::endAnsiFormat();
    }

    /**
     * Returns the escape sequence that starts the given ANSI format.
     *
     * @param list<int> $format
     */
    protected static function beginAnsiFormat(array $format): string
    {
        return "\x1B[" . implode(';', $format) . 'm';
    }

    /**
     * Returns the escape sequence that resets ANSI formatting.
     */
    protected static function endAnsiFormat(): string
    {
        return "\x1B[0m";
    }

    /**
     * Alias of {@see endAnsiFormat()}.
     */
    protected static function resetAnsi(): string
    {
        return static::endAnsiFormat();
    }

    /**
     * Writes a string to stdout (with a trailing newline).
     */
    protected static function output(string $string, bool $newline = true): void
    {
        fwrite(static::stream('stdout'), $string . ($newline ? PHP_EOL : ''));
    }

    /**
     * Writes a string to stderr (with a trailing newline).
     */
    protected static function error(string $string): void
    {
        fwrite(static::stream('stderr'), $string . PHP_EOL);
    }

    /**
     * Reads one trimmed line from stdin (empty when unavailable).
     */
    protected static function input(): string
    {
        $stream = static::stream('stdin');
        $line = fgets($stream);

        return $line === false ? '' : trim($line);
    }

    /**
     * Asks the user for input, falling back to `$default` on empty input
     * or a non-interactive stream.
     */
    protected static function prompt(string $text, ?string $default = null): ?string
    {
        static::output($text . ($default !== null ? " [$default] " : ': '), false);

        $answer = static::input();

        return $answer === '' ? $default : $answer;
    }

    /**
     * Asks a yes/no question.
     */
    protected static function confirm(string $text, bool $default = false): bool
    {
        static::output($text . ' (yes|no) [' . ($default ? 'yes' : 'no') . ']:', false);
        $answer = strtolower(static::input());
        if ($answer === '') {
            return $default;
        }

        return in_array($answer, ['y', 'yes', 'true', '1'], true);
    }

    /**
     * Asks the user to pick one of `$options` keys.
     *
     *   select(['a' => 'Apple', 'b' => 'Banana']);
     *
     * @param array<string, string> $options choice key => label
     * @param string|null $default returned when input is empty/absent
     * @return string|int the chosen key, or `$default`
     */
    protected static function select(string $prompt, array $options, string|int|null $default = null): string|int|null
    {
        static::output($prompt . "\n", false);
        foreach ($options as $key => $value) {
            static::output(' - ' . $key . ': ' . $value . "\n", false);
        }

        $answer = static::input();
        if ($answer === '') {
            return $default;
        }

        return array_key_exists($answer, $options) ? $answer : $default;
    }

    /**
     * Returns the underlying stream resource (real handles when not injected).
     *
     * @return resource
     */
    protected static function stream(string $name): mixed
    {
        $resource = static::${$name};
        if (is_resource($resource)) {
            return $resource;
        }

        return match ($name) {
            'stdin' => static::standardStream(true, 'stdin'),
            'stderr' => static::standardStream(true, 'stderr'),
            default => static::standardStream(false, 'stdout'),
        };
    }

    /**
     * Returns a real standard stream handle, opening a fallback when missing.
     *
     * @return resource
     */
    protected static function standardStream(bool $read, string $target): mixed
    {
        $named = $target === 'stdin' ? 'STDIN' : ($target === 'stderr' ? 'STDERR' : 'STDOUT');
        if (defined($named)) {
            /** @var resource $handle */
            $handle = constant($named);
            if (is_resource($handle)) {
                return $handle;
            }
        }

        $resolved = $read ? fopen('php://' . $target, 'rb') : fopen('php://stdout', 'wb');
        assert(is_resource($resolved));

        return $resolved;
    }
}
