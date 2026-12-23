<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\Inflector;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;
/**
 * Generates model / CRUD / API scaffolding against the sqlite fixture and
 * exercises the produced code end to end.
 */
final class SoyokazeGeneratorsTest extends TestCase
{    private Connection $db;

    private string $tmpDir;

    private string $namespace;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m6-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $hash = 'gen' . bin2hex(random_bytes(4));
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-soyokaze-' . $hash;
        $this->namespace = "Oikaze\\Tests\\Generated\\{$hash}";
    }

    protected function tearDown(): void
    {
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

    private function require(string $relative): string
    {
        require_once $this->tmpDir . '/' . $relative;

        $subNamespace = str_replace('/', '\\', substr($relative, 0, -4));

        return $this->namespace . '\\' . $subNamespace;
    }

    public function testModelGeneratorProducesWorkingModel(): void
    {
        $generator = new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        );

        $file = $generator->generate('users');
        self::assertTrue($file->write());

        $class = $this->require('models/User.php');

        \Oikaze\Db\ActiveRecord::setDb($this->db);
        \call_user_func([$class, 'setdb'], $this->db);

        $model = new $class();
        $model->load(['name' => '生成', 'email' => 'gen@oikaze.dev', 'status' => 1]);
        self::assertTrue($model->validate(), print_r($model->getErrors(), true));
        self::assertTrue($model->save());

        $found = \call_user_func([$class, 'findOne'], 1);
        self::assertNotNull($found);
        self::assertSame('生成', $found?->name);
    }

    public function testCrudGeneratorProducesWorkingStack(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        $modelGenerator = new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        );
        $modelGenerator->generate('messages')->write();

        $crud = new \Oikaze\Soyokaze\CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        $files = $crud->generate($this->require('models/Message.php'));

        foreach ($files as $file) {
            self::assertTrue($file->write());
            if (str_ends_with($file->path, 'Search.php')) {
                require_once $file->path;
            }
        }

        $controllerClass = $this->require('controllers/MessagesController.php');

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
            ],
        );
                $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', '/messages', ['Accept' => 'text/html']),
        );

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        // v2: GridView 出力（検索・ソート・ページャ）を含む
        $body = (string) $response->getBody();
        self::assertStringContainsString('一覧', $body);
    }

    /**
     * 17. GridView CRUD の E2E（検索/ソート/ページング/edit）。
     */
    public function testGeneratedGridSearchSortPagingEdit(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write();
        $messageClass = $this->require('models/Message.php');

        $crud = new \Oikaze\Soyokaze\CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        foreach ($crud->generate($messageClass) as $file) {
            $file->write();
            if (str_ends_with($file->path, 'Search.php')
                || str_ends_with($file->path, 'MessagesController.php')
            ) {
                require_once $file->path;
            }
        }

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
            ],
        );

        $get = static fn (string $path): string => (string) $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', $path),
        )->getBody();

        // 25 件投入（per-page 既定 20 を超える）
        for ($i = 1; $i <= 25; $i++) {
            $row = new $messageClass();
            $row->load(['author' => 'author-' . ($i % 5), 'body' => 'body-' . $i]);
            $row->save();
        }

        // 1) grid 出力: 検索行・ソートヘッダ・ページャ
        $body = $get('/messages');
        self::assertStringContainsString('gridview', $body);
        self::assertStringContainsString('全 25 件', $body);
        self::assertStringContainsString('data-grid="/messages"', $body);
        self::assertStringContainsString('/messages?page=2', $body); // pager href

        // 2) ページング: page=2 に後半の行がある
        $page2 = $get('/messages?page=2');
        // デバッグ不要になったら削る
        self::assertStringContainsString('2 / 2', $page2);

        // 3) 検索: author 完全一致は like で部分一致 → author-1 (5件) のみ
        $searched = $get('/messages?MessageSearch%5Bauthor%5D=author-1');
        self::assertStringContainsString('全 5 件', $searched);

        // 4) ソート: ?sort=author（昇順 の先頭は author-0… はないので author-1）
        $sorted = $get('/messages?sort=author');
        self::assertStringContainsString('sort=-author', $sorted); // リンクが反転済み

        // 5) edit: load → save 差分更新
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('POST', '/messages/edit/1', [], [], ['author' => 'edited', 'body' => 'edited-body']),
        );
        self::assertSame(302, $response->getStatusCode(), $get('/messages/edit/1'));

        $reloaded = $messageClass::findOne(1);
        self::assertSame('edited', $reloaded?->author);
    }

    /**
     * M63: 生成 CRUD がセル編集モーダル(M62)の保存先・trait・editJs を含み、
     * ホワイトリストが columns() の editOnGrid から導出されること。
     */
    public function testGeneratedCrudIncludesGridEditEndpoint(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write();
        $messageClass = $this->require('models/Message.php');

        $crud = new \Oikaze\Soyokaze\CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        $controllerSource = null;
        foreach ($crud->generate($messageClass) as $file) {
            $file->write();
            if (str_ends_with($file->path, 'Search.php')
                || str_ends_with($file->path, 'MessagesController.php')
            ) {
                if (str_ends_with($file->path, 'MessagesController.php')) {
                    $controllerSource = (string) file_get_contents($file->path);
                }
                require_once $file->path;
            }
        }
        self::assertNotNull($controllerSource);
        self::assertStringContainsString('use Oikaze\Web\GridEditTrait;', $controllerSource);
        self::assertStringContainsString('public function actionUpdate(', $controllerSource);
        self::assertStringContainsString('gridEditAttributesFromColumns($this->columns())', $controllerSource);
        self::assertStringContainsString('GridEditAsset::class', $controllerSource);

        // generated controller boots and serves the index (editJs wiring runs)
        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
            ],
        );
        $caught = null;
        $app->events->listen(\Oikaze\Events\ExceptionEvent::class, static function (\Oikaze\Events\ExceptionEvent $event) use (&$caught): void {
            $caught = $event->exception;
        });
        $body = (string) $app->handle(\Oikaze\Web\RequestFactory::create('GET', '/messages'))->getBody();
        if ($caught !== null) { // 例外は 500 変換前の原因を出すため捕捉表示
            self::fail('GET /messages threw: ' . $caught::class . ': ' . $caught->getMessage());
        }
        self::assertStringContainsString('data-grid="/messages"', $body);
        self::assertStringNotContainsString('data-edit-', $body); // no editOnGrid column yet
    }

    /**
     * M63+: SearchModel は空文字を「条件なし」にする(数値列の '' → 0 キャスト防止)。
     * これがないと select の -- (空)で検索したのに 0 条件が適用されてしまう。
     */
    public function testGeneratedSearchSkipsEmptyStrings(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write();
        $messageClass = $this->require('models/Message.php');

        $crud = new \Oikaze\Soyokaze\CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        $searchSource = null;
        foreach ($crud->generate($messageClass) as $file) {
            $file->write();
            if (str_ends_with($file->path, 'Search.php')
                || str_ends_with($file->path, 'MessagesController.php')
            ) {
                if (str_ends_with($file->path, 'Search.php')) {
                    $searchSource = (string) file_get_contents($file->path);
                }
                require_once $file->path;
            }
        }
        self::assertNotNull($searchSource);
        self::assertStringContainsString('public function setAttribute(', $searchSource);

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
            ],
        );
        for ($i = 1; $i <= 3; $i++) {
            $row = new $messageClass();
            $row->load(['author' => 'a' . $i, 'body' => 'b']);
            $row->save();
        }

        $get = static fn (string $path): string => (string) $app->handle(\Oikaze\Web\RequestFactory::create('GET', $path))->getBody();

        $body = $get('/messages?MessageSearch%5Bid%5D=&MessageSearch%5Bauthor%5D=');
        self::assertStringContainsString('全 3 件', $body, '空文字の数値/文字列パラメータは条件にならない');
    }

    /**
     * M16: 生成 CRUD の Ajax バリデーション（早期分岐・JSON 契約・未保存）。
     */
    public function testGeneratedCrudAjaxValidationContract(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);
        \Oikaze\Base\I18N::setLocale('ja');

        try {
            (new \Oikaze\Soyokaze\ModelGenerator(
                $this->db,
                $this->namespace . '\\models',
                $this->tmpDir . '/models',
            ))->generate('messages')->write();
            $messageClass = $this->require('models/Message.php');

            $crud = new \Oikaze\Soyokaze\CrudGenerator(
                $this->db,
                $this->tmpDir . '/controllers',
                $this->tmpDir . '/views',
                $this->namespace . '\\controllers',
            );
            foreach ($crud->generate($messageClass) as $file) {
                $file->write();
                if (str_ends_with($file->path, 'Search.php') || str_ends_with($file->path, 'MessagesController.php')) {
                    require_once $file->path;
                }
            }

            $app = new \Oikaze\Web\Application(
                controllerNamespace: $this->namespace . '\\controllers',
                config: [
                    'viewPath' => $this->tmpDir . '/views',
                    'components' => [\Oikaze\Db\Connection::class => $this->db],
                ],
            );

            // 1) create フォーム: data-oikaze-form / data-error / script 行
            $createPage = $app->handle(\Oikaze\Web\RequestFactory::create('GET', '/messages/create'));
            self::assertSame(200, $createPage->getStatusCode());
            $createHtml = (string) $createPage->getBody();
            self::assertStringContainsString('data-oikaze-form', $createHtml);
            self::assertStringContainsString('data-error="author"', $createHtml);
            self::assertStringContainsString('__oikazeFormAjaxLoaded', $createHtml);

            $ajaxHeaders = ['X-Requested-With' => 'XMLHttpRequest'];

            // 2) Ajax POST（エラー）→ 200 JSON attribute => messages、保存されない
            $errorResponse = $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/messages/create',
                $ajaxHeaders,
                [],
                ['author' => '', 'body' => ''],
            ));
            self::assertSame(200, $errorResponse->getStatusCode());
            self::assertSame('application/json; charset=UTF-8', $errorResponse->getHeaderLine('Content-Type'));
            $errors = json_decode((string) $errorResponse->getBody(), true);
            self::assertIsArray($errors);
            self::assertArrayHasKey('author', $errors);
            self::assertStringContainsString('入力必須', $errors['author'][0]);
            self::assertSame(0, (int) $this->db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('messages')->scalar());

            // 3) Ajax POST（全 OK）→ センチネル {"": ""}、保存されない
            $okResponse = $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/messages/create',
                $ajaxHeaders,
                [],
                ['author' => 'ajax', 'body' => 'should not be saved'],
            ));
            self::assertSame('{"":""}', (string) $okResponse->getBody());
            self::assertSame(0, (int) $this->db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('messages')->scalar());

            // 4) 通常 POST（ヘッダなし・不正）→ 従来どおりサーバ側検証でフォーム再表示
            $normalResponse = $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/messages/create',
                [],
                [],
                ['author' => '', 'body' => ''],
            ));
            self::assertSame(200, $normalResponse->getStatusCode());
            $normalHtml = (string) $normalResponse->getBody();
            self::assertStringContainsString('data-error="author"', $normalHtml);
            self::assertStringContainsString('入力必須', $normalHtml);
            self::assertNotSame('{"":""}', $normalHtml);
            self::assertSame(0, (int) $this->db->createQuery()->select(['cnt' => 'COUNT(*)'])->from('messages')->scalar());

            // 5) edit: 既存レコードを Ajax 検証（未更新）、フォームに script 行
            $row = new $messageClass();
            $row->load(['author' => 'original', 'body' => 'keep']);
            self::assertTrue($row->save());
            $id = (int) $row->id;

            $editPage = $app->handle(\Oikaze\Web\RequestFactory::create('GET', '/messages/edit/' . $id));
            self::assertSame(200, $editPage->getStatusCode());
            $editHtml = (string) $editPage->getBody();
            self::assertStringContainsString('data-oikaze-form', $editHtml);
            self::assertStringContainsString('__oikazeFormAjaxLoaded', $editHtml);

            $editAjax = $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/messages/edit/' . $id,
                $ajaxHeaders,
                [],
                ['author' => '', 'body' => 'changed'],
            ));
            self::assertSame(200, $editAjax->getStatusCode());
            $editErrors = json_decode((string) $editAjax->getBody(), true);
            self::assertArrayHasKey('author', $editErrors);
            self::assertSame('original', $messageClass::findOne($id)?->author);

            // _ajax=1 パラメータの保険検出
            $fallback = $app->handle(\Oikaze\Web\RequestFactory::create(
                'POST',
                '/messages/edit/' . $id,
                [],
                [],
                ['author' => '', 'body' => 'changed', '_ajax' => '1'],
            ));
            self::assertArrayHasKey('author', json_decode((string) $fallback->getBody(), true));
            self::assertSame('original', $messageClass::findOne($id)?->author);
        } finally {
            \Oikaze\Base\I18N::reset();
        }
    }

    /** 生成 API は既定で認証必須(fail-closed 401)。--no-auth でのみ解除 */
    public function testGeneratedApiRequiresAuthenticationByDefault(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);
        (new \Oikaze\Soyokaze\ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models'))
            ->generate('messages')->write();

        foreach ((new \Oikaze\Soyokaze\ApiGenerator(
            $this->db,
            $this->tmpDir . '/controllers/api',
            $this->tmpDir . '/docs',
            $this->namespace . '\\controllers\\api',
            '/api/v1',
        ))->generate($this->require('models/Message.php')) as $file) {
            self::assertTrue($file->write());
        }
        $this->require('controllers/api/MessagesController.php');
        $this->require('controllers/api/MessageResource.php');

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [
                    \Oikaze\Db\Connection::class => $this->db,
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => $this->namespace . '\\controllers',
                        'pathPrefixes' => ['/api/v1' => $this->namespace . '\\controllers\\api'],
                    ],
                ],
            ],
        );

        // 未認証 → 401(fail-closed)
        $anonymous = $app->handle(\Oikaze\Web\RequestFactory::create(
            'POST',
            '/api/v1/messages',
            ['Accept' => 'application/json'],
            [],
            ['author' => 'anon', 'body' => 'nope'],
        ));
        self::assertSame(401, $anonymous->getStatusCode(), (string) $anonymous->getBody());

        // 認証済み user 属性があり、かつ guest でなければ通る
        $user = new \Oikaze\Auth\User(new \Oikaze\Web\Session\ArraySession());
        $user->login(new class () implements \Oikaze\Auth\IdentityInterface {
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
                return 1;
            }

            public function getAuthKey(): ?string
            {
                return null;
            }

            public function validateAuthKey(string $authKey): bool
            {
                return true;
            }
        });
        $authed = $user;
        $request = \Oikaze\Web\RequestFactory::create(
            'POST',
            '/api/v1/messages',
            ['Accept' => 'application/json'],
            [],
            ['author' => 'rest', 'body' => 'hello auth'],
        )->withAttribute('user', $authed);
        $created = $app->handle($request);
        self::assertSame(201, $created->getStatusCode(), (string) $created->getBody());
    }

    public function testApiGeneratorProducesWorkingRestEndpoints(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        $modelGenerator = new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        );
        $modelGenerator->generate('messages')->write();

        $api = new \Oikaze\Soyokaze\ApiGenerator(
            $this->db,
            $this->tmpDir . '/controllers/api',
            $this->tmpDir . '/docs',
            $this->namespace . '\\controllers\\api',
            '/api/v1',
            noAuth: true, // 既定は認証必須(testGeneratedApiRequiresAuthenticationByDefault で検証)
        );
        foreach ($api->generate($this->require('models/Message.php')) as $file) {
            self::assertTrue($file->write());
        }

        $controllerClass = $this->require('controllers/api/MessagesController.php');
        $this->require('controllers/api/MessageResource.php');

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [
                    \Oikaze\Db\Connection::class => $this->db,
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => $this->namespace . '\\controllers',
                        'pathPrefixes' => ['/api/v1' => $this->namespace . '\\controllers\\api'],
                    ],
                ],
            ],
        );

        // create via POST
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create(
                'POST',
                '/api/v1/messages',
                ['Accept' => 'application/json'],
                [],
                ['author' => 'rest', 'body' => 'hello api'],
            ),
        );
        self::assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $body = json_decode((string) $response->getBody(), true);
        self::assertSame(1, $body['id']);

        // list
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', '/api/v1/messages', ['Accept' => 'application/json']),
        );
        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        self::assertSame(1, $body['items'][0]['id']);
        self::assertSame(1, $body['_meta']['total']);

        // view
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', '/api/v1/messages/1', ['Accept' => 'application/json']),
        );
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('rest', json_decode((string) $response->getBody(), true)['author']);

        // update via PUT
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('PUT', '/api/v1/messages/1', [], [], ['body' => 'updated!']),
        );
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('updated!', json_decode((string) $response->getBody(), true)['body']);

        // 404
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', '/api/v1/messages/999', ['Accept' => 'application/json']),
        );
        self::assertSame(404, $response->getStatusCode());

        // 405 unsupported verb
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('PUT', '/api/v1/messages', []),
        );
        self::assertSame(405, $response->getStatusCode());

        // openapi yaml exists and parses as key
        $yaml = (string) file_get_contents($this->tmpDir . '/docs/openapi.yaml');
        self::assertStringContainsString('openapi: "3.1.0"', $yaml);
        self::assertStringContainsString('/api/v1/messages', $yaml);
    }

    public function testInflectorPluralization(): void
    {
        self::assertSame('users', Inflector::pluralize('user'));
        self::assertSame('messages', Inflector::pluralize('message'));
        self::assertSame('categories', Inflector::pluralize('category'));
        self::assertSame('user', Inflector::singularize('users'));
        self::assertSame('category', Inflector::singularize('categories'));
        self::assertSame('BlogPost', Inflector::modelClass('blog_posts'));
    }
}

function str_before(string $haystack, string $needle): string
{
    $pos = strpos($haystack, $needle);

    return $pos === false ? $haystack : substr($haystack, 0, $pos);
}
