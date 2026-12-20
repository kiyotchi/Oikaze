<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * M13: soyokaze form / view / controller 単体ジェネレータの smoke テスト。
 */
final class SimpleGeneratorsTest extends TestCase
{
    private Connection $db;

    private string $tmpDir;

    private string $namespace;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m13-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $hash = 's' . bin2hex(random_bytes(4));
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-simple-' . $hash;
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

    private function generateAndLoad(array $tables, ...$genArgs): array
    {
        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write(true);

        $paths = [(string) ($this->tmpDir . '/models/Message.php')];
        foreach ($tables as $table) {
            foreach ((new \Oikaze\Soyokaze\ModelGenerator(
                $this->db,
                $this->namespace . '\\models',
                $this->tmpDir . '/models',
            ))->generate($table) as $file) {
                $file->write(true);
            }
            $paths[] = $file->path;
        }

        // 返り値を待ってから全ロード
        foreach ($paths as $path) {
            if (is_file($path)) {
                require_once $path;
            }
        }

        $classes = array_map(
            static fn (string $p): string => 'Oikaze\\Tests\\Generated\\'
            . (basename(dirname($p)) === 'models' ? (string) $this->namespace . '::models' : '') . '\\' . basename($p, '.php'),
            $paths,
        );

        return $classes;
    }

    public function testFormGeneratorProducesWorkingForm(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        (new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        ))->generate('messages')->write(true);
        $messagesPath = $this->tmpDir . '/models/Message.php';
        require_once $messagesPath;
        $messagesClass = 'Oikaze\\Tests\\Generated\\' . substr(basename($this->tmpDir), strlen('oikaze-simple-')) . '\\models\\Message';
        \assert(class_exists($messagesClass));

        $formGen = new \Oikaze\Soyokaze\FormGenerator(
            $this->db,
            $this->tmpDir . '/models',
            $this->tmpDir . '/views',
            $this->namespace . '\\models',
        );

        foreach ($formGen->generate($messagesClass) as $file) {
            self::assertTrue($file->write());
        }

        $formPath = $this->tmpDir . '/models/MessageForm.php';
        self::assertFileExists($formPath);
        require_once $formPath;
        $formClass = $this->namespace . '\\models\\MessageForm';
        \assert(class_exists($formClass));
        $formView = $this->tmpDir . '/views/messages/form.php';
        self::assertFileExists($formView);

        // フォームはモデルの rules() を流用する
        $form = new $formClass();
        $form->load(['author' => 'ok', 'body' => 'テスト本文']);
        self::assertTrue($form->validate(), print_r($form->getErrors(), true));
        $form->load(['author' => '']);
        self::assertFalse($form->validate());
        self::assertArrayHasKey('author', $form->getErrors());
    }

    public function testViewGeneratorCreatesTemplateFile(): void
    {
        $generator = new \Oikaze\Soyokaze\ViewGenerator($this->tmpDir . '/views');

        foreach ($generator->generate('site', 'dashboard') as $file) {
            self::assertTrue($file->write());
        }

        $view = $this->tmpDir . '/views/site/dashboard.php';
        self::assertFileExists($view);

        $content = (string) file_get_contents($view);
        self::assertStringContainsString('use Oikaze\\Web\\Html;', $content);

        // レンダリング可能な view（render を通す）
        $viewRenderer = new \Oikaze\Web\View();
        $html = $viewRenderer->renderFile($view, ['name' => 'Oikaze']);
        self::assertStringContainsString('Dashboard', $html);
    }

    public function testControllerGeneratorProducesWorkingController(): void
    {
        $generator = new \Oikaze\Soyokaze\ControllerGenerator(
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );

        foreach ($generator->generate('admin-dashboard', ['index', 'stats']) as $file) {
            self::assertTrue($file->write());
        }

        $controllerPath = $this->tmpDir . '/controllers/AdminDashboardController.php';
        self::assertFileExists($controllerPath);
        require_once $controllerPath;
        $controllerClass = $this->namespace . '\\controllers\\AdminDashboardController';
        \assert(class_exists($controllerClass));

        // アクションが存在する
        self::assertTrue(\method_exists($controllerClass, 'actionIndex'));
        self::assertTrue(\method_exists($controllerClass, 'actionStats'));

        // 対応 view が存在する
        self::assertFileExists($this->tmpDir . '/views/admin-dashboard/index.php');
        self::assertFileExists($this->tmpDir . '/views/admin-dashboard/stats.php');

        // アプリケーション経由で index がレンダリングされる
        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: ['viewPath' => $this->tmpDir . '/views'],
        );
        $response = $app->handle(
            \Oikaze\Web\RequestFactory::create('GET', '/admin-dashboard/index', ['Accept' => 'text/html']),
        );
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    }

    public function testControllerGeneratorRejectsSameNameAsBase(): void
    {
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);

        $generator = new \Oikaze\Soyokaze\ControllerGenerator(
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        $generator->generate('Controller', ['index']);
    }
}
