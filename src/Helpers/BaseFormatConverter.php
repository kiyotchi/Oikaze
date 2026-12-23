<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for FormatConverter (M69), Yii2 `BaseFormatConverter` style:
 * ICU ↔ PHP date/time format conversion for {@see \Oikaze\Base\Formatter}.
 */
class BaseFormatConverter
{
    /**
     * PHP format => ICU format pairs of equal semantic meaning (used in
     * both directions, longest patterns first).
     *
     * @var array<string, string>
     */
    protected static array $dateFormats = [
        // Day
        'd' => 'dd',
        'D' => 'E',
        'j' => 'd',
        'l' => 'EEEE',
        'N' => 'e',
        'S' => 'dd',
        'w' => 'e',
        'z' => 'D',
        // Week
        'W' => 'w',
        // Month
        'F' => 'MMMM',
        'm' => 'MM',
        'M' => 'MMM',
        'n' => 'M',
        // Year
        'L' => '',
        'o' => 'YYYY',
        'Y' => 'yyyy',
        'y' => 'yy',
        // Time
        'a' => 'a',
        'A' => 'a',
        'B' => '',
        'g' => 'h',
        'G' => 'H',
        'h' => 'hh',
        'H' => 'HH',
        'i' => 'mm',
        's' => 'ss',
        'u' => 'SSSSSS',
        'v' => 'SSS',
        // Timezone
        'e' => 'VV',
        'I' => '',
        'O' => 'xx',
        'P' => 'xxx',
        'p' => 'XXXXX',
        'T' => 'z',
        'Z' => 'X',
    ];

    /**
     * Converts a PHP (date) format into an ICU date format.
     *
     *   FormatConverter::convertDatePhpToIcu('Y-m-d H:i:s');   // 'yyyy-MM-dd HH:mm:ss'
     */
    protected static function convertDatePhpToIcu(string $pattern): string
    {
        return static::convert($pattern, false);
    }

    /**
     * Converts an ICU date format into a PHP (date) format.
     *
     *   FormatConverter::convertDateIcuToPhp('yyyy-MM-dd');    // 'Y-m-d'
     */
    protected static function convertDateIcuToPhp(string $pattern): string
    {
        return static::convert($pattern, true);
    }

    /**
     * Shared conversion implementation.
     */
    protected static function convert(string $pattern, bool $icuToPhp): string
    {
        $result = '';
        $i = 0;
        $length = strlen($pattern);
        while ($i < $length) {
            $char = $pattern[$i];
            if ($char === "'") {
                // Quoted literal text.
                if (isset($pattern[$i + 1]) && $pattern[$i + 1] === "'") {
                    $result .= $icuToPhp ? "\\\\'" : "''";
                    $i += 2;

                    continue;
                }
                $end = strpos($pattern, "'", $i + 1);
                if ($end === false) {
                    $end = $length;
                }
                $literal = substr($pattern, $i, $end - $i + 1);
                $result .= $icuToPhp ? str_replace("'", "\\'", $literal) : $literal;
                $i = $end + 1;

                continue;
            }
            if (self::isKnownFormatLetter($char)) {
                $run = 1;
                while (isset($pattern[$i + $run]) && $pattern[$i + $run] === $char) {
                    ++$run;
                }
                $best = static::closestFormat($char, $run, $icuToPhp);
                if ($best === '') {
                    // No equivalent: keep the text as an escaped literal.
                    $best = $icuToPhp ? '\\' . $char : "'" . $char . "'";
                }
                $result .= $best;
                $i += $run;

                continue;
            }
            // Non-format characters pass through; letters escape as literals.
            if (ctype_alpha($char)) {
                $result .= $icuToPhp ? '\\' . $char : "'" . $char . "'";
            } else {
                $result .= $char;
            }
            ++$i;
        }

        return $result;
    }

    /**
     * Returns the PHP/ICU value of the best matching format for a letter run.
     */
    protected static function closestFormat(string $char, int $run, bool $icuToPhp): string
    {
        $wanted = str_repeat($char, $run);
        foreach (static::$dateFormats as $php => $icu) {
            if ($icuToPhp && $icu === $wanted) {
                return $php;
            }
            if (!$icuToPhp && $php === $wanted) {
                return $icu;
            }
        }

        return $wanted;
    }

    /**
     * Known PHP/ICU format letters (union of both alphabets).
     */
    protected static function isKnownFormatLetter(string $char): bool
    {
        $known = array_merge(
            array_keys(static::$dateFormats),
            array_values(static::$dateFormats),
        );
        $letters = [];
        foreach ($known as $token) {
            foreach (str_split($token) as $letter) {
                if ($letter !== '') {
                    $letters[$letter] = true;
                }
            }
        }

        return isset($letters[$char]);
    }
}
