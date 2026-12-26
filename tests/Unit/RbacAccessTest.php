<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\Rbac\DbAuthManager;
use Oikaze\Auth\Rbac\InMemoryAuthManager;
use Oikaze\Auth\User;
use Oikaze\Base\HttpException;
use Oikaze\Base\InvalidConfigException;
use Oikaze\Console\RbacGrantCommand;
use Oikaze\Console\RbacInitCommand;
use Oikaze\Db\Connection;
use Oikaze\Events\EventDispatcher;
use Oikaze\Soyokaze\UiAccess;
use Oikaze\Support\Env;
use Oikaze\Web\AccessControl;
use Oikaze\Web\UrlResolver;
use Oikaze\Web\Application;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Session\ArraySession;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M20: RBAC managers, User::can() integration, AccessControl middleware,
 * UiAccess RBAC integration and rbac/init command.
 */
final class RbacAccessTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m20-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        \putenv('OIKAZE_ENABLE_UI');
        \putenv('OIKAZE_DEBUG');
        unset(
            $_ENV['OIKAZE_ENABLE_UI'], $_SERVER['OIKAZE_ENABLE_UI'],
            $_ENV['OIKAZE_DEBUG'], $_SERVER['OIKAZE_DEBUG'],
        );
        Env::reset();
        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
            }
            @rmdir($this->tmpDir);
        }
    }

    private function identity(int $id): IdentityInterface
    {
        return new class ($id) implements IdentityInterface {
            public function __construct(private readonly int $id)
            {
            }

            public static function findIdentity(int|string $id): ?static
            {
                return null;
            }

            public static function findIdentityByToken(string $token, ?string $type = null): ?static
            {
                return null;
            }

            public function getId(): int|string
            {
                return $this->id;
            }

            public function getAuthKey(): ?string
            {
                return 'auth-key';
            }

            public function validateAuthKey(string $authKey): bool
            {
                return $authKey === 'auth-key';
            }
        };
    }

    private function userWithId(?InMemoryAuthManager $rbac, ?int $id): User
    {
        $user = new User(new ArraySession(), '', null, $rbac);
        if ($id !== null) {
            $user->login($this->identity($id));
        }

        return $user;
    }

    private function terminal(): object
    {
        return new class implements RequestHandlerInterface {
            public int $calls = 0;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->calls++;

                return new Response(200, [], 'ok');
            }
        };
    }

    private function rbacFixture(): InMemoryAuthManager
    {
        $rbac = new InMemoryAuthManager();
        $rbac->addRole('admin');
        $rbac->addRole('editor');
        $rbac->addRole('user');
        $rbac->addPermission('post.edit');
        $rbac->addPermission('post.delete');
        $rbac->addPermission('user.manage');
        $rbac->addChild('editor', 'post.edit');
        $rbac->addChild('admin', 'editor');
        $rbac->addChild('admin', 'user.manage');
        $rbac->addChild('user', 'post.edit');
        $rbac->assign('admin', 1);
        $rbac->assign('user', 2);

        return $rbac;
    }

    // ---- InMemoryAuthManager ------------------------------------------------

    public function testInMemoryRbacRolesPermissionsHierarchyAndRevoke(): void
    {
        $rbac = new InMemoryAuthManager();
        $rbac->addRole('admin');
        $rbac->addRole('editor');
        $rbac->addPermission('post.edit');
        $rbac->addPermission('post.delete');
        $rbac->addPermission('user.manage');

        self::assertTrue($rbac->hasRole('admin'));
        self::assertFalse($rbac->hasRole('post.edit'));
        self::assertTrue($rbac->hasPermission('post.edit'));
        self::assertFalse($rbac->hasPermission('admin'));

        $rbac->addChild('editor', 'post.edit');
        $rbac->addChild('admin', 'editor');
        $rbac->addChild('admin', 'user.manage');
        $rbac->assign('admin', 5);

        self::assertTrue($rbac->can(5, 'post.edit'));
        self::assertTrue($rbac->can(5, 'user.manage'));
        self::assertFalse($rbac->can(5, 'post.delete'));
        self::assertEqualsCanonicalizing(['admin', 'editor'], $rbac->getRolesByUser(5));
        self::assertEqualsCanonicalizing(['post.edit', 'user.manage'], $rbac->getPermissionsByUser(5));

        // duplicate child/assignment are idempotent
        $rbac->addChild('editor', 'post.edit');
        $rbac->assign('admin', 5);
        self::assertEqualsCanonicalizing(['post.edit', 'user.manage'], $rbac->getPermissionsByUser(5));

        $rbac->revoke('admin', 5);
        self::assertFalse($rbac->can(5, 'post.edit'));
        self::assertSame([], $rbac->getRolesByUser(5));

        // removeChild / removeRole cleanup
        $rbac->assign('editor', 6);
        self::assertTrue($rbac->can(6, 'post.edit'));
        $rbac->removeChild('editor', 'post.edit');
        self::assertFalse($rbac->can(6, 'post.edit'));
        $rbac->removeRole('editor');
        self::assertFalse($rbac->hasRole('editor'));
        self::assertSame([], $rbac->getRolesByUser(6));
    }

    public function testInMemoryRbacCycleDetectionAndErrors(): void
    {
        $rbac = new InMemoryAuthManager();
        $rbac->addRole('a');
        $rbac->addRole('b');
        $rbac->addPermission('p');
        $rbac->addChild('a', 'b');
        $rbac->addChild('b', 'p');

        // direct/indirect cycles are rejected
        try {
            $rbac->addChild('b', 'a');
            self::fail('Expected cycle exception');
        } catch (InvalidConfigException $e) {
            self::assertStringContainsString('cycle', $e->getMessage());
        }
        try {
            $rbac->addChild('a', 'a');
            self::fail('Expected self-cycle exception');
        } catch (InvalidConfigException $e) {
            self::assertStringContainsString('cycle', $e->getMessage());
        }

        try {
            $rbac->addChild('a', 'missing');
            self::fail('Expected missing item exception');
        } catch (InvalidConfigException) {
            self::assertTrue(true);
        }
        try {
            $rbac->assign('missing', 1);
            self::fail('Expected missing item exception');
        } catch (InvalidConfigException) {
            self::assertTrue(true);
        }
        try {
            $rbac->addPermission('a'); // exists as role
            self::fail('Expected type conflict exception');
        } catch (InvalidConfigException) {
            self::assertTrue(true);
        }
    }

    public function testGuestRoleIsConsideredForGuestUser(): void
    {
        $rbac = new InMemoryAuthManager();
        $rbac->addRole('guest');
        $rbac->addPermission('site.view');
        $rbac->addChild('guest', 'site.view');

        self::assertTrue($rbac->can('guest', 'site.view'));
        self::assertFalse($rbac->can(5, 'site.view'));
        self::assertSame(['guest'], $rbac->getRolesByUser('guest'));
    }

    // ---- DbAuthManager ------------------------------------------------------

    public function testDbAuthManagerPersistsRolesPermissionsAndHierarchy(): void
    {
        $db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/rbac.sqlite']);
        $created = DbAuthManager::createTables($db);
        self::assertSame(['auth_item', 'auth_item_child', 'auth_assignment'], $created);
        self::assertSame([], DbAuthManager::createTables($db)); // idempotent

        $rbac = new DbAuthManager($db);
        $rbac->addRole('admin');
        $rbac->addRole('editor');
        $rbac->addPermission('post.edit');
        $rbac->addPermission('post.delete');
        $rbac->addChild('editor', 'post.edit');
        $rbac->addChild('admin', 'editor');
        $rbac->assign('admin', 10);
        $rbac->assign('editor', 11);

        // a new manager instance reads the same DB state
        $rbac2 = new DbAuthManager($db);
        self::assertTrue($rbac2->hasRole('admin'));
        self::assertTrue($rbac2->hasPermission('post.edit'));
        self::assertFalse($rbac2->hasPermission('admin'));
        self::assertTrue($rbac2->can(10, 'post.edit'));
        self::assertFalse($rbac2->can(10, 'post.delete'));
        self::assertTrue($rbac2->can(11, 'post.edit'));
        self::assertEqualsCanonicalizing(['admin', 'editor'], $rbac2->getRolesByUser(10));
        self::assertSame(['post.edit'], $rbac2->getPermissionsByUser(10));

        // idempotent assign/child and addRole update
        $rbac2->assign('admin', 10);
        $rbac2->addChild('editor', 'post.edit');
        $rbac2->addRole('admin', 'Administrator');
        self::assertSame(['post.edit'], $rbac2->getPermissionsByUser(10));

        $rbac2->revoke('admin', 10);
        self::assertFalse($rbac2->can(10, 'post.edit'));
        $rbac2->removeChild('editor', 'post.edit');
        self::assertFalse($rbac2->can(11, 'post.edit'));

        $rbac2->removeRole('editor');
        self::assertFalse($rbac2->hasRole('editor'));
        self::assertSame([], $rbac2->getRolesByUser(11));

        // cycle detection
        $rbac2->addRole('a');
        $rbac2->addRole('b');
        $rbac2->addChild('a', 'b');
        $this->expectException(InvalidConfigException::class);
        $rbac2->addChild('b', 'a');
    }

    public function testDbAuthManagerGuestAndValidation(): void
    {
        $db = new Connection(['dsn' => 'sqlite:' . $this->tmpDir . '/rbac2.sqlite']);
        DbAuthManager::createTables($db);
        $rbac = new DbAuthManager($db);

        $rbac->addRole('guest');
        $rbac->addPermission('site.view');
        $rbac->addChild('guest', 'site.view');
        self::assertTrue($rbac->can('guest', 'site.view'));
        self::assertFalse($rbac->can(1, 'site.view'));

        try {
            $rbac->assign('missing', 1);
            self::fail('Expected missing item exception');
        } catch (InvalidConfigException) {
            self::assertTrue(true);
        }

        $rbac->addPermission('p2');
        $this->expectException(InvalidConfigException::class);
        $rbac->addRole('p2'); // type conflict
    }

    // ---- User::can() --------------------------------------------------------

    public function testUserCanWithoutAuthManagerFailsClosed(): void
    {
        // RBAC 未設定時はフェイルクローズ(監査修正): can/hasRole が全許可に
        // なって「AuthManager 登録忘れ = 無防護」を防ぐため false を返す
        $user = new User(new ArraySession());
        self::assertFalse($user->can('anything'));
        self::assertFalse($user->can('soyokaze'));
        self::assertFalse($user->hasRole('admin'));
        self::assertSame([], $user->getRoles());
    }

    public function testUserCanWithAuthManagerForLoggedInAndGuest(): void
    {
        $rbac = $this->rbacFixture();
        $rbac->addRole('guest');
        $rbac->addPermission('site.view');
        $rbac->addChild('guest', 'site.view');

        $admin = $this->userWithId($rbac, 1);
        self::assertTrue($admin->can('post.edit'));
        self::assertFalse($admin->can('post.delete'));
        self::assertTrue($admin->hasRole('admin'));
        self::assertTrue($admin->hasRole('editor')); // inherited child role
        self::assertSame($rbac, $admin->getAuthManager());

        $normal = $this->userWithId($rbac, 2);
        self::assertTrue($normal->can('post.edit'));
        self::assertFalse($normal->can('user.manage'));

        $guest = $this->userWithId($rbac, null);
        self::assertTrue($guest->can('site.view'));
        self::assertFalse($guest->can('post.edit'));

        // revoke removes access immediately
        $rbac->revoke('user', 2);
        self::assertFalse($normal->can('post.edit'));
    }

    public function testApplicationContainerInjectsAuthManagerIntoUser(): void
    {
        $rbac = $this->rbacFixture();
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'components' => [
                    \Oikaze\Auth\Rbac\AuthManager::class => $rbac,
                    User::class => ['class' => User::class, 'identityClass' => 'App\\models\\User'],
                ],
            ],
        );

        $user = $app->container->get(User::class);
        self::assertInstanceOf(User::class, $user);
        self::assertSame($rbac, $user->getAuthManager());
    }

    // ---- AccessControl ------------------------------------------------------

    private function runAccess(AccessControl $middleware, string $method, string $path, ?ServerRequestInterface $request = null): ResponseInterface
    {
        $request ??= RequestFactory::create($method, $path);

        return $middleware->process($request, $this->terminal());
    }

    /** 監査修正: REST コントローラの動詞解決と AccessControl のアクション判定が一致すること */
    public function testAccessControlResolvesRestActionViaUrlResolver(): void
    {
        $resolver = new UrlResolver(controllerNamespace: 'Oikaze\\Tests\\Support\\Controllers\\api');
        $normal = $this->userWithId($this->rbacFixture(), 2); // admin ではない認証済みユーザー

        $rules = [
            ['allow' => true, 'actions' => ['index', 'view'], 'roles' => ['@']],
            ['allow' => true, 'actions' => ['delete'], 'roles' => ['admin']],
        ];
        $middleware = new AccessControl(rules: $rules, user: $normal, urlResolver: $resolver);

        // DELETE /items/5 は action=delete。旧実装は URL から index と解決し
        // rule1(@)に一致させて無認可削除を通していた(監査 High)
        try {
            $this->runAccess(
                $middleware,
                'DELETE',
                '/items/5',
                RequestFactory::create('DELETE', '/items/5'),
            );
            self::fail('Expected 403: a non-admin must not pass the delete rule');
        } catch (\Oikaze\Base\HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // GET /items (action=index) は rule1 で認可 → 200
        $ok = $this->runAccess($middleware, 'GET', '/items');
        self::assertSame(200, $ok->getStatusCode());
    }

    /** 監査修正: 空ルールはフェイルクローズ(全拒否) */
    public function testAccessControlEmptyRulesDenyAll(): void
    {
        $admin = $this->userWithId($this->rbacFixture(), 1);
        $middleware = new AccessControl(rules: [], user: $admin);
        $this->expectException(\Oikaze\Base\HttpException::class);
        $this->runAccess($middleware, 'GET', '/post/edit');
    }

    /** 監査修正: actions 等の文字列指定は設定ミスとして例外にする(全アクション許可を防ぐ) */
    public function testAccessControlRejectsScalarRuleKeys(): void
    {
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        new AccessControl(rules: [['allow' => true, 'actions' => 'admin', 'roles' => ['?']]]);
    }

    public function testAccessControlRolesAndDenyBehaviour(): void
    {
        $rbac = $this->rbacFixture();
        $admin = $this->userWithId($rbac, 1);
        $normal = $this->userWithId($rbac, 2);

        $rules = [['allow' => true, 'roles' => ['admin'], 'actions' => ['edit']]];
        $adminMw = new AccessControl(rules: $rules, user: $admin);
        self::assertSame(200, $this->runAccess($adminMw, 'GET', '/post/edit')->getStatusCode());

        $normalMw = new AccessControl(rules: $rules, user: $normal);
        try {
            $this->runAccess($normalMw, 'GET', '/post/edit');
            self::fail('Expected HttpException 403');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // guest with loginUrl → 302; without loginUrl → guestStatusCode (401)
        $guest = $this->userWithId($rbac, null);
        $guestRedirect = new AccessControl(rules: $rules, loginUrl: '/login', user: $guest);
        $response = $this->runAccess($guestRedirect, 'GET', '/post/edit');
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));

        $guest401 = new AccessControl(rules: $rules, guestStatusCode: 401, user: $guest);
        try {
            $this->runAccess($guest401, 'GET', '/post/edit');
            self::fail('Expected HttpException 401');
        } catch (HttpException $e) {
            self::assertSame(401, $e->statusCode);
        }
    }

    public function testAccessControlPermissionsAndRoleTokens(): void
    {
        $rbac = $this->rbacFixture();
        $admin = $this->userWithId($rbac, 1);
        $normal = $this->userWithId($rbac, 2);
        $guest = $this->userWithId($rbac, null);

        $permRules = [['allow' => true, 'permissions' => ['post.edit']]];
        self::assertSame(200, $this->runAccess(new AccessControl(rules: $permRules, user: $admin), 'GET', '/post/edit')->getStatusCode());
        self::assertSame(200, $this->runAccess(new AccessControl(rules: $permRules, user: $normal), 'GET', '/post/edit')->getStatusCode());
        try {
            $this->runAccess(new AccessControl(rules: $permRules, user: $guest), 'GET', '/post/edit');
            self::fail('Guest should be denied for post.edit');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // '?' guest token / '@' authenticated token
        $guestAllow = [['allow' => true, 'roles' => ['?']]];
        self::assertSame(200, $this->runAccess(new AccessControl(rules: $guestAllow, user: $guest), 'GET', '/site/about')->getStatusCode());
        try {
            $this->runAccess(new AccessControl(rules: $guestAllow, user: $admin), 'GET', '/site/about');
            self::fail('Authenticated user should not match guest role');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        $authAllow = [['allow' => true, 'roles' => ['@']]];
        self::assertSame(200, $this->runAccess(new AccessControl(rules: $authAllow, user: $admin), 'GET', '/site/about')->getStatusCode());
        try {
            $this->runAccess(new AccessControl(rules: $authAllow, user: $guest), 'GET', '/site/about');
            self::fail('Guest should not match authenticated role');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }
    }

    public function testAccessControlRuleOrderVerbsOnlyExceptIpsCallbackAndDenyCallback(): void
    {
        $normal = $this->userWithId($this->rbacFixture(), 2);

        // deny rule first, then allow all
        $rules = [
            ['allow' => false, 'actions' => ['delete']],
            ['allow' => true],
        ];
        $mw = new AccessControl(rules: $rules, user: $normal);
        self::assertSame(200, $this->runAccess($mw, 'GET', '/post/edit')->getStatusCode());
        try {
            $this->runAccess($mw, 'POST', '/post/delete');
            self::fail('Expected denied delete');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // verbs
        $verbMw = new AccessControl(rules: [['allow' => true, 'verbs' => ['GET'], 'actions' => ['edit']]], user: $normal);
        self::assertSame(200, $this->runAccess($verbMw, 'GET', '/post/edit')->getStatusCode());
        try {
            $this->runAccess($verbMw, 'POST', '/post/edit');
            self::fail('POST should be denied');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // only / except
        $onlyMw = new AccessControl(rules: [['allow' => false]], only: ['delete'], user: $normal);
        self::assertSame(200, $this->runAccess($onlyMw, 'GET', '/post/edit')->getStatusCode());
        try {
            $this->runAccess($onlyMw, 'GET', '/post/delete');
            self::fail('delete should be denied');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }
        $exceptMw = new AccessControl(rules: [['allow' => false]], except: ['delete'], user: $normal);
        self::assertSame(200, $this->runAccess($exceptMw, 'GET', '/post/delete')->getStatusCode());

        // ips (server params)
        $ipRequest = static function (string $ip): ServerRequestInterface {
            return new ServerRequest('GET', '/post/edit', [], null, '1.1', ['REMOTE_ADDR' => $ip]);
        };
        $ipMw = new AccessControl(rules: [['allow' => true, 'ips' => ['192.168.1.0/24']]], user: $normal);
        self::assertSame(200, $this->runAccess($ipMw, 'GET', '/post/edit', $ipRequest('192.168.1.10'))->getStatusCode());
        try {
            $this->runAccess($ipMw, 'GET', '/post/edit', $ipRequest('10.0.0.5'));
            self::fail('IP outside subnet should be denied');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // matchCallback
        $cbMw = new AccessControl(rules: [[
            'allow' => true,
            'matchCallback' => static fn (ServerRequestInterface $r, string $action): bool => $action === 'edit',
        ]], user: $normal);
        self::assertSame(200, $this->runAccess($cbMw, 'GET', '/post/edit')->getStatusCode());
        try {
            $this->runAccess($cbMw, 'GET', '/post/view');
            self::fail('callback should deny view');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // denyCallback custom response
        $denyMw = new AccessControl(
            rules: [['allow' => false]],
            denyCallback: static fn (ServerRequestInterface $r): ResponseInterface => new Response(418, [], 'teapot'),
            user: $normal,
        );
        $response = $this->runAccess($denyMw, 'GET', '/post/edit');
        self::assertSame(418, $response->getStatusCode());
        self::assertSame('teapot', (string) $response->getBody());

        // action from request attribute
        $attrMw = new AccessControl(rules: [['allow' => true, 'actions' => ['custom']]], user: $normal);
        $attrRequest = RequestFactory::create('GET', '/whatever')->withAttribute('action', 'custom');
        self::assertSame(200, $this->runAccess($attrMw, 'GET', '/whatever', $attrRequest)->getStatusCode());
    }

    public function testAccessControlWorksInApplicationPipelineWithRequestUser(): void
    {
        $rbac = $this->rbacFixture();
        // request attribute user (as set by SessionMiddleware)
        $admin = $this->userWithId($rbac, 1);
        $normal = $this->userWithId($rbac, 2);

        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'middlewares' => [
                    ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['admin']]], 'only' => ['about']],
                ],
            ],
        );

        // No user attribute → guest denied
        $guestResponse = $app->handle(RequestFactory::create('GET', '/site/about'));
        self::assertSame(403, $guestResponse->getStatusCode());

        // user attribute injected by an outer middleware in this test
        $appWithUser = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'middlewares' => [
                    static fn (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface => $handler->handle($request->withAttribute('user', $admin)),
                    ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['admin']]], 'only' => ['about']],
                ],
            ],
        );
        $ok = $appWithUser->handle(RequestFactory::create('GET', '/site/about'));
        self::assertSame(200, $ok->getStatusCode());

        $appWithNormal = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'middlewares' => [
                    static fn (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface => $handler->handle($request->withAttribute('user', $normal)),
                    ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['admin']]], 'only' => ['about']],
                ],
            ],
        );
        $denied = $appWithNormal->handle(RequestFactory::create('GET', '/site/about'));
        self::assertSame(403, $denied->getStatusCode());
    }

    // ---- UiAccess integration / CLI ----------------------------------------

    /**
     * M81: UiAccess は /soyokaze 配下のみをガードする。他のパスは UI 無効でも素通し。
     */
    public function testUiAccessIgnoresNonSoyokazePaths(): void
    {
        Env::reset();

        $middleware = new UiAccess();
        $handler = $this->terminal();

        // UI 無効でも、Soyokaze UI 以外のパスは素通し(home ページが壊れない)
        $middleware->process(
            RequestFactory::create('GET', '/'),
            $handler,
        );
        self::assertSame(1, $handler->calls);

        $middleware->process(
            RequestFactory::create('GET', '/site/index'),
            $handler,
        );
        self::assertSame(2, $handler->calls);

        $middleware->process(
            RequestFactory::create('GET', '/index.php?r=site/index'),
            $handler,
        );
        self::assertSame(3, $handler->calls);

        // /soyokaze 配下は UI 無効なら 403(従来どおり)
        try {
            $middleware->process(
                RequestFactory::create('GET', '/soyokaze'),
                $handler,
            );
            self::fail('Expected 403 while UI is disabled');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // /soyokaze/form/crud も 403 の対象
        try {
            $middleware->process(
                RequestFactory::create('GET', '/soyokaze/form/crud'),
                $handler,
            );
            self::fail('Expected 403 for /soyokaze subpaths while UI is disabled');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }
    }

    public function testUiAccessHonoursUserCanSoyokazeWhenRbacConfigured(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        $_ENV['OIKAZE_ENABLE_UI'] = 'true';
        $_ENV['OIKAZE_DEBUG'] = 'true';

        $rbac = new InMemoryAuthManager();
        $rbac->addRole('operator');
        $rbac->addPermission('soyokaze');
        $rbac->addChild('operator', 'soyokaze');
        $rbac->assign('operator', 3);

        $allowed = $this->userWithId($rbac, 3);
        $denied = $this->userWithId($rbac, 4);

        $middleware = new UiAccess();

        $ok = $middleware->process(
            RequestFactory::create('GET', '/soyokaze')->withAttribute('user', $allowed),
            $this->terminal(),
        );
        self::assertSame(200, $ok->getStatusCode());

        try {
            $middleware->process(
                RequestFactory::create('GET', '/soyokaze')->withAttribute('user', $denied),
                $this->terminal(),
            );
            self::fail('Expected 403 for missing soyokaze permission');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }

        // RBAC not configured: can() fails closed now (no silent pass-through)
        $legacyUser = $this->userWithId(null, 99);
        try {
            $middleware->process(
                RequestFactory::create('GET', '/soyokaze')->withAttribute('user', $legacyUser),
                $this->terminal(),
            );
            self::fail('Expected 403 when RBAC is not configured');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode);
        }
    }

    public function testRbacInitCommandCreatesTables(): void
    {
        $dsn = 'sqlite:' . $this->tmpDir . '/cli-rbac.sqlite';
        $config = $this->tmpDir . '/db.php';
        file_put_contents($config, '<?php return ' . var_export(['dsn' => $dsn], true) . ";\n");

        $command = new RbacInitCommand();
        ob_start();
        $exit = $command->run(['--config=' . $config]);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit);
        self::assertStringContainsString('auth_item', $out);
        self::assertStringContainsString('auth_item_child', $out);
        self::assertStringContainsString('auth_assignment', $out);

        $db = new Connection(['dsn' => $dsn]);
        $tables = $db->getSchema()->getTableNames();
        self::assertContains('auth_item', $tables);
        self::assertContains('auth_item_child', $tables);
        self::assertContains('auth_assignment', $tables);

        // second run is a no-op
        ob_start();
        $exit2 = $command->run(['--config=' . $config]);
        $out2 = (string) ob_get_clean();
        self::assertSame(0, $exit2);
        self::assertNotSame($out, $out2);
        self::assertStringContainsString('RBAC', $out2);
    }

    /**
     * M86: `rbac/grant` — ロール/権限を不足分自動作成して guest に付与し、
     * UiAccess の `can('soyokaze')` が通る状態をワンコマンドで作る。
     */
    public function testRbacGrantCommandCreatesRoleItemAndChild(): void
    {
        $dsn = 'sqlite:' . $this->tmpDir . '/grant-rbac.sqlite';
        $config = $this->tmpDir . '/grant-db.php';
        file_put_contents($config, '<?php return ' . var_export(['dsn' => $dsn], true) . ";\n");
        (new RbacInitCommand())->run(['--config=' . $config]);

        $command = new RbacGrantCommand();
        ob_start();
        $exit = $command->run(['soyokaze', '--role=guest', '--config=' . $config]);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);

        $db = new Connection(['dsn' => $dsn]);
        $mgr = new \Oikaze\Auth\Rbac\DbAuthManager($db);
        self::assertTrue($mgr->hasRole('guest'));
        self::assertTrue($mgr->hasPermission('soyokaze'));
        self::assertTrue($mgr->can('guest', 'soyokaze'));

        // 冪等(再実行でもエラーなし)
        ob_start();
        $exit2 = $command->run(['soyokaze', '--role=guest', '--config=' . $config]);
        ob_end_clean();
        self::assertSame(0, $exit2);

        // ユーザー直接付与
        ob_start();
        $exit3 = $command->run(['post.edit', '--user=7', '--config=' . $config]);
        ob_end_clean();
        self::assertSame(0, $exit3);
        self::assertTrue($mgr->can('7', 'post.edit'));
    }

    public function testRbacGrantCommandRejectsUsageErrors(): void
    {
        $command = new RbacGrantCommand();

        foreach ([[], ['soyokaze'], ['soyokaze', '--role=g', '--user=1']] as $args) {
            ob_start();
            $exit = $command->run($args);
            ob_end_clean();
            self::assertSame(2, $exit);
        }
    }
}
