<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Web\SessionMiddleware;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M42: debug toolbar — HTML injection only while debugging; JSON responses
 * carry X-Debug-* headers; SQL stats line up with Connection counters.
 */
final class DebugToolbarTest extends \Oikaze\Testing\TestCase
{
    protected function setUp(): void
    {
        $dbFile = sys_get_temp_dir() . '/oikaze-m42-' . bin2hex(random_bytes(4)) . '.sqlite';
        $db = new Connection(['dsn' => 'sqlite:' . $dbFile]);
        (new Migrator($db, __DIR__ . '/../migrations/'))->up();
        $this->useDb($db);
        $this->connection->resetQueryStats();
        \Oikaze\Db\ActiveRecord::setDb($db);

        $this->runApp([
            'viewPath' => dirname(__DIR__, 2) . '/views',
            'debug' => true,
            'middlewares' => [\Oikaze\Web\SessionMiddleware::class],
            'components' => [
                \Oikaze\Db\Connection::class => $db,
                \Oikaze\Web\UrlResolver::class => [
                    'class' => \Oikaze\Web\UrlResolver::class,
                    'controllerNamespace' => 'Oikaze\\Tests\\Support\\Controllers',
                ],
            ],
        ], 'Oikaze\\Tests\\Support\\Controllers');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        \Oikaze\Db\ActiveRecord::setDb(new Connection(['dsn' => 'sqlite::memory:']));
    }

    public function testToolbarInjectedIntoHtmlOnlyWhenDebug(): void
    {
        $html = $this->get('/profile');
        $body = (string) $html->getBody();

        $this->assertStatus($html, 200);
        $this->assertSee($html, 'id="oikaze-debug-toolbar"');
        $this->assertSee($html, 'ProfileController::index');     // route panel
        $this->assertSee($html, 'queries /');                 // sql panel
    }

    public function testDisabledWhenNotDebug(): void
    {
        $this->runApp([
            'viewPath' => dirname(__DIR__, 2) . '/views',
            'debug' => false,
            'middlewares' => [\Oikaze\Web\SessionMiddleware::class],
            'components' => [
                \Oikaze\Web\UrlResolver::class => [
                    'class' => \Oikaze\Web\UrlResolver::class,
                    'controllerNamespace' => 'Oikaze\\Tests\\Support\\Controllers',
                ],
            ],
        ], 'Oikaze\\Tests\\Support\\Controllers');

        $html = $this->get('/site/index');
        $this->assertStatus($html, 200);
        // (string) $html->getBody() must NOT include the toolbar
        self::assertStringNotContainsString('oikaze-debug-toolbar', (string) $html->getBody());
    }

    public function testJsonResponseGetsHeadersOnly(): void
    {
        $json = $this->get('/site/info');
        $this->assertStatus($json, 200);
        self::assertStringNotContainsString('oikaze-debug-toolbar', (string) $json->getBody());
        self::assertNotSame('', $json->getHeaderLine('X-Debug-Route'));
        self::assertStringContainsString('queries', $json->getHeaderLine('X-Debug-Sql'));
    }

    public function testSqlCountMatchesConnectionStats(): void
    {
        $this->connection->resetQueryStats();
        $html = $this->get('/profile');
        $body = (string) $html->getBody();
        $this->assertStatus($html, 200);

        $queries = $this->connection->getQueryCount();
        self::assertGreaterThan(0, $queries);
        $toolbarCount = 0;
        if (preg_match('/(\d+) queries \//', $body, $m)) {
            $toolbarCount = (int) $m[1];
        }
        self::assertSame($queries, $toolbarCount, 'toolbar SQL count must match Connection::getQueryCount()');
        self::assertStringContainsString('ProfileController::index', $body);
    }

    public function testDirectMiddlewareOnJson(): void
    {
        $app = $this->app;
        self::assertNotNull($app);
        self::assertNotNull($app->debugToolbar);
        $next = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response(200, ['Content-Type' => 'application/json'], '{"ok":true}');
            }
        };
        $response = $app->debugToolbar->process(new ServerRequest('GET', '/x'), $next);
        self::assertSame(200, $response->getStatusCode());
        self::assertNotSame('', $response->getHeaderLine('X-Debug-Memory'));
    }
}
