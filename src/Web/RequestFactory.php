<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Utils;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Server request creation from PHP super-globals, on top of Nyholm PSR-7.
 */
final class RequestFactory
{
    public static function fromGlobals(): ServerRequestInterface
    {
        $factory = new \Nyholm\Psr7\Factory\Psr17Factory();

        $creator = new \Nyholm\Psr7Server\ServerRequestCreator(
            $factory, // server request factory
            $factory, // uri factory
            $factory, // uploaded file factory
            $factory, // stream factory
        );

        $request = $creator->fromGlobals()
            ->withQueryParams($_GET)
            ->withParsedBody(self::parsedBody())
            ->withCookieParams($_COOKIE);

        return $request;
    }

    /**
     * Parsed body: JSON bodies (application/json) are decoded from the
     * input stream; form bodies fall back to $_POST.
     */
    private static function parsedBody(): mixed
    {
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains($contentType, 'application/json')) {
            $json = json_decode((string) file_get_contents('php://input'), true);

            return is_array($json) ? $json : [];
        }

        return $_POST;
    }

    /**
     * Builds a request from explicit parts (useful for tests and console-built requests).
     *
     * @param array<string, string|array<int, string>> $headers
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed> $bodyParams
     */
    public static function create(
        string $method,
        string $path,
        array $headers = [],
        array $queryParams = [],
        array $bodyParams = [],
        string $body = '',
    ): ServerRequestInterface {
        $factory = new \Nyholm\Psr7\Factory\Psr17Factory();
        $uri = $factory->createUri($path);

        // URI クエリ文字列を解釈（明示 $queryParams が優先）
        $uriQuery = [];
        $queryString = $uri->getQuery();
        if ($queryString !== '') {
            \parse_str($queryString, $uriQuery);
        }
        $queryParams = array_merge($uriQuery, $queryParams);

        $request = (new \Nyholm\Psr7\ServerRequest($method, $uri, $headers))
            ->withQueryParams($queryParams)
            ->withParsedBody($bodyParams);

        if ($body !== '') {
            $request = $request->withBody($factory->createStream($body));
        }

        return $request;
    }
}
