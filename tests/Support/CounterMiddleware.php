<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware that records its execution order, for pipeline ordering tests.
 */
final class CounterMiddleware implements MiddlewareInterface
{
    /** @var list<string> */
    public static array $log = [];

    public function __construct(private readonly string $name)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        self::$log[] = $this->name;

        return $handler->handle($request);
    }
}
