<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * example/static-template（M17 デモアプリ）の機能テスト。
 * 実際のデモ用テンプレート・マイグレーション・コントローラを一時 SQLite で動かす。
 */
final class StaticTemplateDemoAppTest extends TestCase
{
    private string $appDir;

    private string $dbFile;

    private Application $app;

    protected function setUp(): void
    {
        $this->appDir = dirname(__DIR__, 2) . '/example/static-template';
        $this->dbFile = sys_get_temp_dir() . '/oikaze-static-demo-' . bin2hex(random_bytes(4)) . '.sqlite';

        $db = new Connection(['dsn' => 'sqlite:' . $this->dbFile]);
        (new Migrator($db, $this->appDir . '/migrations'))->up();

        if (!class_exists(\StaticTemplateDemo\controllers\SiteController::class, false)) {
            require_once $this->appDir . '/controllers/SiteController.php';
        }

        $this->app = new Application(
            controllerNamespace: 'StaticTemplateDemo\\controllers',
            config: [
                'viewPath' => $this->appDir . '/views',
                'debug' => false,
                'envPath' => false,
                'staticTemplates' => ['publicPath' => $this->appDir . '/public'],
                'components' => [Connection::class => $db],
            ],
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->dbFile);
    }

    private function get(string $path): \Psr\Http\Message\ResponseInterface
    {
        return $this->app->handle(RequestFactory::create('GET', $path, ['Accept' => 'text/html']));
    }

    private function body(string $path, int $expectedStatus = 200): string
    {
        $response = $this->get($path);
        $body = (string) $response->getBody();
        self::assertSame($expectedStatus, $response->getStatusCode(), $path . ': ' . substr($body, 0, 500));

        return $body;
    }

    public function testLandingPageAndControllerPriority(): void
    {
        $landing = $this->body('/');
        self::assertStringContainsString('静的テンプレート テストアプリ', $landing);
        self::assertStringContainsString('href="/customer"', $landing);
        self::assertStringContainsString('href="/orders"', $landing);

        // /site は SiteController が優先、/site.php は静的テンプレート
        $site = $this->body('/site');
        self::assertStringContainsString('静的テンプレート テストアプリ', $site);
        self::assertStringNotContainsString('静的テンプレート: <code>public/site.php</code>', $site);

        $sitePhp = $this->body('/site.php');
        self::assertStringContainsString('静的テンプレート: <code>public/site.php</code>', $sitePhp);

        $info = json_decode($this->body('/site/info'), true);
        self::assertSame('static-template-demo', $info['app'] ?? null);

        $this->body('/order_unknown', 404);
    }

    public function testCustomerPageModelQuerySortPagingAndRelations(): void
    {
        $page = $this->body('/customer');
        self::assertStringContainsString('public/customer.php', $page);
        self::assertStringContainsString('全 24 件中 1〜5 件', $page);
        self::assertStringContainsString('佐藤 太郎', $page);
        self::assertStringContainsString('href="/customer?offset=5"', $page);
        self::assertStringContainsString('href="/customer?sort=name"', $page);
        // リレーション（$model->orders）が描画されている
        self::assertStringContainsString('<summary>', $page);
        self::assertStringContainsString('件 /', $page);

        // .php 付きでも同じページ
        $withExt = $this->body('/customer.php');
        self::assertStringContainsString('全 24 件中 1〜5 件', $withExt);

        // OR + LIKE 検索（city = Osaka の 6 件）
        $orSearch = $this->body('/customer?q=Osaka');
        self::assertStringContainsString('全 6 件中 1〜5 件', $orSearch);

        // 完全一致 + 動的ソート
        $sorted = $this->body('/customer?city=Tokyo&sort=-age');
        self::assertStringContainsString('全 6 件中 1〜5 件', $sorted);
        self::assertStringContainsString('並び順: <code>-age</code>', $sorted);

        // ページング（offset=20 → 21〜24 件目）
        $offset = $this->body('/customer?offset=20');
        self::assertStringContainsString('全 24 件中 21〜24 件', $offset);

        // ホワイトリスト外 sort は無視され、静的 orderBy（id ASC）のまま先頭は id=1
        $fallback = $this->body('/customer?sort=not_allowed');
        self::assertStringContainsString('全 24 件中 1〜5 件', $fallback);
        self::assertMatchesRegularExpression('/<td>1<\/td>\s*<td>佐藤 太郎<\/td>/', $fallback);
    }

    public function testOrdersPageConditionsAndDynamicSort(): void
    {
        $orders = $this->body('/orders');
        self::assertStringContainsString('全 60 件中 1〜10 件', $orders);
        self::assertStringContainsString('注文一覧', $orders);

        $filtered = $this->body('/orders?min_point=300&sort=-point');
        self::assertMatchesRegularExpression('/全 \d+ 件中/', $filtered);
        self::assertStringContainsString('ポイント ▼', $filtered);
        // 300 未満のポイントは表示されない（0pt / 100pt / 200pt を除外）
        self::assertStringNotContainsString('<td>0</td>', $filtered);
    }

    public function testHelloPageWithoutModel(): void
    {
        $hello = $this->body('/hello?name=Oikaze');
        self::assertStringContainsString('Hello, Oikaze!', $hello);
        self::assertStringContainsString('public/hello.php', $hello);

        $default = $this->body('/hello');
        self::assertStringContainsString('Hello, 世界!', $default);
    }
}
