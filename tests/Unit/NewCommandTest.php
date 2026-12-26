<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application;
use PHPUnit\Framework\TestCase;

/**
 * `bin/oikaze new`: skeleton generation E2E (files, lint, idempotence).
 * composer.json は tmp 配下には存在しないので PSR-4 パッチはスキップされる。
 */
final class NewCommandTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-new-' . bin2hex(random_bytes(4));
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

    /** @param list<string> $args */
    private function runNew(array $args): int
    {
        $console = new Application([
            'new' => \Oikaze\Console\NewCommand::class,
        ]);

        return $console->run(['oikaze', 'new', ...$args]);
    }

    public function testGeneratesSkeleton(): void
    {
        $appDir = $this->tmpDir . '/TestApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=TestApp']);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit, $out);

        $expected = [
            'public/index.php',
            'public/.htaccess',
            'router.php',
            'index.php',
            '.env',
            'README.md',
            '.gitignore',
            'docker-compose.yml',
            'controllers/SiteController.php',
            'views/site/index.php',
            'views/layouts/main.php',
            'assets/AppAsset.php',
            'assets/css/app.css',
        ];
        foreach ($expected as $relative) {
            self::assertFileExists($appDir . '/' . $relative, $relative);
        }

        // front controller: .env ロード＋名前空間
        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("Env::load(__DIR__ . '/.env')", $front);
        self::assertStringContainsString("controllerNamespace: 'TestApp\\controllers'", $front);

        // public ラッパは 1 行リダイレクトのみ
        $wrapper = (string) file_get_contents($appDir . '/public/index.php');
        self::assertStringContainsString("require __DIR__ . '/../index.php';", $wrapper);

        // M15: レイアウトの <title> は実行時のアプリ名（I18N::appName()）、.env に locale/app name の案内
        $layout = (string) file_get_contents($appDir . '/views/layouts/main.php');
        self::assertStringContainsString('I18N::appName()', $layout);
        $env = (string) file_get_contents($appDir . '/.env');
        self::assertStringContainsString('OIKAZE_LANG', $env);
        self::assertStringContainsString('OIKAZE_APP_NAME', $env);

        // M17: router.php serves static assets directly but routes .php through the front controller
        $router = (string) file_get_contents($appDir . '/router.php');
        self::assertStringContainsString("str_ends_with(\\strtolower(\$path), '.php')", $router);

        // M81: Soyokaze Web UI wiring (default 403 via UiAccess) in the front controller
        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("\\Oikaze\\Soyokaze\\UiAccess::class", $front);
        self::assertStringContainsString("'soyokaze' => \\Oikaze\\Soyokaze\\UiController::class", $front);
        self::assertStringContainsString("'controllerNamespace' => 'TestApp\\controllers'", $front);
        self::assertStringContainsString("\\Oikaze\\Db\\Connection::class => [", $front);

        // M80: README (quickstart + Soyokaze, %NS%/%OUT% substituted) / .gitignore / docker-compose
        $readme = (string) file_get_contents($appDir . '/README.md');
        self::assertStringContainsString('## クイックスタート', $readme);
        self::assertStringContainsString('soyokaze model --table=users --out=', $readme);
        self::assertStringContainsString('--namespace=TestApp', $readme);
        self::assertStringContainsString('migrate --path=migrations', $readme);
        self::assertStringContainsString('## Soyokaze Web UI', $readme);
        self::assertStringContainsString('OIKAZE_ENABLE_UI=true', $readme);
        self::assertStringContainsString('/soyokaze', $readme);
        self::assertStringContainsString('localhost:3306', $readme); // M85: DB 接続案内
        self::assertStringNotContainsString('%NS%', $readme);
        self::assertStringNotContainsString('%OUT%', $readme);
        self::assertStringNotContainsString('%APP_NAME%', $readme);

        $gitignore = (string) file_get_contents($appDir . '/.gitignore');
        foreach (['/vendor/', '/node_modules/', '/runtime/', '/db/data/', '.env', '.DS_Store', '.idea/', '.vscode/', '*.swp'] as $need) {
            self::assertStringContainsString($need, $gitignore);
        }

        // M82: MariaDB が既定で有効・DB データはホスト永続化・web イメージはビルド
        $compose = (string) file_get_contents($appDir . '/docker-compose.yml');
        foreach ([
            'services:',
            'build: ./docker/php',
            'php -S 0.0.0.0:8080 router.php',
            'mailpit',
            'migrate --path=migrations',
            './db/data:/var/lib/mysql',
            './db/conf:/etc/mysql/conf.d',
            './db/init:/docker-entrypoint-initdb.d',
            'mysql:host=db;dbname=oikaze',
            // M85: ホスト側ポートを既定公開(DBeaver 等から直接接続可・.env で変更可)
            '"${OIKAZE_WEB_PORT:-8080}:8080"',
            '"${OIKAZE_DB_PORT:-3306}:3306"',
            '"${OIKAZE_MAILPIT_PORT:-8025}:8025"',
            '"${OIKAZE_SMTP_PORT:-1025}:1025"',
            // M84: standalone 生成(composer.json 無し)は親ディレクトリをルートとみなし
            // composer ルート全体を /app にマウントする(vendor パス ../vendor と整合)
            'working_dir: /app/TestApp',
            '      - ../:/app',
            'php ../vendor/bin/oikaze list',
        ] as $need) {
            self::assertStringContainsString($need, $compose);
        }
        self::assertStringNotContainsString('container_name', $compose); // M84: 自動命名
        self::assertStringNotContainsString(':/vendor', $compose);

        // M84: public/.htaccess — Apache クリーン URL(実在直配信・残りは index.php)
        $htaccess = (string) file_get_contents($appDir . '/public/.htaccess');
        self::assertStringContainsString('<IfModule mod_rewrite.c>', $htaccess);
        self::assertStringContainsString('%{REQUEST_FILENAME} -f', $htaccess);
        self::assertStringContainsString('RewriteRule ^ index.php [L]', $htaccess);
        $dockerfile = (string) file_get_contents($appDir . '/docker/php/Dockerfile');
        self::assertStringContainsString('php:8.4-cli', $dockerfile);
        self::assertStringContainsString('docker-php-ext-install pdo_mysql', $dockerfile);

        $env = (string) file_get_contents($appDir . '/.env');
        self::assertStringContainsString('OIKAZE_MAIL_FROM', $env);
        self::assertStringContainsString('OIKAZE_COOKIE_SECRET', $env);
        // M85: compose ホスト側ポートの変更口場を案内
        foreach (['OIKAZE_WEB_PORT', 'OIKAZE_DB_PORT', 'OIKAZE_MAILPIT_PORT', 'OIKAZE_SMTP_PORT'] as $portVar) {
            self::assertStringContainsString($portVar, $env);
        }
        self::assertStringContainsString('OIKAZE_ENABLE_UI', $env);
        self::assertStringContainsString('OIKAZE_DB_DSN=mysql:host=127.0.0.1;dbname=myapp', $env);

        // generated PHP は文法的に有効
        foreach (['index.php', 'public/index.php', 'router.php', 'controllers/SiteController.php', 'assets/AppAsset.php'] as $relative) {
            $lint = \exec(
                \escapeshellarg(\PHP_BINARY) . ' -l ' . \escapeshellarg($appDir . '/' . $relative) . ' 2>&1',
                $output,
                $code,
            );
            self::assertSame(0, $code, $relative . ': ' . implode("\n", $output));
        }
    }

    public function testSecondRunRefusesWithoutForce(): void
    {
        $appDir = $this->tmpDir . '/TwiceApp';

        ob_start();
        $exit1 = $this->runNew([$appDir, '--namespace=Twice']);
        ob_end_clean();
        self::assertSame(0, $exit1);

        ob_start();
        $exit2 = $this->runNew([$appDir, '--namespace=Twice']);
        ob_end_clean();

        // refusal message goes to STDERR; the exit code carries the contract
        self::assertSame(1, $exit2);

        // --force は上書きする
        ob_start();
        $exit3 = $this->runNew([$appDir, '--namespace=Twice', '--force']);
        ob_end_clean();
        self::assertSame(0, $exit3);
    }

    public function testNewWithModuleGeneratesModuleAndFrontControllerConfig(): void
    {
        $appDir = $this->tmpDir . '/ModuleApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=ModuleApp', '--module=admin']);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit, $out);

        $expected = [
            'modules/admin/AdminModule.php',
            'modules/admin/controllers/DefaultController.php',
            'modules/admin/views/default/index.php',
            'modules/admin/views/layouts/main.php',
        ];
        foreach ($expected as $relative) {
            self::assertFileExists($appDir . '/' . $relative, $relative);
        }

        $module = (string) file_get_contents($appDir . '/modules/admin/AdminModule.php');
        self::assertStringContainsString('namespace ModuleApp\\modules\\admin;', $module);
        self::assertStringContainsString('class AdminModule extends Module', $module);
        self::assertStringContainsString("public string \$controllerNamespace = 'ModuleApp\\modules\\admin\\controllers';", $module);

        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("'modules' => [", $front);
        self::assertStringContainsString("'admin' => [", $front);
        self::assertStringContainsString('\\ModuleApp\\modules\\admin\\AdminModule::class', $front);
        self::assertStringContainsString("'basePath' => __DIR__ . '/modules/admin'", $front);

        foreach ([
            'index.php',
            'modules/admin/AdminModule.php',
            'modules/admin/controllers/DefaultController.php',
            'modules/admin/views/default/index.php',
            'modules/admin/views/layouts/main.php',
        ] as $relative) {
            $lint = \exec(
                \escapeshellarg(\PHP_BINARY) . ' -l ' . \escapeshellarg($appDir . '/' . $relative) . ' 2>&1',
                $output,
                $code,
            );
            self::assertSame(0, $code, $relative . ': ' . implode("\n", $output));
        }
    }

    public function testNewWithNestedAndMultipleModules(): void
    {
        $appDir = $this->tmpDir . '/NestedApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=NestedApp', '--module=admin,admin/shop']);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);

        self::assertFileExists($appDir . '/modules/admin/AdminModule.php');
        self::assertFileExists($appDir . '/modules/admin/controllers/DefaultController.php');
        self::assertFileExists($appDir . '/modules/admin/shop/ShopModule.php');
        self::assertFileExists($appDir . '/modules/admin/shop/controllers/DefaultController.php');
        self::assertFileExists($appDir . '/modules/admin/shop/views/default/index.php');
        self::assertFileExists($appDir . '/modules/admin/shop/views/layouts/main.php');

        // The full admin module wins over the ancestor-only stub (layout stays 'main').
        $admin = (string) file_get_contents($appDir . '/modules/admin/AdminModule.php');
        self::assertStringContainsString("public ?string \$layout = 'main';", $admin);
        $shop = (string) file_get_contents($appDir . '/modules/admin/shop/ShopModule.php');
        self::assertStringContainsString('namespace NestedApp\\modules\\admin\\shop;', $shop);

        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("'admin' => [", $front);
        self::assertStringContainsString("'shop' => [", $front);
        self::assertStringContainsString('\\NestedApp\\modules\\admin\\shop\\ShopModule::class', $front);
        self::assertSame(2, substr_count($front, "'modules' => [")); // outer + nested
        self::assertStringContainsString('/admin', $out);
    }

    public function testNewWithNestedModuleOnlyGeneratesAncestorStub(): void
    {
        $appDir = $this->tmpDir . '/NestedOnlyApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=OnlyApp', '--module=admin/shop']);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);

        $ancestor = (string) file_get_contents($appDir . '/modules/admin/AdminModule.php');
        self::assertStringContainsString('class AdminModule extends Module', $ancestor);
        self::assertStringContainsString('public ?string $layout = null;', $ancestor);
        self::assertFileDoesNotExist($appDir . '/modules/admin/controllers/DefaultController.php');
        self::assertFileExists($appDir . '/modules/admin/shop/ShopModule.php');
    }

    public function testNewRejectsInvalidModuleId(): void
    {
        $appDir = $this->tmpDir . '/BadModuleApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=Bad', '--module=Bad']);
        ob_end_clean();

        self::assertSame(2, $exit);
        self::assertFileDoesNotExist($appDir . '/index.php');
    }

    /**
     * M82: composer プロジェクトルート自身への生成でも vendor/autoload が解決される。
     * 従来は vendorRequirePath() が誤って '../vendor' を返し、`/app/../vendor` が
     * ルート扱いになって Fatal error になっていた。
     */
    public function testAppAtComposerProjectRootResolvesVendorPath(): void
    {
        // composer.json が tmpDir 直下 = アプリはプロジェクトルート
        mkdir($this->tmpDir, 0777, true);
        file_put_contents($this->tmpDir . '/composer.json', "{\"name\":\"vendor/project\",\"require\":{}}\n");
        $appDir = $this->tmpDir;

        ob_start();
        $exit = $this->runNew([$this->tmpDir, '--namespace=RootApp']);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);

        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("require __DIR__ . '/vendor/autoload.php';", $front);
        self::assertStringNotContainsString("'../vendor'", $front);

        // PSR-4 はルートの場合 './' として登録される
        $composerJson = (string) file_get_contents($appDir . '/composer.json');
        self::assertStringContainsString('"RootApp\\\\": "./"', $composerJson);

        // M83: ルート配置では vendor がアプリ内 / M84: /app マウント・CLI は vendor/bin
        $compose = (string) file_get_contents($appDir . '/docker-compose.yml');
        self::assertStringContainsString('working_dir: /app', $compose);
        self::assertStringContainsString('      - .:/app', $compose);
        self::assertStringNotContainsString('../:/app', $compose);
        self::assertStringNotContainsString(':/vendor', $compose);
        self::assertStringContainsString('php vendor/bin/oikaze list', $compose);
    }

    /**
     * M82: サブディレクトリ生成では従来どおり ../vendor・basename/ で登録される。
     */
    public function testAppInSubDirectoryOfComposerProjectKeepsRelativeVendorPath(): void
    {
        mkdir($this->tmpDir, 0777, true);
        file_put_contents($this->tmpDir . '/composer.json', "{\"name\":\"vendor/project\",\"require\":{}}\n");
        $appDir = $this->tmpDir . '/SubApp';

        ob_start();
        $exit = $this->runNew([$appDir, '--namespace=SubApp']);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);

        $front = (string) file_get_contents($appDir . '/index.php');
        self::assertStringContainsString("require __DIR__ . '/../vendor/autoload.php';", $front);

        // M83/M84: composer ルート全体を /app にミラーマウントし、実行ディレクトリも
        // ホストの相対レイアウト(/app/SubApp)に合わせる
        $compose = (string) file_get_contents($appDir . '/docker-compose.yml');
        self::assertStringContainsString('      - ../:/app', $compose);
        self::assertStringContainsString('working_dir: /app/SubApp', $compose);
        self::assertStringContainsString('php ../vendor/bin/oikaze list', $compose);
        self::assertStringNotContainsString('../vendor:/vendor', $compose);
        self::assertStringContainsString('サブディレクトリ', $compose); // ヘッダコメントの案内

        $composerJson = (string) file_get_contents($this->tmpDir . '/composer.json');
        self::assertStringContainsString('"SubApp\\\\": "SubApp/"', $composerJson);
    }

    /**
     * M83: まだ存在しないアプリを相対パスで生成する定番フロー
     * (`vendor/bin/oikaze new myapp` → `cd myapp` → `docker compose up`)。
     * 従来は生成時点でディレクトリが無く `realpath()` が失敗するため、
     * 最寄り composer.json が CWD 相対(`./composer.json`)で発見され
     * `'.././vendor'` になる(ホスト上は動くが生成物が汚く、コンテナの
     * マウント解決も読みにくい)。正規化して `'../vendor'` になること。
     */
    public function testRelativeAppPathBeforeCreationNormalizesVendorPath(): void
    {
        mkdir($this->tmpDir, 0777, true);
        file_put_contents($this->tmpDir . '/composer.json', "{\"name\":\"vendor/project\",\"require\":{}}\n");
        $cwd = \getcwd();
        self::assertNotFalse($cwd);
        \chdir($this->tmpDir);
        try {
            ob_start();
            $exit = $this->runNew(['myapp', '--namespace=RelApp']);
            $out = (string) ob_get_clean();
            self::assertSame(0, $exit, $out);

            $front = (string) file_get_contents($this->tmpDir . '/myapp/index.php');
            self::assertStringContainsString("require __DIR__ . '/../vendor/autoload.php';", $front);
            self::assertStringNotContainsString("'.././vendor'", $front);

            // M83/M84: サブディレクトリ構成 → composer ルートを /app にマウント
            $compose = (string) file_get_contents($this->tmpDir . '/myapp/docker-compose.yml');
            self::assertStringContainsString('      - ../:/app', $compose);
            self::assertStringContainsString('working_dir: /app/myapp', $compose);
            self::assertStringContainsString('php ../vendor/bin/oikaze', $compose);
            self::assertStringNotContainsString(':/.././vendor', $compose);

            $composerJson = (string) file_get_contents($this->tmpDir . '/composer.json');
            self::assertStringContainsString('"RelApp\\\\": "myapp/"', $composerJson);
        } finally {
            \chdir((string) $cwd);
        }
    }
}
