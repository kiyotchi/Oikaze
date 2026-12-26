<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Db\Connection;
use Oikaze\Soyokaze\GeneratorHub;
use Oikaze\Soyokaze\UiAccess;
use Oikaze\Soyokaze\UiController;
use Oikaze\Tests\Support\Models\FakeUser;
use Oikaze\Web\Application;
use Oikaze\Web\BearerTokenMiddleware;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M12: Soyokaze Web UI — GeneratorHub dryRun / apply / UiAccess の E2E。
 */
final class SoyokazeUiTest extends TestCase
{
    private Connection $db;

    private string $namespace;

    private string $tmpDir;

    private string $publishDir;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m12-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new \Oikaze\Db\Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $hash = 'm' . bin2hex(random_bytes(4));
        $this->namespace = "Oikaze\\Tests\\Generated\\{$hash}";
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-soyokazeui-' . $hash;
        $this->publishDir = $this->tmpDir . '/publish';
        mkdir($this->publishDir, 0777, true);

        // Message モデルを事前生成（crud/api dryRun の入力）
        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write(true);
        require $this->tmpDir . '/models/Message.php';
    }

    /* tearDown は tmpDir/publishDir のみ除去 */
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

    private function hub(): GeneratorHub
    {
        return new GeneratorHub($this->db, null, [
            'out' => $this->publishDir,
            'namespace' => $this->namespace,
            'model-namespace' => $this->namespace . '\\models',
        ]);
    }

    private function app(): Application
    {
        return new Application(
            controllerNamespace: 'Oikaze\\Soyokaze',
            config: [
                'debug' => true,
                'components' => [
                    Connection::class => $this->db,
                    GeneratorHub::class => ['class' => GeneratorHub::class, 'connection' => $this->db],
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => 'Oikaze\\Soyokaze',
                        'classMap' => ['soyokaze' => UiController::class],
                    ],
                ],
                'middlewares' => [
                    UiAccess::class,
                ],
            ],
        );
    }

    public function testHubDryRunReturnsFilesWithoutWriting(): void
    {
        $hub = $this->hub();

        $files = $hub->dryRun('crud', ['table' => 'messages']);
        self::assertNotEmpty($files);

        // write は実行しない → publishDir には何もない
        $written = glob($this->publishDir . '/**/*.php') ?: [];
        self::assertSame([], $written);
    }

    public function testHubApplyWritesSelectedOnly(): void
    {
        $hub = $this->hub();
        $files = $hub->dryRun('crud', ['table' => 'messages']);

        // 最初の 1 件のみ適用
        $written = $hub->apply($files, [$files[0]->path], force: true);
        self::assertSame(1, $written);
        self::assertFileExists($files[0]->path);
    }

    public function testHubPreviewNewStatus(): void
    {
        $hub = $this->hub();
        $files = $hub->dryRun('model', ['table' => 'messages']);
        foreach ($files as $file) {
            self::assertTrue($file->existsOnDisk() === false || filemtime($file->path) !== false);
        }
    }

    /**
     * M86: フォーム画面も 200 で描画される(v1.4.1 の form.tpl は `Html` import 欠落で
     * 一覧以外が 500 になった回帰の防止)。
     */
    public function testUiFormPageRenders200(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        $_ENV['OIKAZE_ENABLE_UI'] = 'true';
        $_ENV['OIKAZE_DEBUG'] = 'true';
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/model', ['Accept' => 'text/html']),
        );

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertStringContainsString('soyokaze/preview/model', (string) $response->getBody());

        \putenv('OIKAZE_ENABLE_UI');
        \putenv('OIKAZE_DEBUG');
        \Oikaze\Support\Env::reset();
        unset($_ENV['OIKAZE_ENABLE_UI'], $_ENV['OIKAZE_DEBUG'], $_SERVER['OIKAZE_ENABLE_UI'], $_SERVER['OIKAZE_DEBUG']);
    }

    public function testUiAccessDisabledByDefault(): void
    {
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze', ['Accept' => 'text/html']),
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function testUiAccessEnabledWithEnvAndDebug(): void
    {
        $_ENV['OIKAZE_ENABLE_UI'] = 'true';
        $_ENV['OIKAZE_DEBUG'] = 'true';
        \Oikaze\Support\Env::reset();

        // reset は $_ENV を消すので getenv で設定し直す
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        $_ENV['OIKAZE_ENABLE_UI'] = 'true';
        $_ENV['OIKAZE_DEBUG'] = 'true';

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze', ['Accept' => 'text/html']),
        );

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        \putenv('OIKAZE_ENABLE_UI');
        \putenv('OIKAZE_DEBUG');
        \Oikaze\Support\Env::reset();
        unset($_ENV['OIKAZE_ENABLE_UI'], $_ENV['OIKAZE_DEBUG'], $_SERVER['OIKAZE_ENABLE_UI'], $_SERVER['OIKAZE_DEBUG']);
    }

    /** M91: crud フォームに model クラス指定フィールドが出る。 */
    public function testUiCrudFormHasModelField(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/crud', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('args[model]', $body);

        \Oikaze\Support\Env::reset();
    }

    /** M91: model 未生成テーブルの crud プレビューは 400 + ヒント(500 ではなく)。 */
    public function testUiCrudPreviewMissingModelReturns400WithHint(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('POST', '/soyokaze/preview/crud', ['Accept' => 'text/html'])
                ->withParsedBody(['args' => ['table' => 'users_nonexistent', 'out' => $this->publishDir]]),
        );

        $body = (string) $response->getBody();
        self::assertSame(400, $response->getStatusCode(), $body);
        self::assertStringContainsString('not loadable', $body);
        self::assertStringContainsString('soyokaze model', $body);

        \Oikaze\Support\Env::reset();
    }

    /** M91: crud は短いモデルクラス名を model-namespace 配下で解決する。 */
    public function testUiCrudShortModelNameResolves(): void
    {
        [$exit, $out] = [0, ''];

        $hub = $this->hub();
        $files = $hub->dryRun('crud', ['table' => 'messages', 'model' => 'Message', 'out' => $this->publishDir]);
        self::assertNotEmpty($files);

        // 全ファイルパスに namespace が反映されたコントローラが出る
        self::assertNotEmpty(array_filter($files, static fn ($f): bool => str_contains($f->path, 'controllers')));
    }

    /** M92: apply は HTML UI からは結果ページを返す(JSON は従来どおり)。 */
    public function testUiApplyReturnsResultPageForHtml(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $hub = $this->hub();
        $files = $hub->dryRun('model', ['table' => 'messages', 'out' => $this->publishDir]);
        $path = $files[0]->path;

        $response = $this->app()->handle(
            RequestFactory::create('POST', '/soyokaze/apply/model', ['Accept' => 'text/html'])
                ->withParsedBody(['args' => ['table' => 'messages', 'out' => $this->publishDir], 'selected' => [$path]]),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('適用完了', $body);
        self::assertStringContainsString($path, $body);
        self::assertStringContainsString('composer dump-autoload', $body);

        // JSON クライアントは従来どおり
        $json = $this->app()->handle(
            RequestFactory::create('POST', '/soyokaze/apply/model', ['Accept' => 'application/json'])
                ->withParsedBody(['args' => ['table' => 'messages', 'out' => $this->publishDir], 'selected' => [$path]]),
        );
        self::assertSame(200, $json->getStatusCode());
        self::assertStringContainsString('"written"', (string) $json->getBody());

        \putenv('OIKAZE_ENABLE_UI');
        \putenv('OIKAZE_DEBUG');
        \Oikaze\Support\Env::reset();
        unset($_ENV['OIKAZE_ENABLE_UI'], $_ENV['OIKAZE_DEBUG'], $_SERVER['OIKAZE_ENABLE_UI'], $_SERVER['OIKAZE_DEBUG']);
    }

    /** M93: model フォームにクラス名指定フィールドが出る。 */
    public function testUiModelFormHasClassField(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/model', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('args[model]', $body);
        self::assertStringContainsString('Model class', $body);

        \Oikaze\Support\Env::reset();
    }

    /** M93: model 生成でクラス名オーバーライド(ファイル名もクラス名も変わる)。 */
    public function testUiModelClassOverride(): void
    {
        $hub = $this->hub();
        $files = $hub->dryRun('model', ['table' => 'messages', 'out' => $this->publishDir, 'model' => 'MessageV2']);
        self::assertNotEmpty($files);
        self::assertNotEmpty(array_filter(
            $files,
            static fn ($f): bool => str_ends_with($f->path, '/MessageV2.php'),
        ));
        $codeField = (string) $files[0]->content;
        self::assertStringContainsString('class MessageV2', $codeField);
        self::assertStringContainsString("'messages'", $codeField);
    }

    /** M93: 不正なクラス名は 400 + ヒント。 */
    public function testUiModelInvalidClassNameReturns400(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('POST', '/soyokaze/preview/model', ['Accept' => 'text/html'])
                ->withParsedBody(['args' => ['table' => 'messages', 'out' => $this->publishDir, 'model' => 'Message\Draft']]),
        );

        self::assertSame(400, $response->getStatusCode(), (string) $response->getBody());
        self::assertStringContainsString('短いクラス名', (string) $response->getBody());

        \Oikaze\Support\Env::reset();
    }

    /** M94: 生成直後(dump-autoload 未実行)でも crud がモデルファイルを require して続行できる。 */
    public function testUiCrudResolvesFreshModelWithoutDumpAutoload(): void
    {
        $hub = $this->hub();
        // MessageV2 はテストの bootstrap では読み込まれていない(新しく書き出される)
        $model = $hub->dryRun('model', ['table' => 'messages', 'out' => $this->publishDir, 'model' => 'MessageV2']);
        $ok = true;
        $hub->apply($model, [$model[0]->path], force: true);
        self::assertFileExists($this->publishDir . '/models/MessageV2.php'); // model は out/models 配下

        // dump-autoload 無しで crud(モデルファイルは ./publish 直下= cwd 基点の ./publish/MessageV2.php)
        $files = $hub->dryRun('crud', ['table' => 'messages', 'model' => 'MessageV2', 'out' => $this->publishDir, 'model-namespace' => $this->namespace . '\\models']);
        self::assertNotEmpty($files);
        self::assertNotEmpty(array_filter($files, static fn ($f): bool => str_contains($f->path, 'controllers')));
    }

    /** M95: crud フォームに controller(URL)欄が出る。 */
    public function testUiCrudFormHasControllerField(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/crud', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('args[controller]', $body);

        \Oikaze\Support\Env::reset();
    }

    /** M95: controller 名指定でコントローラー/URL が変わる。 */
    public function testUiCrudControllerNameOverridesUrl(): void
    {
        $hub = $this->hub();
        $files = $hub->dryRun('crud', ['table' => 'messages', 'out' => $this->publishDir, 'controller' => 'makanai']);
        $code = '';
        foreach ($files as $file) {
            if (str_contains($file->path, 'controllers')) {
                $code = (string) $file->content;
            }
        }
        self::assertStringContainsString('class MakanaiController', $code); // M97: 入力はそのまま(複数形化しない)
        self::assertStringContainsString("'/makanai'", $code);
    }

    /** M96: controller 名にサブディレクトリ(admin/posts)で URL を付けられる。 */
    public function testUiCrudSubdirController(): void
    {
        $hub = $this->hub();
        $files = $hub->dryRun('crud', ['table' => 'messages', 'out' => $this->publishDir, 'controller' => 'admin/message']);
        $code = '';
        $codePath = '';
        foreach ($files as $file) {
            if (str_contains($file->path, 'controllers')) {
                $code = (string) $file->content;
                $codePath = $file->path;
            }
        }
        self::assertStringEndsWith('Admin/MessageController.php', $codePath);
        self::assertStringContainsString('namespace ' . $this->namespace . '\\controllers\\Admin;', $code);
        self::assertStringContainsString("'/admin/message'", $code); // URL にサブディレクトリが付く(入力そのまま)
        // view は admin/Messages 配下
        self::assertNotEmpty(array_filter(
            $files,
            fn ($f): bool => str_contains($f->path, '/views/admin/message/'),
        ), 'files: ' . json_encode(array_map(static fn ($f) => $f->path, $files)));
    }

    /** M98: out= の既定はアプリルート名ではなく相対(myapp 相当環境では 'myapp'/CWD 同階層は '.')。 */
    public function testUiFormOutFieldIsRelative(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/crud', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        // out は 'app' 固定ではなく・CWD 基点の相対が入る(テスト環境は 'app' フォールバック)
        self::assertMatchesRegularExpression('/name="args\\[out\\]" value="[^"]+"/', $body);

        \Oikaze\Support\Env::reset();
    }

    /** M99: out='.' でも namespace は CWD の名前から解決する。 */
    public function testUiModelDotOutResolvesNamespaceFromCwd(): void
    {
        $cwd = \getcwd();
        self::assertNotFalse($cwd);
        \chdir($this->publishDir); // CWD = 出力基準ディレクトリ
        try {
            $hub = new GeneratorHub($this->db); // 構成なし(UI と同じ autowire パス)
            $files = $hub->dryRun('model', ['table' => 'messages', 'out' => '.']);

            $code = (string) $files[0]->content;
            $expected = 'namespace ' . ucfirst(basename($this->publishDir)) . '\\models;';
            self::assertStringContainsString($expected, $code);
            self::assertStringEndsWith('/models/Message.php', $files[0]->path);
        } finally {
            \chdir((string) $cwd);
        }
    }

    /** M100: Connection コンポーネントから ActiveRecord::setDb への自動配線。 */
    public function testAppWiresActiveRecordDbFromConnectionComponent(): void
    {
        // app() は setDb 未呼び出しでも、Application 構築時に ActiveRecord::setDb へ
        // 自動配線する(M100)。先にアプリを構築してから共有接続を確認する。
        $app = $this->app();
        $db1 = \Oikaze\Db\ActiveRecord::getDb();
        self::assertInstanceOf(\Oikaze\Db\Connection::class, $db1);
        self::assertSame($db1, $app->container->get(Connection::class));
    }

    /** M101: 生成 crud は main レイアウト + パンくず付きで描画される。 */
    public function testUiCrudPageRendersWithMainLayoutAndBreadcrumbs(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        \Oikaze\Support\Env::reset();

        // layout(main) を publishDir に用意(M101 経由の breadcrumbs 出力を検証)
        $layoutsDir = $this->publishDir . '/views/layouts';
        mkdir($layoutsDir, 0777, true);
        file_put_contents($layoutsDir . '/main.php', '<?php echo \Oikaze\View\Breadcrumbs::widget($breadcrumbs ?? []); ?><?= $content; ?>');

        $hub = $this->hub();
        $crud = $hub->dryRun('crud', ['table' => 'messages', 'out' => $this->publishDir]);
        $hub->apply($crud, array_map(static fn ($f) => $f->path, $crud), force: true);

        // require: 生成コントローラー/モデル
        $controllerFile = '';
        foreach ($crud as $file) {
            if (str_contains($file->path, 'controllers')) {
                $controllerFile = $file->path;
            }
        }
        require $controllerFile;
        // SearchModel も同時に読み込む(生成ファイルで composer autoload に未登録のため)
        $searchFile = '';
        foreach ($crud as $file) {
            if (str_contains($file->path, 'Search')) {
                $searchFile = $file->path;
            }
        }
        if ($searchFile !== '') {
            require $searchFile;
        }
        $controllerClass = null;
        foreach (\get_declared_classes() as $cls) {
            if (str_contains($cls, '\\controllers\\') && str_ends_with($cls, 'MessagesController')) {
                $controllerClass = $cls;
                break;
            }
        }
        self::assertNotNull($controllerClass);

        // コントローラー名は messages(テーブル由来・plural)で /messages
        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\generatedcrud',
            config: [
                'viewPath' => $this->publishDir . '/views',
                'components' => [
                    Connection::class => $this->db,
                    \Oikaze\Web\UrlResolver::class => [
                        'class' => \Oikaze\Web\UrlResolver::class,
                        'controllerNamespace' => $this->namespace . '\\generatedcrud',
                        'classMap' => ['messages' => $controllerClass],
                    ],
                ],
            ],
        );
        $response = $app->handle(
            RequestFactory::create('GET', '/messages', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('aria-label="breadcrumb"', $body); // パンくず(M101)
        self::assertStringContainsString('nav', $body);

        \Oikaze\Support\Env::reset();
    }

    /**
     * M89: table フィールドは DB テーブル一覧のセレクトボックスになる。
    }

    /**
     * M89: table フィールドは DB テーブル一覧のセレクトボックスになる。
     * (テスト DB には migrate 済みの users/messages 等がある)
     */
    public function testUiFormOffersDbTableSelect(): void
    {
        \putenv('OIKAZE_ENABLE_UI=true');
        \putenv('OIKAZE_DEBUG=true');
        $_ENV['OIKAZE_ENABLE_UI'] = 'true';
        $_ENV['OIKAZE_DEBUG'] = 'true';
        \Oikaze\Support\Env::reset();

        $response = $this->app()->handle(
            RequestFactory::create('GET', '/soyokaze/form/crud', ['Accept' => 'text/html']),
        );

        $body = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode(), $body);
        self::assertStringContainsString('<select name="args[table]">', $body);
        self::assertStringContainsString('<option value="users">users</option>', $body);
        self::assertStringContainsString('テーブル一覧から選択', $body);
        // text input へのフォールバックが select のときに混ざらない
        self::assertStringNotContainsString('args[table]" type="text"', $body);

        \putenv('OIKAZE_ENABLE_UI');
        \putenv('OIKAZE_DEBUG');
        \Oikaze\Support\Env::reset();
        unset($_ENV['OIKAZE_ENABLE_UI'], $_ENV['OIKAZE_DEBUG'], $_SERVER['OIKAZE_ENABLE_UI'], $_SERVER['OIKAZE_DEBUG']);
    }
}
