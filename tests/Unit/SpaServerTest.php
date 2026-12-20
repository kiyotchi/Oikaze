<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Auth\User as AuthUser;
use Oikaze\Spa\ManifestResolver;
use Oikaze\Spa\Spa;
use Oikaze\Spa\SpaFallbackMiddleware;
use Oikaze\Tests\Support\ArrayLogger;
use Oikaze\Web\Session\ArraySession;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M32: SPA server foundation — shell rendering, boot payload, fallback
 * rules, manifest/devServer asset tags.
 */
final class SpaServerTest extends TestCase
{
    protected function tearDown(): void
    {
        \Oikaze\Base\I18N::reset();
    }

    private function request(
        string $method = 'GET',
        string $path = '/items/1',
        array $headers = ['Accept' => 'text/html'],
        array $attributes = [],
    ): ServerRequest {
        $request = new ServerRequest($method, $path, $headers);
        foreach ($attributes as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        return $request;
    }

    private function shellSpa(array $config = []): Spa
    {
        return new Spa($config + ['title' => 'Test SPA']);
    }

    private function handler(int $status = 200, bool $throwNotFound = false): RequestHandlerInterface
    {
        return new class ($status, $throwNotFound) implements RequestHandlerInterface {
            public function __construct(
                private readonly int $status,
                private readonly bool $throwNotFound,
            ) {
            }

            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                if ($this->throwNotFound) {
                    throw new \Oikaze\Base\NotFoundException('not found');
                }

                return new \Nyholm\Psr7\Response($this->status, [], 'upstream');
            }
        };
    }

    // ---- shell & boot -----------------------------------------------------------

    public function testShellContainsBootAndMount(): void
    {
        $spa = $this->shellSpa();
        $session = new ArraySession();
        $session->setFlash('success', '保存しました');
        $request = $this->request(attributes: [
            'csrf_token' => 'token-abc',
            'session' => $session,
        ]);

        $response = $spa->render($request, ['itemId' => 1]);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html; charset=UTF-8', (string) $response->getHeaderLine('Content-Type'));
        self::assertSame('no-cache', $response->getHeaderLine('Cache-Control'));

        $html = (string) $response->getBody();
        self::assertStringContainsString('<div id="oikaze-app"></div>', $html);
        self::assertStringContainsString('<script type="application/json" id="oikaze-boot">', $html);
        self::assertStringContainsString('<title>Test SPA</title>', $html);

        $boot = $spa->boot($request, ['itemId' => 1]);
        self::assertSame('/items/1', $boot['url']);
        self::assertSame('items/1', $boot['route']);
        self::assertSame('ja', $boot['locale']);
        self::assertSame('token-abc', $boot['csrf']['token']);
        self::assertSame('_csrf', $boot['csrf']['param']);
        self::assertSame('X-CSRF-Token', $boot['csrf']['header']);
        self::assertSame(['success' => '保存しました'], $boot['flash']);
        self::assertSame(['itemId' => 1], $boot['initialData']);
        self::assertSame(['/api'], $boot['config']['apiPrefixes']);
    }

    public function testBootExposesLoggedInUserOnly(): void
    {
        $session = new ArraySession();
        $user = new AuthUser($session, \Oikaze\Tests\Support\Models\VerificationUser::class);
        $request = $this->request(path: '/items/1', attributes: ['user' => $user]);

        // guest → null user
        self::assertNull($this->shellSpa()->boot($request)['user']);

        $identity = $this->makeUser();
        $user->login($identity);

        // the default attribute list is intentionally narrow
        $boot = $this->shellSpa()->boot($this->request(path: '/items/1', attributes: ['user' => $user]));
        self::assertSame(['id' => $identity->id, 'name' => 'Taro'], $boot['user']);

        // apps may widen it explicitly (their responsibility)
        $wide = $this->shellSpa(['userAttributes' => ['id', 'email']]);
        self::assertSame(['id' => $identity->id, 'email' => 'spa@example.com'], $wide->boot($this->request(path: '/items/1', attributes: ['user' => $user]))['user']);
    }

    private function makeUser(): \Oikaze\Tests\Support\Models\VerificationUser
    {
        $db = new \Oikaze\Db\Connection(['dsn' => 'sqlite:' . sys_get_temp_dir()
            . '/oikaze-m32-' . bin2hex(random_bytes(4)) . '.sqlite']);
        (new \Oikaze\Db\Migrator($db, __DIR__ . '/../migrations/'))->up();
        \Oikaze\Tests\Support\Models\VerificationUser::setDb($db);
        $user = new \Oikaze\Tests\Support\Models\VerificationUser();
        $user->name = 'Taro';
        $user->email = 'spa@example.com';
        $user->password_hash = 'x';
        $user->status = 1;
        $user->auth_key = 'k';
        $user->insert();

        return $user;
    }

    // ---- fallback rules -----------------------------------------------------------

    public function testFallbackOnlyForNotFoundHtmlGet(): void
    {
        $spa = $this->shellSpa(['apiPrefixes' => ['/api'], 'ignorePaths' => ['/soyokaze']]);
        $middleware = new SpaFallbackMiddleware($spa);

        // deep link → shell with boot JSON
        $shell = $middleware->process($this->request(), $this->handler(0, throwNotFound: true));
        self::assertSame(200, $shell->getStatusCode());
        self::assertStringContainsString('id="oikaze-boot"', (string) $shell->getBody());

        // existing response wins
        $existing = $middleware->process($this->request('GET', '/site/index'), $this->handler(200));
        self::assertSame(200, $existing->getStatusCode());
        self::assertSame('upstream', (string) $existing->getBody());

        // API 404, non-GET, asset path: untouched — the NotFound reaches the
        // ErrorHandler through the pipeline (unit test: a plain 404 passes through)
        $api = $middleware->process($this->request('GET', '/api/missing'), $this->handler(404));
        self::assertSame(404, $api->getStatusCode());

        $post = $middleware->process($this->request('POST', '/items'), $this->handler(404));
        self::assertSame(404, $post->getStatusCode());

        $asset = $middleware->process($this->request('GET', '/assets/app.js'), $this->handler(404));
        self::assertSame(404, $asset->getStatusCode());

        // JSON-only Accept is not answered with a shell (NotFound propagates)
        try {
            $middleware->process(
                $this->request(path: '/', headers: ['Accept' => 'application/json']),
                $this->handler(0, throwNotFound: true),
            );
            self::fail('NotFound must propagate for JSON-only requests.');
        } catch (\Oikaze\Base\NotFoundException) {
            self::assertTrue(true);
        }

        // */* counts as HTML-accepting
        $any = $middleware->process(
            $this->request(path: '/', headers: ['Accept' => 'text/html,application/xhtml+xml,*/*']),
            $this->handler(0, throwNotFound: true),
        );
        self::assertSame(200, $any->getStatusCode());

        // ignorePaths keeps the controller's 404
        $ignored = $middleware->process($this->request('GET', '/soyokaze/missing'), $this->handler(404));
        self::assertSame(404, $ignored->getStatusCode());

        // HEAD falls back too (allowHead), and can be disabled
        $head = $middleware->process($this->request('HEAD', '/items/1'), $this->handler(0, throwNotFound: true));
        self::assertSame(200, $head->getStatusCode());
        $strict = new SpaFallbackMiddleware($spa, allowHead: false);
        self::assertSame(404, $strict->process($this->request('HEAD', '/items/1'), $this->handler(404))->getStatusCode());
    }

    // ---- XSS ---------------------------------------------------------------------

    public function testBootJsonIsScriptSafe(): void
    {
        $spa = $this->shellSpa();
        $evil = '</script><script>alert(1)</script>';
        $response = $spa->render($this->request(), ['note' => $evil]);
        $html = (string) $response->getBody();

        // the payload never terminates the JSON script block
        self::assertDoesNotMatchRegularExpression('/<script>alert\(1\)<\/script>/', $html);
        self::assertStringContainsString('\u003C', $html);
        $boot = $spa->boot($this->request(), ['note' => $evil]);
        self::assertSame($evil, $boot['initialData']['note']); // value preserved for JSON.parse
    }

    // ---- assets --------------------------------------------------------------------

    public function testManifestOikazeFormat(): void
    {
        $logger = new ArrayLogger();
        $manifestPath = sys_get_temp_dir() . '/oikaze-m32-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($manifestPath, (string) json_encode([
            'scripts' => ['assets/app-abc.js'],
            'styles' => ['assets/app.css'],
            'preload' => ['assets/chunk1.js'],
        ]));
        $spa = $this->shellSpa(['manifest' => $manifestPath]);

        $assets = $spa->assets();
        self::assertSame(['assets/app.css'], $assets['styles']);
        self::assertSame(['assets/app-abc.js'], $assets['scripts']);

        $html = (string) $spa->render($this->request())->getBody();
        self::assertStringContainsString('<link rel="stylesheet" href="assets/app.css">', $html);
        self::assertStringContainsString('<link rel="modulepreload" href="assets/chunk1.js">', $html);
        self::assertStringContainsString('<script type="module" src="assets/app-abc.js"></script>', $html);

        // missing manifest → empty assets + warning, shell still 200
        @unlink($manifestPath);
        $missing = $this->shellSpa(['manifest' => $manifestPath]);
        $missing->logger = $logger;
        self::assertSame(['styles' => [], 'scripts' => [], 'runtime' => []], $missing->assets());
        self::assertSame(200, $missing->render($this->request())->getStatusCode());
        self::assertTrue((bool) array_filter($logger->entries, static fn (array $e): bool => $e[1] !== '' && str_contains($e[1], 'manifest')));
    }

    public function testManifestViteFormatWithImports(): void
    {
        $manifestPath = sys_get_temp_dir() . '/oikaze-m32-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($manifestPath, (string) json_encode([
            'resources/js/app.js' => [
                'file' => 'assets/app-abc.js',
                'css' => ['assets/app.css'],
                'imports' => ['resources/js/shared.js'],
            ],
            'resources/js/shared.js' => [
                'file' => 'assets/shared-111.js',
                'css' => ['assets/shared.css'],
            ],
            'resources/js/unlinked.js' => [
                'file' => 'assets/unused-999.js',
            ],
        ]));
        $spa = $this->shellSpa(['manifest' => $manifestPath, 'manifestFormat' => 'vite']);

        $assets = $spa->assets();
        self::assertSame(['assets/shared.css', 'assets/app.css'], $assets['styles']); // imports first
        self::assertSame(['assets/shared-111.js', 'assets/app-abc.js'], $assets['scripts']); // deduped, graph order

        $html = (string) $spa->render($this->request())->getBody();
        self::assertStringNotContainsString('unused-999', $html);
        @unlink($manifestPath);
    }

    public function testDevServerTags(): void
    {
        $spa = $this->shellSpa(['devServer' => 'http://localhost:5173']);
        $html = (string) $spa->render($this->request())->getBody();

        self::assertStringContainsString('<script type="module" src="http://localhost:5173/@vite/client"></script>', $html);
        self::assertStringContainsString('<script type="module" src="http://localhost:5173/resources/js/app.js"></script>', $html);
    }

    public function testCspNonceOnTags(): void
    {
        $logger = new ArrayLogger();
        $manifestPath = sys_get_temp_dir() . '/oikaze-m32-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($manifestPath, (string) json_encode([
            'scripts' => ['assets/app.js'], 'styles' => ['assets/app.css'],
        ]));

        $runtimeBase = sys_get_temp_dir() . '/oikaze-m32-rt-' . bin2hex(random_bytes(4));
        mkdir($runtimeBase . '/js', 0777, true);
        file_put_contents($runtimeBase . '/js/oikaze-spa.js', 'export {};');

        $spa = new Spa(
            ['cspNonce' => 'rAnD0m', 'manifest' => $manifestPath, 'mountId' => 'custom-mount'],
            new \Oikaze\Assets\AssetManager($runtimeBase, '/rt-assets/'),
        );

        $html = (string) $spa->render($this->request())->getBody();
        self::assertStringContainsString('<script type="application/json" id="oikaze-boot" nonce="rAnD0m">', $html);
        self::assertStringContainsString('<link rel="stylesheet" href="assets/app.css" nonce="rAnD0m">', $html);
        self::assertStringContainsString('<div id="custom-mount"></div>', $html);

        @unlink($manifestPath);
        exec('rm -rf ' . escapeshellarg($runtimeBase));
    }

    public function testCustomShellView(): void
    {
        $viewPath = sys_get_temp_dir() . '/oikaze-m32-shell-' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($viewPath, <<<'PHP'
<?php /** @var array $boot @var string $bootJson @var string $mountId @var string $scriptTags */
echo '<div data-boot="' . \Oikaze\Web\Html::encode($boot['route']) . '" id="' . \Oikaze\Web\Html::encode($mountId) . '">' . $scriptTags . '</div>';
PHP);
        $spa = $this->shellSpa(['shellView' => $viewPath]);
        $html = (string) $spa->render($this->request())->getBody();
        self::assertStringContainsString('data-boot="items/1"', $html);
        @unlink($viewPath);
    }

    // ---- Application integration -------------------------------------------------------

    public function testApplicationSpaConfigRegistersFallback(): void
    {
        $tmp = sys_get_temp_dir() . '/oikaze-m32-app-' . bin2hex(random_bytes(4));
        mkdir($tmp);
        $db = new \Oikaze\Db\Connection(['dsn' => 'sqlite:' . $tmp . '.sqlite']);
        \Oikaze\Db\ActiveRecord::setDb($db);

        $app = new \Oikaze\Web\Application(
            controllerNamespace: 'Oikaze\\Tests\\TmpM32\\m' . bin2hex(random_bytes(3)),
            config: [
                'viewPath' => $tmp . '/views',
                'spa' => ['title' => 'Integrated SPA'],
                'middlewares' => [],
                'envPath' => null,
            ],
        );

        self::assertNotNull($app->spa);

        try {
            // GET fallback answers unmatched paths with the shell
            $deepLink = $app->handle(new ServerRequest('GET', '/items/7'));
            self::assertSame(200, $deepLink->getStatusCode());
            $html = (string) $deepLink->getBody();
            self::assertStringContainsString('<title>Integrated SPA</title>', $html);
            self::assertStringContainsString('id="oikaze-boot"', $html);
            self::assertStringContainsString('<div id="oikaze-app"></div>', $html);

            // POST stays untouched (404)
            $post = $app->handle(new ServerRequest('POST', '/items'));
            self::assertSame(404, $post->getStatusCode());
        } finally {
            \Oikaze\Db\ActiveRecord::setDb(new \Oikaze\Db\Connection(['dsn' => 'sqlite::memory:']));
            exec('rm -rf ' . escapeshellarg($tmp) . ' 2>/dev/null');
            @unlink($tmp . '.sqlite');
        }
    }
}
