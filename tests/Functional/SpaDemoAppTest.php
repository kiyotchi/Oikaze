<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Base\HttpException;
use Oikaze\Web\Application;
use PHPUnit\Framework\TestCase;

/**
 * example/spa (M34 demo) — real flow verification through
 * `Application::handle()` (same harness as StaticTemplateDemoAppTest):
 * shells for client routes, deep links, JSON API, CSRF, 404 passthroughs.
 */
final class SpaDemoAppTest extends TestCase
{
    private Application $app;

    private string $bootHtml;

    protected function setUp(): void
    {
        $appDir = dirname(__DIR__, 2) . '/example/spa';

        if (!class_exists(\SpaDemo\controllers\api\ItemsController::class, false)) {
            require_once $appDir . '/controllers/api/ItemsController.php';
            require_once $appDir . '/controllers/api/HealthController.php';
            require_once $appDir . '/assets/SpaAsset.php';
        }

        $this->app = new Application(
            controllerNamespace: 'SpaDemo\\controllers',
            config: [
                'viewPath' => $appDir . '/views',
                'debug' => true,
                'envPath' => false,
                'middlewares' => [
                    \Oikaze\Web\SessionMiddleware::class,
                    \Oikaze\Web\CsrfMiddleware::class,
                ],
                'components' => [
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => 'SpaDemo\\controllers',
                        'pathPrefixes' => ['/api/v1' => 'SpaDemo\\controllers\\api'],
                    ],
                    \Oikaze\Web\Session\Session::class => [
                        'class' => \Oikaze\Web\Session\Session::class,
                        'name' => 'SPADEMOSESSID',
                    ],
                ],
                'spa' => [
                    'mountId' => 'oikaze-app',
                    'title' => 'Oikaze SPA Demo',
                    'shellView' => $appDir . '/views/spa/app.php',
                    'bundles' => [\SpaDemo\assets\SpaAsset::class],
                    'apiPrefixes' => ['/api'],
                ],
            ],
        );
    }

    // ---- shells / deep links ----------------------------------------------------

    public function testShellRendersForDeepLinks(): void
    {
        $response = $this->app->handle(new ServerRequest('GET', '/items/2'));
        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();

        self::assertStringContainsString('<title>Oikaze SPA Demo</title>', $html);
        self::assertStringContainsString('id="oikaze-boot"', $html);
        self::assertStringContainsString('id="oikaze-app"', $html);
        self::assertStringContainsString('/api', $html); // boot config apiPrefixes

        $this->bootHtml = $html;
    }

    public function testShellIsCustomShellViewWithAssets(): void
    {
        $response = $this->app->handle(new ServerRequest('GET', '/'));
        $html = (string) $response->getBody();

        // the generated shell view emits style/script tags from $styleTags/$scriptTags
        self::matchesRegularExpression('#<link rel="stylesheet" href="/assets/[a-f0-9.]+\.css">#', $html);
        self::assertMatchesRegularExpression('#<script type="module" src="/assets/oikaze_spa-[a-f0-9]+\.js"></script>#', $html);
        // app entry modules come after the runtime
        $runtimePos = (int) strpos($html, 'oikaze_spa-');
        $appPos = (int) strpos($html, 'app-');
        self::assertGreaterThan(0, $runtimePos, 'runtime script present');
        self::assertLessThan($appPos, $runtimePos);
    }

    // ---- API -------------------------------------------------------------------

    public function testApiListAndDetail(): void
    {
        $list = $this->app->handle(new ServerRequest('GET', '/api/v1/items'));
        self::assertSame(200, $list->getStatusCode(), (string) $list->getBody());
        $items = json_decode((string) $list->getBody(), true);
        self::assertCount(3, $items['items']);
        self::assertSame('First item', $items['items'][0]['title']);

        $detail = $this->app->handle(new ServerRequest('GET', '/api/v1/items/2'));
        self::assertSame(200, $detail->getStatusCode());
        self::assertSame('Second item', json_decode((string) $detail->getBody(), true)['title']);

        // API 404 is JSON 404 — the SPA must not absorb it
        $missing = $this->app->handle(new ServerRequest('GET', '/api/v1/items/999'));
        self::assertSame(404, $missing->getStatusCode());
        self::assertStringContainsString('application/json', (string) $missing->getHeaderLine('Content-Type'));

        $apiMissing = $this->app->handle(new ServerRequest('GET', '/api/v1/missing'));
        self::assertSame(404, $apiMissing->getStatusCode());
    }

    public function testHealthEndpoint(): void
    {
        $health = $this->app->handle(new ServerRequest('GET', '/api/v1/health'));
        self::assertSame(200, $health->getStatusCode(), (string) $health->getBody());
        $body = json_decode((string) $health->getBody(), true);
        self::assertTrue($body['ok']);
        self::assertArrayHasKey('time', $body);
    }

    // ---- CSRF-protected POST ----------------------------------------------------

    private function csrfTokenFromShell(string $path = '/'): string
    {
        $html = (string) $this->app->handle(new ServerRequest('GET', $path))->getBody();

        preg_match('/id="oikaze-boot">(.*?)<\/script>/s', $html, $matches);

        return (string) (json_decode($matches[1] ?? '', true)['csrf']['token'] ?? '');
    }

    public function testPostWithoutCsrfFails(): void
    {
        $response = $this->app->handle(new ServerRequest('POST', '/api/v1/items', ['Content-Type' => 'application/json'], '{"title":"x"}'));
        self::assertSame(403, $response->getStatusCode());
    }

    public function testPostWithBootTokenSucceeds(): void
    {
        $token = $this->csrfTokenFromShell();
        self::assertNotSame('', $token);

        $response = $this->app->handle(new ServerRequest('POST', '/api/v1/items', [
            'Content-Type' => 'application/json',
            'X-CSRF-Token' => $token,
        ], '{"title":"From SPA","body":"added"}'));
        self::assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $item = json_decode((string) $response->getBody(), true);
        self::assertSame('From SPA', $item['title']);
    }

    // ---- passthroughs ------------------------------------------------------------

    public function testPostToFallbackPathIsCsrfBlocked(): void
    {
        // CsrfMiddleware rejects tokenless POSTs before the SPA fallback sees them,
        // so POST /dashboard is 403 (not a swallowed 404).
        $response = $this->app->handle(new ServerRequest('POST', '/dashboard'));
        self::assertSame(403, $response->getStatusCode());
    }

    public function testMissingAssetStaysForty(): void
    {
        // .js paths are never absorbed by the shell — the ErrorHandler's 404 wins
        $response = $this->app->handle(new ServerRequest('GET', '/static/missing.js', ['Accept' => 'text/html,*/*']));
        self::assertSame(404, $response->getStatusCode());
        $html = (string) $response->getBody();
        self::assertStringNotContainsString('id="oikaze-boot"', $html);
    }
}
