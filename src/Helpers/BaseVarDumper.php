<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for VarDumper (M65), Yii2 `BaseVarDumper` style.
 */
class BaseVarDumper
{
    /**
     * Returns a human-readable representation of a value (debugging output).
     *
     * @param mixed $var the value to dump
     * @param int $depth maximum depth of nested structures to expand
     * @param bool $highlight whether to wrap the dump in a `<pre>` with
     *  HTML-escaped content
     */
    protected static function dump($var, int $depth = 10, bool $highlight = false): string
    {
        $output = '';
        if ($depth <= 0) {
            return $highlight ? '<pre>' . static::highlight('&lt;max depth&gt;') . '</pre>' : '<max depth>';
        }
        if ($var === null) {
            $output = 'null';
        } elseif (is_bool($var)) {
            $output = $var ? 'true' : 'false';
        } elseif (is_int($var)) {
            $output = (string) $var;
        } elseif (is_float($var)) {
            $output = (string) $var;
        } elseif (is_string($var)) {
            $output = "'" . addcslashes($var, "\0\n\r\t'\\\\") . "'";
        } elseif (is_resource($var)) {
            $output = 'resource(' . (int) $var . ')';
        } elseif (is_array($var)) {
            $output = static::dumpArray($var, $depth);
        } elseif (is_object($var)) {
            $output = get_class($var) . ' object';
            $props = get_object_vars($var);
            if ($props !== [] && $depth > 1) {
                $output .= '(' . static::dumpArray($props, $depth - 1) . ')';
            }
        } else {
            $output = 'unknown type';
        }

        if ($highlight) {
            $output = '<pre>' . static::highlight($output) . '</pre>';
        }

        return $output;
    }

    /**
     * Returns an evaluable string representation of a value.
     *
     * Scalars, arrays and objects implementing `__set_state()` produce
     * `eval()`-able code; other objects are dumped as `ClassName` markers
     * (lossy on purpose — state is not readable for them).
     *
     * @param mixed $var the value to export
     * @return string the `eval()`-able representation where possible
     */
    protected static function export($var): string
    {
        if (is_array($var)) {
            if ($var === []) {
                return '[]';
            }
            $parts = [];
            $lastIndex = -1;
            foreach ($var as $key => $value) {
                $isList = (is_int($key) && $key === $lastIndex + 1);
                $prefix = $isList ? '' : static::exportKey($key) . ' => ';
                $parts[] = $prefix . static::export($value);
                $lastIndex = is_int($key) ? $key : $lastIndex;
            }

            return '[' . implode(', ', $parts) . ']';
        }

        if (is_object($var) && method_exists($var, '__set_state')) {
            $vars = get_object_vars($var);

            return '\\' . $var::class . '::__set_state(' . static::export($vars) . ')';
        }
        if (is_object($var)) {
            $vars = get_object_vars($var);
            if ($vars === []) {
                return '\\' . $var::class . ' object';
            }

            return '\\' . $var::class . ' object (' . static::export($vars) . ')';
        }

        return var_export($var, true);
    }

    /**
     * Exports an array key (`null` keys are exported as `null`).
     */
    protected static function exportKey(int|string|null $key): string
    {
        if ($key === null) {
            return "''";
        }

        return static::export($key);
    }

    /**
     * Dumps an array with `key => value` lines.
     *
     * @param array<int|string, mixed> $var
     */
    protected static function dumpArray(array $var, int $depth): string
    {
        if ($var === []) {
            return '[]';
        }
        $pairs = [];
        foreach ($var as $key => $value) {
            $pairs[] = $key . ' => ' . static::dump($value, $depth - 1);
        }

        return '[' . implode(', ', $pairs) . ']';
    }

    /**
     * Escapes the output for HTML highlighting.
     */
    protected static function highlight(string $output): string
    {
        return htmlspecialchars($output, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
