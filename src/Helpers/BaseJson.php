<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use Oikaze\Base\Exception;

/**
 * Base class for Json (M64), Yii2 `BaseJson` style.
 */
class BaseJson
{
    /**
     * Default encode options: HTML-safe escapes for `< > ' " &`.
     */
    public const DEFAULT_OPTIONS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    /**
     * Encodes a value into a JSON string, HTML-safe by default.
     *
     * `/` and multi-byte characters are not escaped. Traversables are
     * converted to arrays (`\JsonSerializable` first); a {@see JsonExpression}
     * is injected raw.
     *
     * @param mixed $value the value to encode
     * @param int $options JSON bitmask; see PHP `json_encode`
     * @return string the encoded JSON
     * @throws Exception when encoding fails
     */
    public static function encode($value, int $options = self::DEFAULT_OPTIONS): string
    {
        $options |= JSON_UNESCAPED_SLASHES;
        $prepared = static::prepare($value, $options);
        try {
            $json = json_encode($prepared, $options | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new Exception($e->getMessage(), 0, $e);
        }

        return $json;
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
        $data = json_decode($json, $asArray, 512);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $message = static::errorToString(json_last_error());
            if ($throwOnError) {
                throw new Exception('Syntax error: ' . $message);
            }

            return null;
        }

        return $data;
    }

    /**
     * Converts a JSON error constant into a human-readable message.
     */
    public static function errorToString(int $error): string
    {
        return match ($error) {
            JSON_ERROR_NONE => 'No error',
            JSON_ERROR_DEPTH => 'The maximum stack depth has been exceeded',
            JSON_ERROR_STATE_MISMATCH => 'Invalid or malformed JSON',
            JSON_ERROR_CTRL_CHAR => 'Control character error, possibly incorrectly encoded',
            JSON_ERROR_SYNTAX => 'Syntax error',
            JSON_ERROR_UTF8 => 'Malformed UTF-8 characters, possibly incorrectly encoded',
            JSON_ERROR_RECURSION => 'One or more recursive references in the value to be encoded',
            JSON_ERROR_INF_OR_NAN => 'One or more NAN or INF values in the value to be encoded',
            JSON_ERROR_UNSUPPORTED_TYPE => 'A value of a type that cannot be encoded was given',
            JSON_ERROR_INVALID_PROPERTY_NAME => 'A property name that cannot be encoded was given',
            JSON_ERROR_UTF16 => 'Malformed UTF-16 characters, possibly incorrectly encoded',
            default => 'Unknown error',
        };
    }

    /**
     * Prepares a value for `json_encode`: traversables to arrays, raw expressions as-is.
     */
    protected static function prepare(mixed $value, int $options): mixed
    {
        if ($value instanceof JsonExpression) {
            return $value->getValue();
        }
        if ($value instanceof \JsonSerializable) {
            return static::prepare($value->jsonSerialize(), $options);
        }
        if ($value instanceof \Traversable) {
            return static::prepare(iterator_to_array($value), $options);
        }
        if (is_array($value)) {
            $prepared = [];
            foreach ($value as $key => $item) {
                $prepared[$key] = static::prepare($item, $options);
            }

            return $prepared;
        }
        if (is_string($value)) {
            return $value;
        }

        return $value;
    }
}
