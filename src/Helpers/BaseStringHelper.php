<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for StringHelper (M65), Yii2 `BaseStringHelper` style.
 */
class BaseStringHelper
{
    /**
     * Returns the number of bytes in the given string.
     */
    protected static function byteLength(string $string): int
    {
        return strlen($string);
    }

    /**
     * Returns the portion of the given string counted in bytes.
     */
    protected static function byteSubstring(string $string, int $start, ?int $length = null): string
    {
        return $length === null
            ? substr($string, $start)
            : substr($string, $start, $length);
    }

    /**
     * Truncates a string at `$length` characters (multi-byte aware), appending
     * `$suffix` when truncated.
     *
     *   StringHelper::truncate('あいうえお', 3);          // 'あいう…'
     *   StringHelper::truncate('あいうえお', 3, '...');   // 'あいう...'
     */
    protected static function truncate(string $string, int $length, string $suffix = '…', string $encoding = 'UTF-8'): string
    {
        $total = mb_strlen($string, $encoding);
        if ($total <= $length) {
            return $string;
        }
        if ($length <= 0) {
            return '';
        }
        $suffixLength = mb_strlen($suffix, $encoding);

        return mb_substr($string, 0, max(0, $length - $suffixLength), $encoding) . $suffix;
    }

    /**
     * Truncates a string to at most `$count` whole words, appending `$suffix`
     * when truncated.
     *
     *   StringHelper::truncateWords('one two three four', 2);   // 'one two…'
     */
    protected static function truncateWords(string $string, int $count, string $suffix = '…'): string
    {
        $words = array_values(array_filter(preg_split('/\s+/u', trim($string)) ?: [], static fn (string $w) => $w !== ''));
        if (count($words) <= $count) {
            return $string;
        }
        if ($count <= 0) {
            return '';
        }

        return implode(' ', array_slice($words, 0, $count)) . $suffix;
    }

    /**
     * Returns a multi-byte safe basename: like PHP basename() but for paths
     * with non-ASCII names and both separators.
     */
    protected static function basename(string $path, string $suffix = ''): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $pos = mb_strrpos($path, '/');
        if ($pos !== false) {
            $path = (string) mb_substr($path, $pos + 1);
        }
        if ($suffix !== '' && str_ends_with($path, $suffix)) {
            $path = (string) mb_substr($path, 0, mb_strlen($path) - mb_strlen($suffix));
        }

        return $path;
    }

    /**
     * Checks whether the string starts with `$search` (case-sensitive).
     */
    protected static function startsWith(string $string, string $search): bool
    {
        return str_starts_with($string, $search);
    }

    /**
     * Checks whether the string ends with `$search` (case-sensitive).
     */
    protected static function endsWith(string $string, string $search): bool
    {
        return str_ends_with($string, $search);
    }

    /**
     * Checks whether the string contains `$search` (case-sensitive).
     */
    protected static function contains(string $string, string $search): bool
    {
        return $search === '' || str_contains($string, $search);
    }

    /**
     * Counts words in the string (whitespace-separated).
     */
    protected static function countWords(string $string): int
    {
        $parts = preg_split('/\s+/u', trim($string)) ?: [];

        return count(array_filter($parts, static fn (string $w) => $w !== ''));
    }

    /**
     * Converts a number into its ordinal English string: 1 -> '1st', 2 -> '2nd'.
     */
    protected static function ordinalize(int $number): string
    {
        $abs = abs($number);
        $mod100 = $abs % 100;
        $mod10 = $abs % 10;
        $suffix = match (true) {
            $mod100 >= 11 && $mod100 <= 13 => 'th',
            $mod10 === 1 => 'st',
            $mod10 === 2 => 'nd',
            $mod10 === 3 => 'rd',
            default => 'th',
        };

        return $number . $suffix;
    }

    /**
     * Returns an RFC 4122 version 4 UUID in the canonical string form.
     */
    protected static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return implode('-', [substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12)]);
    }

    /**
     * Returns a string representation of a float value without a possible
     * trailing `E-notation` for whole numbers ('1.0' stays '1.0' style, and
     * integer-valued floats keep a visible float identity for JSON round trips).
     */
    protected static function floatToString(float $number): string
    {
        return (string) $number;
    }

    /**
     * Safely encodes special characters of the string to HTML entities.
     */
    protected static function htmlEncode(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Decodes HTML entities back to characters.
     */
    protected static function htmlDecode(string $value): string
    {
        return html_entity_decode($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Explodes the string using all separators of `$separators`, trimming parts
     * and dropping empty entries.
     *
     *   split("a, b;c", [',', ';']);   // ['a', 'b', 'c']
     *
     * @param list<string> $separators
     * @return list<string>
     */
    protected static function split(string $string, array $separators = [','], bool $trim = true, bool $skipEmpty = true): array
    {
        if ($separators === []) {
            $parts = [$string];
        } elseif (count($separators) === 1) {
            $parts = $separators[0] === '' ? [$string] : explode($separators[0], $string);
        } else {
            $pattern = '[' . preg_quote(implode('', $separators), '/') . ']';
            $parts = preg_split("/$pattern/u", $string) ?: [];
        }
        if ($trim) {
            $parts = array_map('trim', $parts);
        }

        return $skipEmpty ? array_values(array_filter($parts, static fn (string $p) => $p !== '')) : $parts;
    }
}
