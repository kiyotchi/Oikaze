<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use Oikaze\Web\Request;
use Oikaze\Web\Url as WebUrl;

/**
 * Base class for Url (M70), Yii2 `BaseUrl` style: URL generation utilities
 * delegating to {@see \Oikaze\Web\Url} / {@see \Oikaze\Web\UrlResolver}.
 */
class BaseUrl
{
    /**
     * Generates a URL from a route string, route array or absolute URL
     * (same contract as {@see WebUrl::to()}).
     *
     *   Url::to('post/view', ['id' => 42]);
     *   Url::to(['post/view', 'id' => 42]);
     *   Url::to('/static/path');
     *   Url::to('https://example.com/x');
     *
     * @param string|array<int|string, mixed> $routeOrUrl
     * @param array<string, mixed> $params
     */
    protected static function to(string|array $routeOrUrl, array $params = [], bool $absolute = false): string
    {
        return WebUrl::to($routeOrUrl, $params, $absolute);
    }

    /**
     * Generates a URL from a named route / pattern via the UrlResolver.
     *
     * @param array<string, mixed> $params
     */
    protected static function toRoute(string $route, array $params = [], bool $absolute = false): string
    {
        return WebUrl::toRoute($route, $params, $absolute);
    }

    /**
     * Generates the URL of the current request, optionally merging params.
     *
     * A `null` param value removes that query parameter (Yii2 semantics).
     *
     *   Url::current();                    // /messages?author=ada
     *   Url::current(['page' => 2]);       // /messages?author=ada&page=2
     *   Url::current(['author' => null]);  // /messages (dropped)
     *   Url::current([], absolute: true);  // https://host/messages?...
     *
     * @param array<string, mixed> $params query params to merge (null removes)
     */
    protected static function current(array $params = [], bool $absolute = false): string
    {
        $request = Request::current();

        $psr = $request->psr();
        $uri = $psr->getUri();
        $path = $uri->getPath();
        // クエリは queryParams(Application が設定した正本)を優先し、URI 自身の
        // query string をフォールバックにする(RequestFactory が URI に持たせない場合に対応)。
        $queryParams = $psr->getQueryParams();
        $existing = $queryParams !== [] ? $queryParams : self::parseQuery($uri->getQuery());
        $merged = $params === [] ? $existing : array_merge($existing, $params);
        $query = self::buildQuery($merged);

        $prefix = '';
        if ($absolute && $uri->getHost() !== '') {
            $prefix = ($uri->getScheme() === '' ? 'http' : $uri->getScheme()) . '://' . $uri->getHost()
                . ($uri->getPort() !== null && !in_array($uri->getPort(), [80, 443], true) ? ':' . $uri->getPort() : '');
        }

        return $prefix . $path . ($query !== '' ? '?' . $query : '');
    }

    /**
     * Returns the base URL (scheme + host) of the current request; `''` when
     * no request is active or the request URI carries no host.
     */
    protected static function base(): string
    {
        return self::currentBaseHost();
    }

    /**
     * Generates the home route URL.
     *
     * @param array<string, mixed> $params
     */
    protected static function home(array $params = [], bool $absolute = false): string
    {
        return self::to('', $params, $absolute);
    }

    /**
     * Returns whether the URL is relative (no scheme and no leading `//`).
     */
    protected static function isRelative(string $url): bool
    {
        return preg_match('#^[a-z][a-z0-9+.-]*:|^//#i', $url) !== 1;
    }

    /**
     * Merges `$params` into the current query string (null removes the key).
     *
     * @param array<string, mixed> $params
     */
    protected static function mergedQuery(string $query, array $params): string
    {
        parse_str($query, $existing);
        /** @var array<string, mixed> $existing */
        $merged = $params === [] ? $existing : array_merge($existing, $params);

        return self::buildQuery($merged);
    }

    /**
     * Parses a raw query string into an array.
     *
     * @return array<string, mixed>
     */
    protected static function parseQuery(string $query): array
    {
        if ($query === '') {
            return [];
        }
        parse_str($query, $parsed);
        /** @var array<string, mixed> $parsed */
        assert(is_array($parsed));

        return $parsed;
    }

    /**
     * Builds a RFC3986 query string (null values removed, empty query -> '').
     *
     * @param array<string, mixed> $params
     */
    protected static function buildQuery(array $params): string
    {
        $merged = array_filter($params, static fn ($value): bool => $value !== null);

        return $merged === [] ? '' : (string) http_build_query($merged, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * scheme://host[:port] of the current request ('' when unavailable).
     */
    protected static function currentBaseHost(): string
    {
        try {
            $uri = Request::current()->psr()->getUri();
        } catch (\RuntimeException) {
            return '';
        }
        if ($uri->getHost() === '') {
            return '';
        }
        $scheme = $uri->getScheme() === '' ? 'http' : $uri->getScheme();

        return $scheme . '://' . $uri->getHost()
            . ($uri->getPort() !== null && !in_array($uri->getPort(), [80, 443], true) ? ':' . $uri->getPort() : '');
    }
}
