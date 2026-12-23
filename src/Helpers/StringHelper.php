<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * StringHelper (M65), Yii2 `yii\helpers\StringHelper` style: multi-byte aware
 * string utilities.
 */
final class StringHelper extends BaseStringHelper
{
    /**
     * Returns the number of bytes in the given string.
     */
    public static function byteLength(string $string): int
    {
        return parent::byteLength($string);
    }

    /**
     * Returns the portion of the given string counted in bytes.
     */
    public static function byteSubstring(string $string, int $start, ?int $length = null): string
    {
        return parent::byteSubstring($string, $start, $length);
    }

    /**
     * Truncates a string at `$length` characters (multi-byte aware).
     *
     * @param string $string input
     * @param int $length maximum character length (including `$suffix`)
     * @param string $suffix appended when truncated
     * @param string $encoding character encoding
     */
    public static function truncate(string $string, int $length, string $suffix = '…', string $encoding = 'UTF-8'): string
    {
        return parent::truncate($string, $length, $suffix, $encoding);
    }

    /**
     * Truncates a string to at most `$count` whole words.
     */
    public static function truncateWords(string $string, int $count, string $suffix = '…'): string
    {
        return parent::truncateWords($string, $count, $suffix);
    }

    /**
     * Returns a multi-byte safe basename.
     */
    public static function basename(string $path, string $suffix = ''): string
    {
        return parent::basename($path, $suffix);
    }

    /**
     * Checks whether the string starts with `$search` (case-sensitive).
     */
    public static function startsWith(string $string, string $search): bool
    {
        return parent::startsWith($string, $search);
    }

    /**
     * Checks whether the string ends with `$search` (case-sensitive).
     */
    public static function endsWith(string $string, string $search): bool
    {
        return parent::endsWith($string, $search);
    }

    /**
     * Checks whether the string contains `$search` (case-sensitive).
     */
    public static function contains(string $string, string $search): bool
    {
        return parent::contains($string, $search);
    }

    /**
     * Counts words in the string (whitespace-separated).
     */
    public static function countWords(string $string): int
    {
        return parent::countWords($string);
    }

    /**
     * Converts a number into its ordinal English string: 1 -> '1st', 2 -> '2nd'.
     */
    public static function ordinalize(int $number): string
    {
        return parent::ordinalize($number);
    }

    /**
     * Returns an RFC 4122 version 4 UUID in the canonical string form.
     */
    public static function uuid(): string
    {
        return parent::uuid();
    }

    /**
     * Returns a string representation of a float value.
     */
    public static function floatToString(float $number): string
    {
        return parent::floatToString($number);
    }

    /**
     * Safely encodes special characters of the string to HTML entities.
     */
    public static function htmlEncode(string $value): string
    {
        return parent::htmlEncode($value);
    }

    /**
     * Decodes HTML entities back to characters.
     */
    public static function htmlDecode(string $value): string
    {
        return parent::htmlDecode($value);
    }

    /**
     * Explodes the string using all separators of `$separators`, trimming parts
     * and dropping empty entries.
     *
     * @param list<string> $separators
     * @return list<string>
     */
    public static function split(string $string, array $separators = [','], bool $trim = true, bool $skipEmpty = true): array
    {
        return parent::split($string, $separators, $trim, $skipEmpty);
    }
}
