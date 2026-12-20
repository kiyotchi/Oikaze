<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Web\Application;
use Oikaze\Web\AssetsMiddleware;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M3 acceptance: layout rendering, CRUD flow through the full stack, and
 * asset middleware serving.
 */
final class ViewLayoutCrudTest extends TestCase
{
    private Connection $db;

    private string $publishDir;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m3-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $this->publishDir = sys_get_temp_dir() . '/oikaze-m3-assets-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->publishDir)) {
            foreach ((array) glob($this->publishDir . '/*') as $file) {
                @unlink((string) $file);
            }
            @rmdir($this->publishDir);
        }
    }

    private function app(): Application
    {
        return new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'layout' => 'test',
                'components' => [
                    \Oikaze\Db\Connection::class => $this->db,
                    \Oikaze\Assets\AssetManager::class => [
                        'class' => \Oikaze\Assets\AssetManager::class,
                        'basePath' => $this->publishDir,
                    ],
                ],
                'middlewares' => [
                    ['class' => AssetsMiddleware::class, 'basePath' => $this->publishDir],
                ],
            ],
        );
    }

    private function handle(string $method, string $path, array $bodyParams = [], array $headers = []): \Psr\Http\Message\ResponseInterface
    {
        return $this->app()->handle(
            RequestFactory::create($method, $path, $headers, [], $bodyParams),
        );
    }

    public function testLayoutWrapsView(): void
    {
        $response = $this->handle('GET', '/site/index');

        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringContainsString('LAYOUT-MARKER', $body);
        self::assertStringContainsString('Hello, Oikaze!', $body);
        self::assertStringContainsString('class="wrapped"', $body);
    }

    public function testCrudIndexEmptyAndCreateAndDelete(): void
    {
        // empty index
        $response = $this->handle('GET', '/messages');
        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringContainsString('Messages', $body);
        self::assertStringContainsString('LAYOUT-MARKER', $body); // layout applied to CRUD screen
        self::assertStringNotContainsString('message-item', $body);

        // create (POST)
        $response = $this->handle('POST', '/messages/create', ['author' => 'Taro', 'body' => 'First message']);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/messages', $response->getHeaderLine('Location'));

        $row = $this->db->createQuery()->select('*')->from('messages')->one();
        self::assertSame('Taro', $row['author']);

        // index shows created row
        $body = (string) $this->handle('GET', '/messages')->getBody();
        self::assertStringContainsString('message-item', $body);
        self::assertStringContainsString('Taro', $body);

        // delete
        $response = $this->handle('POST', '/messages/delete/1');
        self::assertSame(302, $response->getStatusCode());
        self::assertNull($this->db->createQuery()->select('*')->from('messages')->one());
    }

    public function testCrudValidationErrorsShown(): void
    {
        $response = $this->handle('POST', '/messages/create', ['author' => '', 'body' => '']);

        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringContainsString('author-error', $body);
        self::assertStringContainsString('入力必須', $body);
        self::assertStringContainsString('body-error', $body);
    }

    public function testAssetsMiddlewareServesPublishedFile(): void
    {
        (new \Oikaze\Assets\AssetManager(basePath: $this->publishDir))->ensure(
            [\Oikaze\Tests\Support\StyleAsset::class],
        );

        $cssUrl = (string) glob($this->publishDir . '/style-*.css')[0];
        $name = basename($cssUrl);

        $response = $this->handle('GET', '/assets/' . $name);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/css; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('immutable', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('body{color:red}', (string) $response->getBody());
    }

    public function testAssetsMiddlewareUnknownFile404(): void
    {
        $response = $this->handle('GET', '/assets/missing.css');
        self::assertSame(404, $response->getStatusCode());
    }
}
