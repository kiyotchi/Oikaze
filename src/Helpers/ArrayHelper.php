<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * ArrayHelper (M64), Yii2 `yii\helpers\ArrayHelper` style: array manipulation
 * utilities with dot-notation paths.
 *
 * Subclass and override the protected methods of {@see BaseArrayHelper} to
 * customize, then use your subclass in application code.
 */
final class ArrayHelper extends BaseArrayHelper
{
    /**
     * Returns a value from an array or an object, with dot-notation support.
     *
     * @param iterable<int|string, mixed> $array array or \Traversable to extract the value from
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation
     *  allowed), list of key segments, or a callable `fn(iterable $array): mixed`
     * @param mixed $default returned when the path does not resolve
     * @return mixed the resolved value, or `$default`
     */
    public static function getValue(iterable $array, string|int|array|callable $key, $default = null)
    {
        return parent::getValue($array, $key, $default);
    }

    /**
     * Writes a value into an array with dot-notation support.
     *
     * @param array<int|string, mixed> $array the array to modify (by reference)
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation
     *  allowed), list of key segments, or a callable
     * @param mixed $value the value to write
     */
    public static function setValue(array &$array, string|int|array|callable $key, $value): void
    {
        parent::setValue($array, $key, $value);
    }

    /**
     * Removes and returns a value from an array with dot-notation support.
     *
     * @param array<int|string, mixed> $array the array to modify (by reference)
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation
     *  allowed), list of key segments, or a callable
     * @param mixed $default returned when the path does not exist
     * @return mixed the removed value, or `$default`
     */
    public static function remove(array &$array, string|int|array|callable $key, $default = null)
    {
        return parent::remove($array, $key, $default);
    }

    /**
     * Returns whether the given key exists in the array, with dot-notation support.
     *
     * @param array<int|string, mixed> $array the array to check
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation
     *  allowed), list of key segments, or a callable
     */
    public static function exists(array $array, string|int|array|callable $key): bool
    {
        return parent::exists($array, $key);
    }

    /**
     * Indexes and/or groups an array according to a specified key.
     *
     * @param iterable<int|string, mixed> $array to be indexed
     * @param string|int|callable $key index key (dot notation allowed) or callable
     * @param string|int|callable|null $groups group key (dot notation allowed) or callable
     * @return array<int|string, mixed> the indexed/grouped array
     */
    public static function index(iterable $array, string|int|callable $key, $groups = null): array
    {
        return parent::index($array, $key, $groups);
    }

    /**
     * Returns the values of a specified column from a multidimensional array
     * or object list.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $name column key (dot notation allowed) or callable
     * @param bool $keepKeys whether to keep the input keys as result keys
     * @return array<int|string, mixed> the column values
     */
    public static function getColumn(iterable $array, string|int|callable $name, bool $keepKeys = true): array
    {
        return parent::getColumn($array, $name, $keepKeys);
    }

    /**
     * Builds a map from a multidimensional array or object list.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $from key of the source (dot notation allowed) or callable
     * @param string|int|callable|null $to key of the target (dot notation allowed),
     *  callable, or `null` to keep whole rows
     * @param string|int|callable|null $group when set, target values are grouped by this key
     * @return array<string|int, mixed>
     */
    public static function map(iterable $array, string|int|callable $from, $to = null, $group = null): array
    {
        return parent::map($array, $from, $to, $group);
    }

    /**
     * Merges two or more arrays recursively.
     *
     * @param array<int|string, mixed> $a first array
     * @param array<int|string, mixed> $b second array
     * @param array<int|string, mixed> ...$rest more arrays
     * @return array<int|string, mixed> the merged array
     */
    public static function merge(array $a, array $b, array ...$rest): array
    {
        return parent::merge($a, $b, ...$rest);
    }

    /**
     * Sorts an array of objects or arrays by one or more keys, stable, in place.
     *
     * @param array<int|string, mixed> $array input (modified in place)
     * @param string|int|callable|array<int|string, mixed> $key
     *  key name (dot notation allowed), callable, or a list of them
     * @param int|array<int, int> $direction SORT_ASC / SORT_DESC, or a list matching `$key`
     * @param int|array<int, int> $sortFlag SORT_REGULAR etc., or a list matching `$key`
     */
    public static function multisort(array &$array, $key, $direction = SORT_ASC, $sortFlag = SORT_REGULAR): void
    {
        parent::multisort($array, $key, $direction, $sortFlag);
    }

    /**
     * Sorts a copy of an array of objects or arrays by one or more keys.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable|array<int|string, mixed> $key
     *  key name (dot notation allowed), callable, or a list of them
     * @param int|array<int, int> $direction SORT_ASC / SORT_DESC, or a list matching `$key`
     * @param int|array<int, int> $sortFlag SORT_REGULAR etc., or a list matching `$key`
     * @return array<int|string, mixed> the sorted copy (input keys preserved)
     */
    public static function multisortCopy(iterable $array, $key, $direction = SORT_ASC, $sortFlag = SORT_REGULAR): array
    {
        return parent::multisortCopy($array, $key, $direction, $sortFlag);
    }

    /**
     * Groups an array by a specified key.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $groupBy group key (dot notation allowed) or callable
     * @param bool $preserveKeys whether to keep input key inside each group
     * @return array<string|int, array<string|int, mixed>> the grouped array
     */
    public static function group(iterable $array, string|int|callable $groupBy, bool $preserveKeys = false): array
    {
        return parent::group($array, $groupBy, $preserveKeys);
    }

    /**
     * Searches for a value in the array (value equality only, keys ignored).
     *
     * @param mixed $needle value to find
     * @param array<int|string, mixed> $haystack to search in
     * @param bool $strict whether to compare strictly (`===`)
     */
    public static function in($needle, array $haystack, bool $strict = true): bool
    {
        return parent::in($needle, $haystack, $strict);
    }

    /**
     * Returns whether an array is associative: all keys are strings.
     *
     * @param array<int|string, mixed> $array to check
     * @param bool $allStrings when false, an array with at least one string key
     *  counts as associative
     */
    public static function isAssociative(array $array, bool $allStrings = true): bool
    {
        return parent::isAssociative($array, $allStrings);
    }

    /**
     * Returns whether an array is indexed: numeric keys in a 0..n sequence.
     *
     * @param array<int|string, mixed> $array to check
     * @param bool $consecutive when false, numeric keys without gaps are not required
     */
    public static function isIndexed(array $array, bool $consecutive = true): bool
    {
        return parent::isIndexed($array, $consecutive);
    }

    /**
     * Filters an array keeping only/except the given dot-notation key patterns.
     *
     * @param iterable<int|string, mixed> $array input
     * @param array{only?: list<string>, except?: list<string>} $filters
     * @return array<int|string, mixed> the filtered array
     */
    public static function filter(iterable $array, array $filters): array
    {
        return parent::filter($array, $filters);
    }

    /**
     * Converts an object or \Traversable into an array for further processing.
     *
     * @param mixed $object object, \Traversable or array
     * @param list<string> $properties public property names to include for plain objects
     * @param bool $recursive whether to convert nested objects/lists recursively
     * @return array<int|string, mixed>
     */
    public static function toArray($object, array $properties = [], bool $recursive = true): array
    {
        return parent::toArray($object, $properties, $recursive);
    }

    /**
     * Normalizes the given value into a plain array.
     *
     * @param mixed $value array, \Traversable or scalar
     * @return array<int|string, mixed>
     */
    public static function asArray(mixed $value): array
    {
        return parent::asArray($value);
    }
}
