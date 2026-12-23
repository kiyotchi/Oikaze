<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * VarDumper (M65), Yii2 `yii\helpers\VarDumper` style: readable dump / evaluable export.
 */
final class VarDumper extends BaseVarDumper
{
    /**
     * Returns a human-readable representation of a value (debugging output).
     *
     * @param mixed $var the value to dump
     * @param int $depth maximum depth of nested structures to expand
     * @param bool $highlight whether to wrap the dump in a `<pre>` with
     *  HTML-escaped content
     */
    public static function dump($var, int $depth = 10, bool $highlight = false): string
    {
        return parent::dump($var, $depth, $highlight);
    }

    /**
     * Returns an evaluable string representation of a value.
     *
     * @param mixed $var the value to export
     * @return string the `eval()`-able representation where possible
     */
    public static function export($var): string
    {
        return parent::export($var);
    }
}
