<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Console (M69), Yii2 `yii\helpers\Console` style: ANSI colors and interactive
 * prompts for CLI commands.
 */
final class Console extends BaseConsole
{
    /**
     * Wraps a string in the given ANSI codes.
     *
     * @param list<int> $format ANSI codes ({@see FG_*}, {@see BOLD})
     */
    public static function ansiFormat(string $string, array $format = []): string
    {
        return parent::ansiFormat($string, $format);
    }

    /**
     * Returns the escape sequence that starts the given ANSI format.
     *
     * @param list<int> $format
     */
    public static function beginAnsiFormat(array $format): string
    {
        return parent::beginAnsiFormat($format);
    }

    /**
     * Returns the escape sequence that resets ANSI formatting.
     */
    public static function endAnsiFormat(): string
    {
        return parent::endAnsiFormat();
    }

    /**
     * Writes a string to stdout (with a trailing newline).
     */
    public static function output(string $string, bool $newline = true): void
    {
        parent::output($string, $newline);
    }

    /**
     * Writes a string to stderr (with a trailing newline).
     */
    public static function error(string $string): void
    {
        parent::error($string);
    }

    /**
     * Reads one trimmed line from stdin (empty when unavailable).
     */
    public static function input(): string
    {
        return parent::input();
    }

    /**
     * Asks the user for input, falling back to `$default` on empty input.
     */
    public static function prompt(string $text, ?string $default = null): ?string
    {
        return parent::prompt($text, $default);
    }

    /**
     * Asks a yes/no question.
     */
    public static function confirm(string $text, bool $default = false): bool
    {
        return parent::confirm($text, $default);
    }

    /**
     * Asks the user to pick one of `$options` keys.
     *
     * @param array<string, string> $options choice key => label
     * @return string|int|null the chosen key, or `$default`
     */
    public static function select(string $prompt, array $options, string|int|null $default = null): string|int|null
    {
        return parent::select($prompt, $options, $default);
    }
}
