<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Soyokaze\SpaGenerator;
use PHPUnit\Framework\TestCase;

/**
 * M34: `soyokaze spa` / `new --spa` scaffold generation.
 */
final class SpaGeneratorTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m34-gen-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->tmpDir) . ' 2>/dev/null');
    }

    /** @return list<string> */
    private function write(bool $force = false): array
    {
        $written = [];
        foreach ((new SpaGenerator())->generate([
            'out' => $this->tmpDir,
            'namespace' => 'DemoApp',
            'apiPrefix' => '/api/v1',
        ]) as $file) {
            if ($file->write($force)) {
                $written[] = $file->path;
            }
        }

        return $written;
    }

    public function testGeneratesVanillaScaffold(): void
    {
        $written = $this->write();

        foreach ([
            '/views/spa/app.php',
            '/resources/js/app.js',
            '/resources/js/pages/home.js',
            '/resources/js/pages/about.js',
            '/resources/js/pages/not-found.js',
            '/controllers/api/HealthController.php',
            '/assets/css/spa.css',
            '/assets/SpaAsset.php',
        ] as $suffix) {
            self::assertFileExists($this->tmpDir . $suffix, $suffix);
        }
        // vanilla preset must not generate Node build config
        self::assertFileDoesNotExist($this->tmpDir . '/package.json');
        self::assertGreaterThanOrEqual(8, count($written));
    }

    public function testGeneratedPhpAndJsLint(): void
    {
        $this->write();

        foreach ([
            $this->tmpDir . '/views/spa/app.php',
            $this->tmpDir . '/controllers/api/HealthController.php',
            $this->tmpDir . '/assets/SpaAsset.php',
        ] as $phpFile) {
            exec(\PHP_BINARY . ' -l ' . escapeshellarg($phpFile) . ' 2>&1', $out, $code);
            self::assertSame(0, $code, implode("\n", $out));
        }

        foreach ([
            $this->tmpDir . '/resources/js/app.js',
            $this->tmpDir . '/resources/js/pages/home.js',
            $this->tmpDir . '/resources/js/pages/about.js',
            $this->tmpDir . '/resources/js/pages/not-found.js',
        ] as $jsFile) {
            copy($jsFile, $tmp = sys_get_temp_dir() . '/oikaze-m34-lint.mjs');
            exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $jsOut, $jsCode);
            self::assertSame(0, $jsCode, $jsFile . "\n" . implode("\n", $jsOut));
        }
    }

    public function testGeneratedFilesCarryContentHints(): void
    {
        $this->write();

        $appJs = (string) file_get_contents($this->tmpDir . '/resources/js/app.js');
        self::assertStringContainsString('/api/v1/health', $appJs);
        self::assertStringContainsString('window.OikazeSpa', $appJs);

        $health = (string) file_get_contents($this->tmpDir . '/controllers/api/HealthController.php');
        self::assertStringContainsString('namespace DemoApp\controllers\api', $health);
        self::assertStringContainsString('actionIndex', $health);

        $spaAsset = (string) file_get_contents($this->tmpDir . '/assets/SpaAsset.php');
        self::assertStringContainsString('extends AssetBundle', $spaAsset);
        self::assertStringContainsString("'../resources/js/app.js'", $spaAsset);

        $shell = (string) file_get_contents($this->tmpDir . '/views/spa/app.php');
        self::assertStringContainsString('$bootTag', $shell);       // boot script comes from the runtime vars
        self::assertStringContainsString('$styleTags', $shell);
        self::assertStringContainsString('$scriptTags', $shell);
        self::assertStringContainsString('$mountId', $shell);
    }

    public function testSkipWithoutForceAndOverwriteWithForce(): void
    {
        $first = $this->write();
        self::assertNotEmpty($first);

        $second = $this->write();               // no --force → all skipped
        self::assertSame([], $second);

        $third = $this->write(true);            // --force → all rewritten
        self::assertGreaterThanOrEqual(8, count($third));
    }

    public function testVitePresetAddsBuildConfig(): void
    {
        foreach ((new SpaGenerator())->generate([
            'out' => $this->tmpDir,
            'namespace' => 'ViteApp',
            'preset' => 'vite',
        ]) as $file) {
            $file->write();
        }

        $package = (string) file_get_contents($this->tmpDir . '/package.json');
        self::assertStringContainsString('vite', $package);

        $config = (string) file_get_contents($this->tmpDir . '/vite.config.js');
        self::assertStringContainsString('public/build', $config);

        $snippet = (new SpaGenerator())->configSnippet(['namespace' => 'ViteApp', 'preset' => 'vite']);
        self::assertStringContainsString('manifestFormat', $snippet);
        self::assertStringContainsString("manifest' => __DIR__ . '/public/build/manifest.json'", $snippet);
    }

    public function testVanillaConfigSnippet(): void
    {
        $snippet = (new SpaGenerator())->configSnippet(['namespace' => 'DemoApp', 'apiPrefix' => '/api/v1']);
        self::assertStringContainsString("'shellView' => __DIR__ . '/views/spa/app.php'", $snippet);
        self::assertStringContainsString('DemoApp\assets\SpaAsset::class', $snippet);
        self::assertStringNotContainsString('manifestFormat', $snippet);
        self::assertStringContainsString("'pathPrefixes' => ['/api/v1'", $snippet);
    }

    public function testInvalidPresetAndNamespace(): void
    {
        try {
            (new SpaGenerator())->generate(['preset' => 'webpack']);
            self::fail('invalid preset must throw');
        } catch (InvalidConfigException $e) {
            self::assertStringContainsString('preset', $e->getMessage());
        }

        try {
            (new SpaGenerator())->generate(['namespace' => '9App']);
            self::fail('invalid namespace must throw');
        } catch (InvalidConfigException) {
            self::assertTrue(true);
        }
    }

    public function testNewCommandGeneratesSpaApp(): void
    {
        $dir = $this->tmpDir . '/NewApp';
        $console = new \Oikaze\Console\Application(['new' => \Oikaze\Console\NewCommand::class], envPath: null);
        ob_start();
        $exit = $console->run(['oikaze', 'new', $dir, '--namespace=NewApp', '--spa']);
        $out = (string) ob_get_clean();
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString('SpaAsset', $out);

        // scaffold + embedded spa config in the front controller
        self::assertFileExists($dir . '/views/spa/app.php');
        self::assertFileExists($dir . '/resources/js/app.js');
        self::assertFileExists($dir . '/controllers/api/HealthController.php');
        $frontController = (string) file_get_contents($dir . '/index.php');
        self::assertStringContainsString("'spa' => [", $frontController);
        self::assertStringContainsString('NewApp\\assets\\SpaAsset::class', $frontController);
        self::assertStringContainsString('views/spa/app.php', $frontController);

        // vite preset is validated before any file is written
        ob_start();
        $exit2 = $console->run(['oikaze', 'new', $dir . '2', '--spa=rollup']);
        ob_end_clean();
        self::assertSame(2, $exit2);

        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($this->tmpDir);
    }
}
