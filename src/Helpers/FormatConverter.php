<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * FormatConverter (M69), Yii2 `yii\helpers\FormatConverter` style:
 * ICU ↔ PHP date/time format conversion.
 *
 *   FormatConverter::convertDatePhpToIcu('Y-m-d H:i:s');   // 'yyyy-MM-dd HH:mm:ss'
 *   FormatConverter::convertDateIcuToPhp('yyyy-MM-dd');    // 'Y-m-d'
 */
final class FormatConverter extends BaseFormatConverter
{
    /**
     * Converts a PHP (date) format into an ICU date format.
     */
    public static function convertDatePhpToIcu(string $pattern): string
    {
        return parent::convertDatePhpToIcu($pattern);
    }

    /**
     * Converts an ICU date format into a PHP (date) format.
     */
    public static function convertDateIcuToPhp(string $pattern): string
    {
        return parent::convertDateIcuToPhp($pattern);
    }
}
