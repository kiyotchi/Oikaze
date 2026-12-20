<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Tests\Support\CounterMiddleware;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M1 acceptance: `GET /site/index` renders the view ("Hello, ...") through
 * the full application stack (container -> url resolver -> controller -> view).
 */
final class ApplicationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        CounterMiddleware::$log = [];

        $this->app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'debug' => true,
                'middlewares' => [['class' => CounterMiddleware::class, 'name' => 'a']],
            ],
        );
    }

    private function get(string $path): \Psr\Http\Message\ResponseInterface
    {
        return $this->app->handle(
            RequestFactory::create('GET', $path, ['Accept' => 'text/html']),
        );
    }

    public function testHelloWorldPage(): void
    {
        $response = $this->get('/site/index');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello, Oikaze!', (string) $response->getBody());
        self::assertSame(['a'], CounterMiddleware::$log);
    }

    public function testRootRouteResolvesToSiteIndex(): void
    {
        $response = $this->get('/');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Hello, Oikaze!', (string) $response->getBody());
    }

    public function testJsonAction(): void
    {
        $response = $this->get('/site/info');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));

        $data = json_decode((string) $response->getBody(), true);
        self::assertSame('Oikaze', $data['framework']);
    }

    public function testActionParameterBindingFromPath(): void
    {
        $response = $this->get('/post/view/1');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('View post #1', (string) $response->getBody());
    }

    public function testPostJsonResponse(): void
    {
        $response = $this->get('/post/list');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['items' => ['first', 'second']], json_decode((string) $response->getBody(), true));
    }

    public function testRedirect(): void
    {
        $response = $this->get('/site/redirect');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/site/index', $response->getHeaderLine('Location'));
    }

    public function testUnknownRouteIs404(): void
    {
        $response = $this->get('/no/such/route');

        self::assertSame(404, $response->getStatusCode());
    }
}
