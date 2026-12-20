<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Resolves the API version (M29) and exposes it as the `apiVersion` request
 * attribute; unsupported explicit versions yield 406.
 */
final class ApiVersionMiddleware implements MiddlewareInterface
{
    /** @param list<string> $supported e.g. ['v1', 'v2'] */
    public function __construct(
        public array $supported = ['v1'],
        public string $default = 'v1',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $version = ApiVersion::resolve($request, $this->supported, $this->default);

        return $handler->handle($request->withAttribute('apiVersion', $version));
    }
}
