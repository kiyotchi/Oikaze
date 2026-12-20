<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class %CLASS% implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // return $handler->handle($request);          // pass through
        // return $handler->handle($request->withAttribute('my_attribute', 'v'));

        return $handler->handle($request);
    }
}
