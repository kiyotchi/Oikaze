<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Oikaze\Base\InvalidConfigException;
use Oikaze\Console\Application as ConsoleApplication;
use Oikaze\Console\SoyokazeCommand;
use Oikaze\Soyokaze\ModuleGenerator;
use Oikaze\Web\Application;
use PHPUnit\Framework\TestCase;

final class ModuleGeneratorTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-module-' . bin2hex(random_bytes(5));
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

    /**
     * @param list<string> $args
     * @return array{int, string}
     */
    private function runModuleCommand(array $args): array
    {
        $console = new ConsoleApplication(['soyokaze' => SoyokazeCommand::class], envPath: null);
        ob_start();
        $exit = $console->run(['oikaze', 'soyokaze', 'module', ...$args]);
        $out = (string) ob_get_clean();

        return [$exit, $out];
    }

    public function testGenerateSingleModuleFiles(): void
    {
        $generator = new ModuleGenerator();
        $files = $generator->generate('admin', [
            'namespace' => 'TestApp',
            'out' => $this->tmpDir,
        ]);

        $paths = array_map(static fn ($f): string => $f->path, $files);
        self::assertSame([
            $this->tmpDir . '/modules/admin/AdminModule.php',
            $this->tmpDir . '/modules/admin/controllers/DefaultController.php',
            $this->tmpDir . '/modules/admin/views/default/index.php',
            $this->tmpDir . '/modules/admin/views/layouts/main.php',
        ], $paths);

        foreach ($files as $file) {
            self::assertTrue($file->write());
        }

        $module = (string) file_get_contents($this->tmpDir . '/modules/admin/AdminModule.php');
        self::assertStringContainsString('namespace TestApp\\modules\\admin;', $module);
        self::assertStringContainsString('class AdminModule extends Module', $module);
        self::assertStringContainsString("public string \$controllerNamespace = 'TestApp\\modules\\admin\\controllers';", $module);
        self::assertStringContainsString("public ?string \$layout = 'main';", $module);
        self::assertStringContainsString("public string \$defaultController = 'default';", $module);

        $controller = (string) file_get_contents($this->tmpDir . '/modules/admin/controllers/DefaultController.php');
        self::assertStringContainsString('namespace TestApp\\modules\\admin\\controllers;', $controller);
        self::assertStringContainsString('class DefaultController extends Controller', $controller);
        self::assertStringContainsString("\$this->render('index', ['moduleId' => 'admin'])", $controller);

        $index = (string) file_get_contents($this->tmpDir . '/modules/admin/views/default/index.php');
        self::assertStringContainsString('Admin Module', $index);
        $layout = (string) file_get_contents($this->tmpDir . '/modules/admin/views/layouts/main.php');
        self::assertStringContainsString('Admin Module', $layout);
        self::assertStringContainsString('<?= $content ?>', $layout);

        foreach ([
            'modules/admin/AdminModule.php',
            'modules/admin/controllers/DefaultController.php',
            'modules/admin/views/default/index.php',
            'modules/admin/views/layouts/main.php',
        ] as $relative) {
            $lint = \exec(
                \escapeshellarg(\PHP_BINARY) . ' -l ' . \escapeshellarg($this->tmpDir . '/' . $relative) . ' 2>&1',
                $out,
                $code,
            );
            self::assertSame(0, $code, $relative . ': ' . implode("\n", $out));
        }
    }

    public function testGeneratedModuleWorksWithApplication(): void
    {
        $namespace = 'Oikaze\\Tests\\Generated\\Mod' . bin2hex(random_bytes(4));
        $generator = new ModuleGenerator();
        $files = $generator->generate('admin', ['namespace' => $namespace, 'out' => $this->tmpDir]);
        foreach ($files as $file) {
            self::assertTrue($file->write());
        }

        require_once $this->tmpDir . '/modules/admin/AdminModule.php';
        require_once $this->tmpDir . '/modules/admin/controllers/DefaultController.php';
        $moduleClass = $namespace . '\\modules\\admin\\AdminModule';
        self::assertTrue(class_exists($moduleClass));

        $app = new Application('app\\controllers', [
            'viewPath' => \dirname(__DIR__, 2) . '/views',
            'modules' => [
                'admin' => [
                    'class' => $moduleClass,
                    'basePath' => $this->tmpDir . '/modules/admin',
                ],
            ],
        ]);

        $response = $app->handle(new ServerRequest('GET', '/admin'));
        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringContainsString('Admin Module', $body);
        self::assertStringContainsString('Module ID: <code>admin</code>', $body);
        self::assertStringContainsString('<!doctype html>', $body); // module layout
    }

    public function testGenerateWithCustomAndNullLayout(): void
    {
        $generator = new ModuleGenerator();

        $files = $generator->generate('admin', [
            'namespace' => 'App',
            'out' => $this->tmpDir,
            'layout' => 'panel',
        ]);
        $paths = array_map(static fn ($f): string => $f->path, $files);
        self::assertContains($this->tmpDir . '/modules/admin/views/layouts/panel.php', $paths);
        $module = (string) $files[0]->content;
        self::assertStringContainsString("public ?string \$layout = 'panel';", $module);

        $files = $generator->generate('plain', [
            'namespace' => 'App',
            'out' => $this->tmpDir,
            'layout' => null,
        ]);
        $module = (string) $files[0]->content;
        self::assertStringContainsString('public ?string $layout = null;', $module);
    }

    public function testGenerateNestedModuleAndMissingAncestor(): void
    {
        $generator = new ModuleGenerator();
        $files = $generator->generate('admin/shop', [
            'namespace' => 'App',
            'out' => $this->tmpDir,
        ]);

        $paths = array_map(static fn ($f): string => $f->path, $files);
        self::assertSame([
            $this->tmpDir . '/modules/admin/AdminModule.php',
            $this->tmpDir . '/modules/admin/shop/ShopModule.php',
            $this->tmpDir . '/modules/admin/shop/controllers/DefaultController.php',
            $this->tmpDir . '/modules/admin/shop/views/default/index.php',
            $this->tmpDir . '/modules/admin/shop/views/layouts/main.php',
        ], $paths);

        $ancestor = (string) $files[0]->content;
        self::assertStringContainsString('namespace App\\modules\\admin;', $ancestor);
        self::assertStringContainsString('class AdminModule extends Module', $ancestor);
        self::assertStringContainsString('public ?string $layout = null;', $ancestor);

        $shop = (string) $files[1]->content;
        self::assertStringContainsString('namespace App\\modules\\admin\\shop;', $shop);
        self::assertStringContainsString('class ShopModule extends Module', $shop);
        self::assertStringContainsString("public string \$controllerNamespace = 'App\\modules\\admin\\shop\\controllers';", $shop);

        $controller = (string) $files[2]->content;
        self::assertStringContainsString('namespace App\\modules\\admin\\shop\\controllers;', $controller);
        self::assertStringContainsString("'moduleId' => 'admin/shop'", $controller);
    }

    public function testExistingAncestorIsNotRegenerated(): void
    {
        $generator = new ModuleGenerator();
        $ancestorFile = $this->tmpDir . '/modules/admin/AdminModule.php';
        @mkdir(\dirname($ancestorFile), 0777, true);
        file_put_contents($ancestorFile, "<?php // existing\n");

        $files = $generator->generate('admin/shop', ['namespace' => 'App', 'out' => $this->tmpDir]);
        $paths = array_map(static fn ($f): string => $f->path, $files);

        self::assertNotContains($ancestorFile, $paths);
        self::assertContains($this->tmpDir . '/modules/admin/shop/ShopModule.php', $paths);
        self::assertSame("<?php // existing\n", file_get_contents($ancestorFile));
    }

    public function testHyphenatedModuleIdIsPsr4Friendly(): void
    {
        $files = (new ModuleGenerator())->generate('admin-console', [
            'namespace' => 'App',
            'out' => $this->tmpDir,
        ]);

        $paths = array_map(static fn ($f): string => $f->path, $files);
        self::assertSame($this->tmpDir . '/modules/admin_console/AdminConsoleModule.php', $paths[0]);

        $module = (string) $files[0]->content;
        self::assertStringContainsString('namespace App\\modules\\admin_console;', $module);
        self::assertStringContainsString('class AdminConsoleModule extends Module', $module);
        self::assertStringContainsString("'App\\modules\\admin_console\\controllers'", $module);
    }

    public function testInvalidIdsAndLayoutAreRejected(): void
    {
        $generator = new ModuleGenerator();

        foreach (['', 'Admin', 'admin/shop!', 'admin//shop', 'admin/shop/'] as $invalid) {
            try {
                $generator->generate($invalid, ['out' => $this->tmpDir]);
                self::fail('Expected InvalidConfigException for id "' . $invalid . '"');
            } catch (InvalidConfigException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(InvalidConfigException::class);
        $generator->generate('admin', ['out' => $this->tmpDir, 'layout' => '../evil']);
    }

    public function testConfigSnippetSingleAndNested(): void
    {
        $generator = new ModuleGenerator();

        $single = $generator->configSnippet('admin', ['namespace' => 'App']);
        $expected = implode("\n", [
            "        'modules' => [",
            "            'admin' => [",
            "                'class' => \\App\\modules\\admin\\AdminModule::class,",
            "                'basePath' => __DIR__ . '/modules/admin',",
            "            ],",
            "        ],",
        ]);
        self::assertSame($expected, $single);

        $nested = $generator->configSnippet('admin/shop', ['namespace' => 'TestApp']);
        $expectedNested = implode("\n", [
            "        'modules' => [",
            "            'admin' => [",
            "                'class' => \\TestApp\\modules\\admin\\AdminModule::class,",
            "                'basePath' => __DIR__ . '/modules/admin',",
            "                'modules' => [",
            "                    'shop' => [",
            "                        'class' => \\TestApp\\modules\\admin\\shop\\ShopModule::class,",
            "                        'basePath' => __DIR__ . '/modules/admin/shop',",
            "                    ],",
            "                ],",
            "            ],",
            "        ],",
        ]);
        self::assertSame($expectedNested, $nested);

        $combined = $generator->configSnippet(['admin', 'admin/shop', 'api'], ['namespace' => 'App']);
        self::assertStringContainsString("'admin' => [", $combined);
        self::assertStringContainsString("'shop' => [", $combined);
        self::assertStringContainsString("'api' => [", $combined);
        self::assertSame(1, substr_count($combined, "'admin' => ["));
    }

    public function testSoyokazeModuleCommandGeneratesAndPrintsConfig(): void
    {
        [$exit, $out] = $this->runModuleCommand([
            '--id=admin',
            '--out=' . $this->tmpDir,
            '--namespace=TestApp',
        ]);

        self::assertSame(0, $exit, $out);
        self::assertFileExists($this->tmpDir . '/modules/admin/AdminModule.php');
        self::assertFileExists($this->tmpDir . '/modules/admin/controllers/DefaultController.php');
        self::assertFileExists($this->tmpDir . '/modules/admin/views/default/index.php');
        self::assertFileExists($this->tmpDir . '/modules/admin/views/layouts/main.php');
        self::assertStringContainsString("'modules' => [", $out);
        self::assertStringContainsString('\\TestApp\\modules\\admin\\AdminModule::class', $out);
        self::assertStringContainsString("'basePath' => __DIR__ . '/modules/admin'", $out);
    }

    public function testSoyokazeModuleCommandSupportsNestedAndLayout(): void
    {
        [$exit, $out] = $this->runModuleCommand([
            '--id=admin/shop',
            '--out=' . $this->tmpDir,
            '--namespace=TestApp',
            '--layout=panel',
        ]);

        self::assertSame(0, $exit, $out);
        self::assertFileExists($this->tmpDir . '/modules/admin/AdminModule.php');
        self::assertFileExists($this->tmpDir . '/modules/admin/shop/ShopModule.php');
        self::assertFileExists($this->tmpDir . '/modules/admin/shop/views/layouts/panel.php');
        $module = (string) file_get_contents($this->tmpDir . '/modules/admin/shop/ShopModule.php');
        self::assertStringContainsString("public ?string \$layout = 'panel';", $module);
        self::assertStringContainsString("'shop' => [", $out);
    }

    public function testSoyokazeModuleCommandSkipsExistingUnlessForce(): void
    {
        [$exit1] = $this->runModuleCommand(['--id=admin', '--out=' . $this->tmpDir, '--namespace=TestApp']);
        self::assertSame(0, $exit1);
        $file = $this->tmpDir . '/modules/admin/AdminModule.php';
        file_put_contents($file, "<?php // custom\n");

        [$exit2, $out2] = $this->runModuleCommand(['--id=admin', '--out=' . $this->tmpDir, '--namespace=TestApp']);
        self::assertSame(0, $exit2);
        self::assertStringContainsString('AdminModule.php', $out2);
        self::assertSame("<?php // custom\n", file_get_contents($file));

        [$exit3] = $this->runModuleCommand([
            '--id=admin',
            '--out=' . $this->tmpDir,
            '--namespace=TestApp',
            '--force',
        ]);
        self::assertSame(0, $exit3);
        self::assertStringContainsString('class AdminModule extends Module', (string) file_get_contents($file));
    }

    public function testSoyokazeModuleCommandRejectsInvalidOrMissingId(): void
    {
        [$exit] = $this->runModuleCommand(['--id=Bad', '--out=' . $this->tmpDir]);
        self::assertSame(2, $exit);

        [$exitMissing] = $this->runModuleCommand(['--out=' . $this->tmpDir]);
        self::assertSame(2, $exitMissing);
    }
}
