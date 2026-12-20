<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response as NyholmResponse;
use Oikaze\Tests\Support\CounterMiddleware;
use Oikaze\Tests\Support\EchoMiddleware;
use Oikaze\Web\MiddlewarePipeline;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewarePipelineTest extends TestCase
{
    private ServerRequestInterface $request;

    protected function setUp(): void
    {
        $this->request = new ServerRequest('GET', '/');
        CounterMiddleware::$log = [];
    }

    public function testPsr15MiddlewareOrder(): void
    {
        $pipeline = new MiddlewarePipeline(
            null,
            new class implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return new NyholmResponse(200);
                }
            },
        );

        $pipeline
            ->pipe(new CounterMiddleware('a'))
            ->pipe(new CounterMiddleware('b'))
            ->pipe(new CounterMiddleware('c'));

        $pipeline->handle($this->request);

        self::assertSame(['a', 'b', 'c'], CounterMiddleware::$log);
    }

    public function testCallableMiddlewareCanShortCircuit(): void
    {
        $pipeline = new MiddlewarePipeline(
            null,
            new class implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    throw new \RuntimeException('terminal should never be reached');
                }
            },
        );

        $pipeline->pipe(fn (ServerRequestInterface $req, RequestHandlerInterface $next): ResponseInterface =>
            (new NyholmResponse(418))->withAddedHeader('X-Short-Circuit', 'yes'));

        $response = $pipeline->handle($this->request);

        self::assertSame(418, $response->getStatusCode());
    }

    public function testClassStringResolvesThroughContainer(): void
    {
        $container = new \Oikaze\Di\Container();
        $pipeline = new MiddlewarePipeline(
            $container,
            new class implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    $response = new NyholmResponse(200);
                    $response->getBody()->write('terminal');

                    return $response;
                }
            },
        );

        $pipeline->pipe(EchoMiddleware::class);

        $response = $pipeline->handle($this->request);

        self::assertSame('inner', (string) $response->getBody());
    }
}
