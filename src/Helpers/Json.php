<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use Oikaze\Base\Exception;

/**
 * Json (M64), Yii2 `yii\helpers\Json` style: HTML-safe JSON encode/decode.
 */
final class Json extends BaseJson
{
    /**
     * Encodes a value into a JSON string, HTML-safe by default.
     *
     * @param mixed $value the value to encode
     * @param int $options JSON bitmask; see PHP `json_encode`
     * @return string the encoded JSON
     * @throws Exception when encoding fails
     */
    public static function encode($value, int $options = self::DEFAULT_OPTIONS): string
    {
        return parent::encode($value, $options);
    }

    /**
     * Decodes a JSON string into a PHP value.
     *
     * @param string $json the JSON string
     * @param bool $asArray when true, objects decode to arrays
     * @param bool $throwOnError when true, invalid JSON raises an Exception;
     *  when false, `null` is returned
     * @return mixed the decoded value
     * @throws Exception when `$throwOnError` and the input is invalid
     */
    public static function decode(string $json, bool $asArray = true, bool $throwOnError = false)
    {
        return parent::decode($json, $asArray, $throwOnError);
    }

    /**
     * Converts a JSON error constant into a human-readable message.
     */
    public static function errorToString(int $error): string
    {
        return parent::errorToString($error);
    }
}
