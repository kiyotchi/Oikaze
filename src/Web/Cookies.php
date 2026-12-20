<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Cookie response/request helpers on top of PSR-7 (M23).
 */
final class Cookies
{
    /**
     * Adds a Set-Cookie header to the response.
     */
    public static function set(ResponseInterface $response, Cookie $cookie): ResponseInterface
    {
        return $response->withAddedHeader('Set-Cookie', $cookie->toHeaderValue());
    }

    public static function setMany(ResponseInterface $response, Cookie ...$cookies): ResponseInterface
    {
        foreach ($cookies as $cookie) {
            $response = self::set($response, $cookie);
        }

        return $response;
    }

    public static function get(ServerRequestInterface $request, string $name, mixed $default = null): mixed
    {
        $cookies = $request->getCookieParams();

        return array_key_exists($name, $cookies) ? $cookies[$name] : $default;
    }

    /**
     * Builds an expired cookie that removes the cookie on the client.
     */
    public static function expire(string $name, string $path = '/', string $domain = ''): Cookie
    {
        return new Cookie(
            name: $name,
            value: '',
            expires: 1,
            path: $path,
            domain: $domain,
        );
    }
}
