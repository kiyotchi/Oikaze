<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Assigns (or forwards) a X-Request-Id for correlation in logs.
 */
final class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $id = $request->getHeaderLine('X-Request-Id');
        if ($id === '' || \strlen($id) > 128 || !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
            $id = self::generate();
        }

        $response = $handler->handle($request->withAttribute('request_id', $id));

        return $response->withHeader('X-Request-Id', $id);
    }

    public static function generate(): string
    {
        return 'oik-' . bin2hex(random_bytes(8));
    }
}
