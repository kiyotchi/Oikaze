<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Base\HttpException;
use Oikaze\Web\CsrfMiddleware;
use Oikaze\Web\Session\ArraySession;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CsrfMiddlewareTest extends TestCase
{
    private function terminal(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public ?ServerRequestInterface $lastRequest = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->lastRequest = $request;

                return new \Nyholm\Psr7\Response(200);
            }
        };
    }

    public function testGetIssuesAndForwardsToken(): void
    {
        $session = new ArraySession();
        $request = (new ServerRequest('GET', '/'))->withAttribute('session', $session);

        $handler = $this->terminal();
        (new CsrfMiddleware())->process($request, $handler);

        $token = $session->get('__csrf');
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $token);
        self::assertSame($token, $handler->lastRequest?->getAttribute('csrf_token'));
    }

    public function testPostWithoutTokenIs403(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('CSRF');

        $session = new ArraySession();
        $session->set('__csrf', str_repeat('a', 64));
        $request = (new ServerRequest('POST', '/form'))
            ->withAttribute('session', $session)
            ->withParsedBody([]);

        (new CsrfMiddleware())->process($request, $this->terminal());
    }

    public function testPostWithValidBodyTokenPasses(): void
    {
        $session = new ArraySession();
        $token = str_repeat('a', 64);
        $session->set('__csrf', $token);

        $request = (new ServerRequest('POST', '/form'))
            ->withAttribute('session', $session)
            ->withParsedBody(['_csrf' => $token, 'name' => 'x']);

        $handler = $this->terminal();
        $response = (new CsrfMiddleware())->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testPostWithHeaderTokenPasses(): void
    {
        $session = new ArraySession();
        $token = str_repeat('b', 64);
        $session->set('__csrf', $token);

        $request = (new ServerRequest('POST', '/api-ish'))
            ->withAttribute('session', $session)
            ->withHeader('X-CSRF-Token', $token);

        $handler = $this->terminal();
        $response = (new CsrfMiddleware())->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($token, (string) $handler->lastRequest?->getAttribute('csrf_token'));
    }

    public function testExceptPathIsExempt(): void
    {
        $session = new ArraySession();
        $request = (new ServerRequest('POST', '/api/things'))
            ->withAttribute('session', $session)
            ->withParsedBody([]);

        $handler = $this->terminal();
        $response = (new CsrfMiddleware())->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertNull($handler->lastRequest?->getAttribute('csrf_token'));
    }
}
