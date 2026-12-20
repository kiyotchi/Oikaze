<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Soyokaze\TemplateLoader;
use PHPUnit\Framework\TestCase;

final class TemplateLoaderTest extends TestCase
{
    private string $tmpDir;

    private string $cwdBackup;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-tpl-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir . '/templates', 0777, true);
        $this->cwdBackup = (string) getcwd();
        chdir($this->tmpDir);
    }

    protected function tearDown(): void
    {
        chdir($this->cwdBackup);
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($this->tmpDir);
    }

    private function writeTemplate(string $generator, string $name, string $content): void
    {
        $dir = $this->tmpDir . '/templates/soyokaze/' . $generator;
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir . '/' . $name . '.tpl', $content);
    }

    public function testResolutionPrefersAppTemplateOverFrameworkDefault(): void
    {
        // crud/controller.tpl はフレームワーク既定で存在する → アプリ側上書きが解決される
        $this->writeTemplate('crud', 'controller', 'CUSTOM-MARKER');

        $loader = new TemplateLoader([$this->tmpDir . '/templates']);
        self::assertTrue($loader->has('crud', 'controller'));

        $path = (new TemplateLoader([$this->tmpDir . '/templates']))->path('crud', 'controller');
        self::assertStringStartsWith($this->tmpDir, $path);
    }

    public function testFrameworkDefaultIsUsedWhenAppHasNoTemplate(): void
    {
        $loader = TemplateLoader::default();

        self::assertTrue($loader->has('crud', 'controller'));
        self::assertTrue($loader->has('crud', 'index'));
        self::assertFileExists(TemplateLoader::frameworkTemplatesDir() . '/soyokaze/crud/controller.tpl');
    }

    public function testRenderReplacesPlaceholders(): void
    {
        $this->writeTemplate('greeting-group', 'greeting', 'Hello, %name% (%count%)!');

        $out = (new TemplateLoader([$this->tmpDir . '/templates']))->render(
            'greeting-group',
            'greeting',
            ['%name%' => 'Oikaze', '%count%' => '3'],
        );

        self::assertSame('Hello, Oikaze (3)!', $out);
    }

    public function testRenderWithoutPlaceholdersIsIdentity(): void
    {
        $this->writeTemplate('plain-group', 'plain', 'just %text%, no processing');

        self::assertSame(
            'just %text%, no processing',
            (new TemplateLoader([$this->tmpDir . '/templates']))->render('plain-group', 'plain'),
        );
    }

    public function testMissingTemplateThrows(): void
    {
        $this->expectException(InvalidConfigException::class);

        (new TemplateLoader([$this->tmpDir . '/templates']))->render('crud', 'not-there');
    }

    public function testDefaultFallsBackToFrameworkDirectory(): void
    {
        $loader = TemplateLoader::default();
        $this->expectException(InvalidConfigException::class);
        $loader->path('crud', 'definitely/not/a/real/template');
    }
}
