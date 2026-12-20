<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware that short-circuits and returns a fixed response.
 */
final class EchoMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = new \Nyholm\Psr7\Response(200);
        $response->getBody()->write('inner');

        return $response;
    }
}
