<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Base class for ArrayHelper (M64), Yii2 `BaseArrayHelper` style.
 *
 * Users may subclass {@see ArrayHelper} and override these protected methods
 * to adjust behavior framework-wide.
 */
class BaseArrayHelper
{
    /**
     * Returns a value from an array or an object, with dot-notation support.
     *
     *   ArrayHelper::getValue($arr, 'name');
     *   ArrayHelper::getValue($arr, 'profile.name');            // nested path
     *   ArrayHelper::getValue($arr, ['profile', 'name']);       // same, dot-safe keys
     *   ArrayHelper::getValue($arr, 'missing', 'fallback');
     *   ArrayHelper::getValue($arr, fn(array $a) => $a['a'] + $a['b']);
     *
     * Each hop resolves into arrays, ArrayAccess objects and plain object
     * properties. When the path does not resolve (or resolves to `null`),
     * `$default` is returned.
     *
     * @param iterable<int|string, mixed> $array array or \Traversable to extract the value from
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation allowed),
     *  list of key segments, or a closure `fn(iterable $array): mixed`
     * @param mixed $default returned when the path does not resolve
     * @return mixed the resolved value, or `$default`
     */
    protected static function getValue(iterable $array, string|int|array|callable $key, $default = null)
    {
        if (is_callable($key)) {
            return $key($array) ?? $default;
        }
        if (is_string($key) && str_contains($key, '.')) {
            $key = explode('.', $key);
        }
        if (!is_array($key)) {
            return static::offsetGet($array, $key) ?? $default;
        }

        $value = static::asArray($array);
        foreach ($key as $segment) {
            if ($value === null) {
                return $default;
            }
            $value = static::offsetGet($value, $segment);
        }

        return $value ?? $default;
    }

    /**
     * Writes a value into an array with dot-notation support, creating
     * intermediate arrays as needed.
     *
     *   ArrayHelper::setValue($arr, 'profile.name', 'Ada');
     *   ArrayHelper::setValue($arr, ['profile', 'name'], 'Ada');
     *
     * @param array<int|string, mixed> $array the array to modify (by reference)
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation allowed),
     *  list of key segments, or a closure `fn(array $array): string|int` returning the leaf key
     * @param mixed $value the value to write
     */
    protected static function setValue(array &$array, string|int|array|callable $key, $value): void
    {
        if (is_callable($key)) {
            $key = $key($array);
        }
        if (is_string($key) && str_contains($key, '.')) {
            $key = explode('.', $key);
        }
        if (!is_array($key) || count($key) === 1) {
            $leaf = is_array($key) ? (string) array_key_first($key) : $key;
            $array[$leaf] = $value;

            return;
        }
        $ref = &$array;
        $last = count($key) - 1;
        foreach (array_values($key) as $i => $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            if ($i === $last) {
                $ref[$segment] = $value;

                return;
            }
            $ref = &$ref[$segment];
        }
    }

    /**
     * Removes and returns a value from an array with dot-notation support.
     *
     * @param array<int|string, mixed> $array the array to modify (by reference)
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation allowed),
     *  list of key segments, or a closure
     * @param mixed $default returned when the path does not exist
     * @return mixed the removed value, or `$default`
     */
    protected static function remove(array &$array, string|int|array|callable $key, $default = null)
    {
        if (!static::exists($array, $key)) {
            return $default;
        }
        if (is_callable($key)) {
            $key = $key($array);
        }
        if (is_string($key) && str_contains($key, '.')) {
            $key = explode('.', $key);
        }
        if (!is_array($key) || count($key) === 1) {
            assert(is_string($key) || is_int($key));
            $value = static::offsetGet($array, $key);
            unset($array[$key]);

            return $value;
        }

        $segments = array_values($key);
        $parent = &static::parentRef($array, array_slice($segments, 0, -1));
        if ($parent === null) {
            return $default;
        }
        $leaf = $segments[count($segments) - 1];
        $value = static::offsetGet($parent, $leaf);
        unset($parent[$leaf]);

        return $value;
    }

    /**
     * Returns whether the given key exists in the array, with dot-notation support.
     *
     * `null` values count as existing (like array_key_exists).
     *
     * @param array<int|string, mixed> $array the array to check
     * @param string|int|array<int|string, mixed>|callable $key key name (dot notation allowed),
     *  list of key segments, or a closure
     */
    protected static function exists(array $array, string|int|array|callable $key): bool
    {
        if (is_callable($key)) {
            $key = $key($array);
        }
        if (is_string($key) && str_contains($key, '.')) {
            $key = explode('.', $key);
        }
        if (!is_array($key) || count($key) === 1) {
            assert(is_string($key) || is_int($key));

            return static::offsetExists($array, $key);
        }

        $ref = $array;
        $segments = array_values($key);
        $last = count($segments) - 1;
        foreach ($segments as $i => $segment) {
            if ($i === $last) {
                return static::offsetExists($ref, $segment);
            }
            if (!static::offsetExists($ref, $segment)) {
                return false;
            }
            $ref = static::offsetGet($ref, $segment);
            if (!is_array($ref)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Indexes and/or groups an array according to a specified key.
     *
     *   ArrayHelper::index($posts, 'id');
     *   ArrayHelper::index($posts, 'id', 'category');   // grouped: ['tech' => ['..' => row, ...]]
     *   ArrayHelper::index($rows, fn(array $r) => $r['id']);
     *
     * When `$groups` is set, a row is placed under its group value and then
     * indexed by `$key` inside the group.
     *
     * @param iterable<int|string, mixed> $array to be indexed
     * @param string|int|callable $key index key (dot notation allowed) or closure
     * @param string|int|callable|null $groups group key (dot notation allowed) or closure
     * @return array<int|string, mixed> the indexed/grouped array
     */
    protected static function index(iterable $array, string|int|callable $key, $groups = null): array
    {
        $result = [];
        foreach ($array as $row) {
            $id = static::valueFrom($row, $key);
            $id = static::normaliseKey($id);
            if ($groups === null) {
                $result[$id] = $row;
            } else {
                $gid = static::normaliseKey(static::valueFrom($row, $groups));
                $result[$gid] ??= [];
                $result[$gid][$id] = $row;
            }
        }

        return $result;
    }

    /**
     * Returns the values of a specified column from a multidimensional array or object list.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $name column key (dot notation allowed) or closure
     * @param bool $keepKeys whether to keep the input keys as result keys
     * @return array<int|string, mixed> the column values
     */
    protected static function getColumn(iterable $array, string|int|callable $name, bool $keepKeys = true): array
    {
        $result = [];
        foreach ($array as $key => $element) {
            $value = static::valueFrom($element, $name);
            if ($keepKeys) {
                $result[$key] = $value;
            } else {
                $result[] = $value;
            }
        }

        return $result;
    }

    /**
     * Builds a map from a multidimensional array or object list.
     *
     *   ArrayHelper::map($users, 'id', 'name');       // [1 => 'Ada', ...]
     *   ArrayHelper::map($users, 'id', 'name', 'role');// group `name` lists by `role`
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $from key of the source (dot notation allowed) or closure
     * @param string|int|callable|null $to key of the target (dot notation allowed), closure,
     *  or `null` to keep whole rows
     * @param string|int|callable|null $group when set, target values are grouped by this key
     * @return array<int|string, mixed>
     */
    protected static function map(iterable $array, string|int|callable $from, $to = null, $group = null): array
    {
        $result = [];
        foreach ($array as $element) {
            $fkey = static::normaliseKey(static::valueFrom($element, $from));
            $value = $to === null ? $element : static::valueFrom($element, $to);
            if ($group === null) {
                $result[$fkey] = $value;
            } else {
                $gkey = static::normaliseKey(static::valueFrom($element, $group));
                $result[$gkey] ??= [];
                $result[$gkey][$fkey] = $value;
            }
        }

        return $result;
    }

    /**
     * Merges two or more arrays recursively.
     *
     * Numeric-keyed elements are appended (duplicated values are appended too,
     * different values with the same numeric key are appended); string-keyed
     * arrays merge recursively; scalars overwrite.
     *
     *   ArrayHelper::merge(['a' => ['x' => 1]], ['a' => ['y' => 2]]);   // ['a' => ['x' => 1, 'y' => 2]]
     *   ArrayHelper::merge(['a', 'b'], ['b', 'c']);                     // ['a', 'b', 'b', 'c']
     * @param array<int|string, mixed> $a first array
     * @param array<int|string, mixed> $b second array
     * @param array<int|string, mixed> ...$rest more arrays
     * @return array<int|string, mixed> the merged array
     */
    public static function merge(array $a, array $b, array ...$rest): array
    {
        $res = $a;
        $args = [$b, ...$rest];
        while ($args !== []) {
            $next = array_shift($args);
            if (!is_array($next)) {
                continue;
            }
            foreach ($next as $k => $v) {
                if (is_int($k)) {
                    if (array_key_exists($k, $res) && $res[$k] !== $v) {
                        $res[] = $v;
                    } else {
                        $res[$k] = $v;
                    }
                } elseif (is_array($v) && isset($res[$k]) && is_array($res[$k])) {
                    $res[$k] = static::merge($res[$k], $v);
                } else {
                    $res[$k] = $v;
                }
            }
        }

        return $res;
    }

    /**
     * Sorts an array of objects or arrays by one or more keys, stable, in place.
     *
     *   ArrayHelper::multisort($rows, 'name');
     *   ArrayHelper::multisort($rows, ['age', 'name'], [SORT_DESC, SORT_ASC]);
     *   ArrayHelper::multisort($rows, fn(array $r) => $r['total'], SORT_DESC);
     *
     * @param array<string|int, mixed> $array input; kept as `array` type for by-ref use
     * @param string|int|callable|array<int|string, mixed> $key
     *  key name (dot notation allowed), closure, or a list of them
     * @param int|array<int, int> $direction SORT_ASC / SORT_DESC, or a list matching `$key`
     * @param int|array<int, int> $sortFlag SORT_REGULAR etc., or a list matching `$key`
     */
    protected static function multisort(array &$array, $key, $direction = SORT_ASC, $sortFlag = SORT_REGULAR): void
    {
        $keys = static::asList($key);
        $directions = static::asList($direction);
        $flags = static::asList($sortFlag);

        $originalEntries = [];
        foreach ($array as $k => $v) {
            $originalEntries[] = ['key' => $k, 'value' => $v];
        }
        usort($originalEntries, function (array $entryA, array $entryB) use ($keys, $directions, $flags): int {
            $a = $entryA['value'];
            $b = $entryB['value'];
            foreach (array_values($keys) as $i => $k) {
                $result = static::valueFrom($a, $k) <=> static::valueFrom($b, $k);
                if ($result === 0) {
                    $flag = $flags[$i] ?? $flags[0] ?? SORT_REGULAR;
                    if ($flag === SORT_NATURAL) {
                        $result = strnatcmp((string) static::valueFrom($a, $k), (string) static::valueFrom($b, $k));
                    }
                }
                if ($result !== 0) {
                    return ($directions[$i] ?? $directions[0] ?? SORT_ASC) === SORT_DESC ? -$result : $result;
                }
            }

            return 0;
        });

        $sorted = [];
        foreach ($originalEntries as $entry) {
            $sorted[$entry['key']] = $entry['value'];
        }
        $array = $sorted;
    }

    /**
     * Sorts an array of objects or arrays by one or more keys and returns a new array.
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable|array<int|string, mixed> $key key name (dot notation allowed),
     *  closure, or a list of them
     * @param int|array<int, int> $direction SORT_ASC / SORT_DESC, or a list matching `$key`
     * @param int|array<int, int> $sortFlag SORT_REGULAR etc., or a list matching `$key`
     * @return array<int|string, mixed> the sorted copy (input keys preserved)
     */
    protected static function multisortCopy(iterable $array, $key, $direction = SORT_ASC, $sortFlag = SORT_REGULAR): array
    {
        $copy = static::asArray($array);
        static::multisort($copy, $key, $direction, $sortFlag);

        return $copy;
    }

    /**
     * Groups an array by a specified key: the value of `$groupBy` becomes the result key.
     *
     *   ArrayHelper::group($posts, 'category');   // ['tech' => [rows...], 'life' => [rows...]]
     *   ArrayHelper::group($posts, fn(array $p) => strtoupper($p['category'][0]));
     *
     * @param iterable<int|string, mixed> $array input
     * @param string|int|callable $groupBy group key (dot notation allowed) or closure
     * @param bool $preserveKeys whether to keep input key inside each group
     * @return array<string|int, list<mixed>> the grouped array
     */
    protected static function group(iterable $array, string|int|callable $groupBy, bool $preserveKeys = false): array
    {
        $result = [];
        foreach ($array as $key => $element) {
            $gkey = static::normaliseKey(static::valueFrom($element, $groupBy));
            if ($preserveKeys) {
                $result[$gkey][$key] = $element;
            } else {
                $result[$gkey][] = $element;
            }
        }

        return $result;
    }

    /**
     * Searches for a value in the array (value equality only, keys ignored).
     *
     * @param mixed $needle value to find
     * @param array<int|string, mixed> $haystack to search in
     * @param bool $strict whether to compare strictly (`===`)
     */
    protected static function in($needle, array $haystack, bool $strict = true): bool
    {
        return in_array($needle, $haystack, $strict);
    }

    /**
     * Returns whether an array is associative: all keys are strings.
     *
     * @param array<int|string, mixed> $array to check
     * @param bool $allStrings when false, an array with at least one string key
     *  counts as associative
     */
    protected static function isAssociative(array $array, bool $allStrings = true): bool
    {
        $stringCount = count(array_filter(array_keys($array), 'is_string'));

        return $allStrings ? $stringCount === count($array) && $array !== [] : $stringCount > 0;
    }

    /**
     * Returns whether an array is indexed: numeric keys in a 0..n sequence.
     *
     * @param array<int|string, mixed> $array to check
     * @param bool $consecutive when false, numeric keys without gaps are not required
     */
    protected static function isIndexed(array $array, bool $consecutive = true): bool
    {
        if ($consecutive) {
            return array_is_list($array);
        }
        $keys = array_keys($array);

        return $keys === [] || !array_filter($keys, 'is_string');
    }

    /**
     * Filters an array keeping only/except the given dot-notation key patterns.
     *
     * A `.*` suffix selects/drops every element under the prefix:
     *
     *   ArrayHelper::filter($conf, ['only' => ['app.params.*']]);      // `app.params` subtree
     *   ArrayHelper::filter($conf, ['except' => ['db.password']]);     // drop password
     *
     * @param iterable<int|string, mixed> $array input
     * @param array{only?: list<string>, except?: list<string>} $filters
     * @return array<string|int, mixed> the filtered array
     */
    protected static function filter(iterable $array, array $filters): array
    {
        $result = static::asArray($array);
        foreach ($filters['only'] ?? [] as $pattern) {
            $result = static::filterOnly($result, $pattern);
        }
        foreach ($filters['except'] ?? [] as $pattern) {
            $result = static::filterExcept($result, $pattern);
        }

        return $result;
    }

    /**
     * Converts an object or \Traversable into an array for further processing.
     *
     * `\Traversable` is iterator_to_array'd; objects implementing `toArray()`
     * or `\JsonSerializable` have it called; other objects dump their public
     * properties (or the `$properties` subset).
     *
     * @param mixed $object object, \Traversable or array
     * @param list<string> $properties public property names to include for plain objects
     * @param bool $recursive whether to convert nested objects/lists recursively
     * @return array<int|string, mixed>
     */
    protected static function toArray($object, array $properties = [], bool $recursive = true): array
    {
        if (is_array($object)) {
            if ($recursive) {
                foreach ($object as $key => $value) {
                    if (is_array($value) || is_object($value)) {
                        $object[$key] = static::toArray($value, $properties, true);
                    }
                }
            }

            return $object;
        }
        if (is_iterable($object)) {
            return static::toArray(iterator_to_array($object), $properties, $recursive);
        }
        if (!is_object($object)) {
            return [$object];
        }
        if ($object instanceof \JsonSerializable) {
            return static::toArray($object->jsonSerialize(), $properties, $recursive);
        }
        if (method_exists($object, 'toArray')) {
            /** @var array<string|int, mixed> $toArray */
            $toArray = $object->toArray();

            return $recursive ? static::toArray($toArray, $properties, true) : $toArray;
        }

        if ($properties === []) {
            $properties = array_keys(get_object_vars($object));
        }

        $result = [];
        foreach ($properties as $prop) {
            $result[$prop] = $object->{$prop} ?? null;
        }

        return $recursive ? static::toArray($result, [], true) : $result;
    }

    /**
     * Public alias of {@see in()} for fluent calls.
     *
     * @param mixed $needle value to find
     * @param array<int|string, mixed> $haystack to search in
     * @param bool $strict whether to compare strictly (`===`)
     */
    public static function contains($needle, array $haystack, bool $strict = true): bool
    {
        return static::in($needle, $haystack, $strict);
    }

    /**
     * Single-hop read into arrays, ArrayAccess objects and plain objects.
     */
    protected static function offsetGet(mixed $container, string|int $key): mixed
    {
        if (is_array($container)) {
            return $container[$key] ?? null;
        }
        if ($container instanceof \ArrayAccess) {
            return $container->offsetExists($key) ? $container[$key] : null;
        }
        if (is_object($container)) {
            $prop = (string) $key;

            return $container->{$prop} ?? null;
        }

        return null;
    }

    /**
     * Single-hop existence check into arrays, ArrayAccess objects and plain objects.
     */
    protected static function offsetExists(mixed $container, string|int $key): bool
    {
        if (is_array($container)) {
            return array_key_exists($key, $container);
        }
        if ($container instanceof \ArrayAccess) {
            return $container->offsetExists($key);
        }
        if (is_object($container)) {
            $prop = (string) $key;

            return property_exists($container, $prop) || isset($container->{$prop});
        }

        return false;
    }

    /**
     * Extracts `$name` from a single `$element` (see {@see getValue()} for semantics).
     *
     * @param mixed $element a row (array, \Traversable or object)
     * @param string|int|callable $name column key (dot notation allowed) or closure
     */
    protected static function valueFrom(mixed $element, string|int|callable $name): mixed
    {
        if (is_callable($name)) {
            return $name($element);
        }
        if (is_iterable($element)) {
            return static::getValue($element, $name);
        }
        if (is_object($element)) {
            return static::offsetGet($element, $name);
        }

        return null;
    }

    /**
     * Keeps only the `$pattern` subtree of `$array` (see {@see filter()}).
     *
     * @param array<int|string, mixed> $array input
     * @return array<int|string, mixed>
     */
    protected static function filterOnly(array $array, string $pattern): array
    {
        $leaf = str_ends_with($pattern, '.*') ? substr($pattern, 0, -2) : $pattern;
        if (!static::exists($array, $leaf)) {
            return [];
        }
        $value = static::getValue($array, $leaf);

        return static::setValueAt([], $leaf, $value);
    }

    /**
     * Drops the `$pattern` subtree of `$array` (see {@see filter()}).
     *
     * @param array<int|string, mixed> $array input
     * @return array<int|string, mixed>
     */
    protected static function filterExcept(array $array, string $pattern): array
    {
        $leaf = str_ends_with($pattern, '.*') ? substr($pattern, 0, -2) : $pattern;
        if (!static::exists($array, $leaf)) {
            return $array;
        }
        $result = $array;
        static::remove($result, $leaf);

        return $result;
    }

    /**
     * Returns a reference to the nested array at the given path of `$array`,
     * creating intermediate arrays when missing; `null` when impossible.
     *
     * @param array<int|string, mixed> $array top-level array (by reference)
     * @param list<string|int> $segments path segments to walk
     * @return array<int|string, mixed>|null reference into `$array`
     */
    protected static function &parentRef(array &$array, array $segments)
    {
        $ref = &$array;
        foreach ($segments as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }

        return $ref;
    }

    /**
     * Sets `$value` at the dot-notation path of an empty target array.
     *
     * @param array<int|string, mixed> $target empty target
     * @return array<int|string, mixed>
     */
    protected static function setValueAt(array $target, string $path, mixed $value): array
    {
        static::setValue($target, $path, $value);

        return $target;
    }

    /**
     * Normalises a key usable as an array key (enum -> backed value, object -> string).
     */
    protected static function normaliseKey(mixed $key): string|int
    {
        if ($key instanceof \BackedEnum) {
            $key = $key->value;
        }
        if ($key instanceof \Stringable) {
            $key = (string) $key;
        }

        assert(is_string($key) || is_int($key));

        return $key;
    }

    /**
     * Wraps a possibly non-list value into a list (`$key => [$key]`).
     *
     * @return list<mixed>
     */
    protected static function asList(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [$value];
    }

    /**
     * Normalizes the given value into a plain array.
     *
     * @param mixed $value array, \Traversable or scalar
     * @return array<int|string, mixed>
     */
    public static function asArray(mixed $value): array
    {
        return is_array($value) ? $value : (is_iterable($value) ? iterator_to_array($value) : [$value]);
    }
}
