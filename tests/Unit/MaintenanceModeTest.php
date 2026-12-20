<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Web\Application;
use Oikaze\Web\MaintenanceModeMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M44: maintenance mode — down-file lifecycle, 503 responses, secret bypass.
 */
final class MaintenanceModeTest extends TestCase
{
    private string $downFile;

    protected function setUp(): void
    {
        $this->downFile = sys_get_temp_dir() . '/oikaze-m44-' . bin2hex(random_bytes(4)) . '/down';
    }

    protected function tearDown(): void
    {
        MaintenanceModeMiddleware::setUp($this->downFile);
        @rmdir(dirname($this->downFile));
        \Oikaze\Base\I18N::reset();
    }

    public function testDownUpLifecycle(): void
    {
        $middleware = new MaintenanceModeMiddleware($this->downFile);
        self::assertFalse($middleware->isDown());

        MaintenanceModeMiddleware::setDown($this->downFile, 'Deploying', 300);
        self::assertTrue($middleware->isDown());
        $payload = $middleware->downPayload();
        self::assertSame('Deploying', $payload['message']);
        self::assertSame(300, $payload['retry']);
        self::assertGreaterThan(0, $payload['down_at']);

        self::assertTrue(MaintenanceModeMiddleware::setUp($this->downFile));
        self::assertFalse($middleware->isDown());
        // second up is a no-op
        self::assertFalse(MaintenanceModeMiddleware::setUp($this->downFile));
    }

    public function testFiftyThreeWithRetryAfterAndMessage(): void
    {
        $middleware = new MaintenanceModeMiddleware($this->downFile, retryAfter: 120);
        MaintenanceModeMiddleware::setDown($this->downFile, 'Be right back', 30);

        $response = $middleware->process(new ServerRequest('GET', '/'), $this->passHandler());
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('30', $response->getHeaderLine('Retry-After'));
        self::assertSame('Be right back', $response->getHeaderLine('X-Oikaze-Message'));
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('503', (string) $response->getBody());
        self::assertStringContainsString('Be right back', (string) $response->getBody());
    }

    public function testJsonRequestsGetProblemDetails(): void
    {
        \Oikaze\Base\I18N::setLocale('en');
        $middleware = new MaintenanceModeMiddleware($this->downFile);
        MaintenanceModeMiddleware::setDown($this->downFile, null, 60);

        $request = new ServerRequest('GET', '/api/v1/items', ['Accept' => 'application/json']);
        $response = $middleware->process($request, $this->passHandler());

        self::assertSame(503, $response->getStatusCode());
        self::assertStringContainsString('application/problem+json', $response->getHeaderLine('Content-Type'));
        $data = json_decode((string) $response->getBody(), true);
        self::assertSame(503, $data['status']);
        self::assertSame(60, $data['retry_after']);
    }

    public function testSecretBypass(): void
    {
        $middleware = new MaintenanceModeMiddleware($this->downFile, secret: 'let-me-in-2026');
        MaintenanceModeMiddleware::setDown($this->downFile, 'hidden', 60);

        // plain request → 503
        self::assertSame(503, $middleware->process(new ServerRequest('GET', '/'), $this->passHandler())->getStatusCode());

        // the secret path gets through
        self::assertSame(200, $middleware->process(new ServerRequest('GET', '/let-me-in-2026'), $this->passHandler())->getStatusCode());

        // a request carrying the bypass cookie continues past the middleware
        $withCookie = (new ServerRequest('GET', '/'))
            ->withCookieParams([MaintenanceModeMiddleware::SECRET_COOKIE => 'let-me-in-2026']);
        self::assertSame(200, $middleware->process($withCookie, $this->passHandler())->getStatusCode());

        // a wrong cookie stays blocked
        $badCookie = (new ServerRequest('GET', '/'))
            ->withCookieParams([MaintenanceModeMiddleware::SECRET_COOKIE => 'nope']);
        self::assertSame(503, $middleware->process($badCookie, $this->passHandler())->getStatusCode());
    }

    public function testApplicationAutoAttachAndDisable(): void
    {
        $db = new \Oikaze\Db\Connection(['dsn' => 'sqlite::memory:']);
        $withMaintenance = new Application('X', config: [
            'envPath' => false,
            'viewPath' => 'views',
            'components' => [],
        ]);
        // runtime/down may or may not exist in repo root; assert middleware is present
        self::assertNotNull($withMaintenance->maintenance);

        $disabled = new Application('X', config: ['envPath' => false, 'maintenance' => false]);
        self::assertNull($disabled->maintenance);
    }

    private function passHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response(200, [], 'served');
            }
        };
    }
}
