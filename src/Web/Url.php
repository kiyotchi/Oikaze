<?php

declare(strict_types=1);

namespace Oikaze\Web;

/**
 * URL generation helper (M21), Yii2 `Url::to()` style.
 *
 *   Url::to('post/view', ['id' => 42]);          // rule/convention via UrlResolver::createUrl()
 *   Url::to(['post/view', 'id' => 42]);          // array form
 *   Url::to('/static/path');                     // absolute path returned as-is
 *   Url::to('https://example.com/x');            // external URL returned as-is
 *
 * Application wires its UrlResolver instance via Url::setResolver().
 */
final class Url
{
    private static ?UrlResolver $resolver = null;

    public static function setResolver(?UrlResolver $resolver): void
    {
        self::$resolver = $resolver;
    }

    public static function resolver(): UrlResolver
    {
        return self::$resolver ??= new UrlResolver();
    }

    /**
     * @param string|array<int|string, mixed> $routeOrUrl route string, ['route', 'param' => value], or URL/path
     * @param array<string, mixed> $params
     */
    public static function to(string|array $routeOrUrl, array $params = [], bool $absolute = false): string
    {
        if (is_array($routeOrUrl)) {
            $route = array_shift($routeOrUrl);
            if (!is_string($route)) {
                return '';
            }
            /** @var array<string, mixed> $merged */
            $merged = array_merge($routeOrUrl, $params);

            return self::resolver()->createUrl($route, $merged, $absolute);
        }

        if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $routeOrUrl) === 1
            || str_starts_with($routeOrUrl, '#')
            || str_starts_with($routeOrUrl, '/')
        ) {
            if ($params === []) {
                return $routeOrUrl;
            }
            $separator = str_contains($routeOrUrl, '?') ? '&' : '?';

            return $routeOrUrl . $separator . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        return self::resolver()->createUrl($routeOrUrl, $params, $absolute);
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function toRoute(string $route, array $params = [], bool $absolute = false): string
    {
        return self::resolver()->createUrl($route, $params, $absolute);
    }
}
