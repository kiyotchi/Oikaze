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
     */
    public static function singularize(string $name): string
    {
        if (preg_match('/ies$/i', $name) && !preg_match('/[aeiou]ies$/i', $name)) {
            return substr($name, 0, -3) . 'y';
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
