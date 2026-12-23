<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Url (M70), Yii2 `yii\helpers\Url` style: URL generation utilities.
 *
 *   Url::to('post/view', ['id' => 42]);   // ルート/配列/絶対 URL
 *   Url::current(['page' => 2]);          // 現在 URL にクエリをマージ
 *   Url::current(['page' => null]);       // 現在 URL からクエリを削除
 *   Url::base();                          // 現在リクエストの scheme://host
 *   Url::isRelative('/messages');         // 相対判定
 */
final class Url extends BaseUrl
{
    /**
     * Generates a URL from a route string, route array or absolute URL.
     *
     * @param string|array<int|string, mixed> $routeOrUrl route string, route
     *  array, path or external URL
     * @param array<string, mixed> $params
     */
    public static function to(string|array $routeOrUrl, array $params = [], bool $absolute = false): string
    {
        return parent::to($routeOrUrl, $params, $absolute);
    }

    /**
     * Generates a URL from a named route / pattern via the UrlResolver.
     *
     * @param array<string, mixed> $params
     */
    public static function toRoute(string $route, array $params = [], bool $absolute = false): string
    {
        return parent::toRoute($route, $params, $absolute);
    }

    /**
     * Generates the URL of the current request, optionally merging params
     * (`null` removes the query parameter).
     *
     * @param array<string, mixed> $params query params to merge (null removes)
     */
    public static function current(array $params = [], bool $absolute = false): string
    {
        return parent::current($params, $absolute);
    }

    /**
     * Returns the base URL (scheme + host) of the current request; `''` when
     * no request is active or the URI carries no host.
     */
    public static function base(): string
    {
        return parent::base();
    }

    /**
     * Generates the home route URL.
     *
     * @param array<string, mixed> $params
     */
    public static function home(array $params = [], bool $absolute = false): string
    {
        return parent::home($params, $absolute);
    }

    /**
     * Returns whether the URL is relative (no scheme and no leading //).
     */
    public static function isRelative(string $url): bool
    {
        return parent::isRelative($url);
    }
}
