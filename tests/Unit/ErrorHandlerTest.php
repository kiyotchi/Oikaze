<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Web\ErrorHandler;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\RequestIdMiddleware;
use PHPUnit\Framework\TestCase;

final class ErrorHandlerTest extends TestCase
{
    private \Oikaze\Tests\Support\ArrayLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new \Oikaze\Tests\Support\ArrayLogger();
    }

    public function testNotFoundPlain(): void
    {
        $handler = new ErrorHandler(
            debug: false,
            logger: $this->logger,
        );

        $request = RequestFactory::create('GET', '/missing', ['Accept' => 'text/html']);
        $response = $handler->render(new \Oikaze\Base\NotFoundException('missing'), $request);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('404', (string) $response->getBody());
        self::assertStringNotContainsString('missing', (string) $response->getBody());
        self::assertTrue($this->logger->hasLevel('error'));
    }

    public function testProblemDetailsJson(): void
    {
        $handler = new ErrorHandler(
            debug: true,
            logger: $this->logger,
        );

        $request = RequestFactory::create('GET', '/api/thing', ['Accept' => 'application/json']);
        $response = $handler->render(new \RuntimeException('boom'), $request);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('application/problem+json; charset=UTF-8', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertSame(500, $body['status']);
        self::assertSame('boom', $body['detail']);
        self::assertSame('/api/thing', $body['instance']);
        self::assertArrayHasKey('request_id', $body);
        self::assertArrayHasKey('trace', $body);
    }

    public function testDebugTraceVisibleInHtml(): void
    {
        $handler = new ErrorHandler(debug: true, logger: $this->logger);

        $request = RequestFactory::create('GET', '/x', ['Accept' => 'text/html']);
        $response = $handler->render(new \RuntimeException('secret message'), $request);

        self::assertStringContainsString('secret message', (string) $response->getBody());
        self::assertStringContainsString('ErrorHandler (debug)', (string) $response->getBody());
    }

    public function testRequestIdMiddlewareForwardsAndResponds(): void
    {
        $request = new ServerRequest('GET', '/');
        $response = (new RequestIdMiddleware())->process(
            $request,
            new class implements \Psr\Http\Server\RequestHandlerInterface {
                public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
                {
                    return (new \Nyholm\Psr7\Response(200))
                        ->withHeader('X-Seen-Id', (string) $request->getAttribute('request_id'));
                }
            },
        );

        self::assertMatchesRegularExpression('/^oik-[0-9a-f]{16}$/', $response->getHeaderLine('X-Seen-Id'));
        self::assertSame($response->getHeaderLine('X-Seen-Id'), $response->getHeaderLine('X-Request-Id'));
    }

    public function testRequestIdForwardedFromClient(): void
    {
        $request = new ServerRequest('GET', '/', ['X-Request-Id' => 'my-id-123']);
        $response = (new RequestIdMiddleware())->process(
            $request,
            new class () implements \Psr\Http\Server\RequestHandlerInterface {
                public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
                {
                    return (new \Nyholm\Psr7\Response(200))
                        ->withHeader('X-Seen-Id', (string) $request->getAttribute('request_id'));
                }
            },
        );

        self::assertSame('my-id-123', $response->getHeaderLine('X-Request-Id'));
    }
}
