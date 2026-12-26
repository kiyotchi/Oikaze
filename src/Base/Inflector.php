<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * Inflector: case conversions and URL segment naming utilities.
 */
final class Inflector
{
    /**
     * camelCase -> kebab-case: "blogPost" -> "blog-post"
     */
    public static function camel2id(string $name, string $separator = '-'): string
    {
        $lowered = strtolower(preg_replace('/([A-Z])/', $separator . '$1', $name) ?? $name);
        if ($separator !== '-') {
            $lowered = str_replace('-', $separator, $lowered);
        }

        return trim($lowered, $separator);
    }

    /**
     * kebab-case -> camelCase: "blog-post" -> "blogPost"
     */
    public static function id2camel(string $name, string $separator = '-'): string
    {
        $camel = str_replace(' ', '', ucwords(str_replace($separator, ' ', $name)));
        $camel[0] = strtolower($camel[0]);

        return $camel;
    }

    /**
     * kebab-case -> PascalCase: "blog-post" -> "BlogPost"
     */
    public static function id2Pascal(string $name, string $separator = '-'): string
    {
        return ucfirst(self::id2camel($name, $separator));
    }

    /**
     * Naive English pluralization: "user" -> "users", "post" -> "posts".
     */
    public static function pluralize(string $name): string
    {
        $lower = strtolower($name);
        // M96: 既に複数形(users/posts 等・単一 s 終端)はそのまま。
        // "ss" 語(address/status など)は従来どおり単数扱い("sses" 形)。
        if (str_ends_with($lower, 's') && !str_ends_with($lower, 'us') && !str_ends_with($lower, 'ss')
            && self::singularize($name) !== $name) {
            return $name;
        }
        if (str_ends_with($lower, 'y') && !preg_match('/[aeiou]y$/', $lower)) {
            return substr($name, 0, -1) . 'ies';
        }
        if (preg_match('/(s|sh|ch|x|z)$/i', $name)) {
            return $name . 'es';
        }

        return $name . 's';
    }

    /**
     * Naive English singularization: "users" -> "user", "categories" -> "category".
     * 監査修正: 不規則形/機械的な s 除去の歪み(statues→Status 等)を防ぐ
     */
    private const IRREGULAR_SINGULAR = [
        'news' => 'news',
        'media' => 'media',
        'series' => 'series',
        'statuses' => 'status',
        'addresses' => 'address',
        'accesses' => 'access',
        'analyses' => 'analysis',
        'axes' => 'axis',
        'indexes' => 'index',
        'metadata' => 'metadata',
        'data' => 'data',
        'people' => 'person',
        'children' => 'child',
        'men' => 'man',
        'women' => 'woman',
        'teeth' => 'tooth',
        'feet' => 'foot',
        'mice' => 'mouse',
        'geese' => 'goose',
    ];

    public static function singularize(string $name): string
    {
        $lower = strtolower($name);
        if (isset(self::IRREGULAR_SINGULAR[$lower])) {
            return self::IRREGULAR_SINGULAR[$lower];
        }
        if (preg_match('/ies$/i', $name) && !preg_match('/[aeiou]ies$/i', $name)) {
            return substr($name, 0, -3) . 'y';
        }
        // "ss"-ending words (address, status, news) are never stripped one "s" at a
        // time: "statuses"/"addresses" fall to the "ses"-rule below, bare "address"
        // is not plural
        if (str_ends_with($lower, 'ss')) {
            return $name;
        }
        if (preg_match('/(ses|shes|ches|xes|zes)$/i', $name)) {
            return substr($name, 0, -2);
        }
        if (str_ends_with(strtolower($name), 's')) {
            return substr($name, 0, -1);
        }

        return $name;
    }

    /**
     * Schema column name -> class name: "blog_posts" -> "BlogPost".
     */
    public static function modelClass(string $tableName): string
    {
        return self::id2Pascal(self::singularize($tableName), '_');
    }
}
