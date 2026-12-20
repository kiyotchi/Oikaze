<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Console\Application as ConsoleApplication;
use Oikaze\Console\SoyokazeCommand;
use Oikaze\Db\Migrator;
use Oikaze\Soyokaze\MigrationGenerator;
use PHPUnit\Framework\TestCase;

/**
 * M27: `soyokaze migration` skeleton generation.
 */
final class MigrationGeneratorTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m27-gen-' . bin2hex(random_bytes(4));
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
        }
    }

    public function testGeneratesVersionedSkeleton(): void
    {
        $generator = new MigrationGenerator($this->tmpDir);
        $file = $generator->generate('create_post_tags');

        self::assertMatchesRegularExpression('#^' . preg_quote($this->tmpDir, '#') . '/M\d{12}_create_post_tags\.php$#', $file->path);
        self::assertTrue($file->write());
        self::assertFileExists($file->path);

        $version = basename($file->path, '.php');
        self::assertStringContainsString("final class {$version} extends \\Oikaze\\Db\\Migration", $file->content);
    }

    public function testGeneratedSkeletonIsAppliedByMigrator(): void
    {
        $file = (new MigrationGenerator($this->tmpDir))->generate('add_widget_column');
        $file->write();

        $version = basename($file->path, '.php');
        require $file->path;
        self::assertTrue(class_exists($version, false));

        $migrator = new Migrator(new \Oikaze\Db\Connection(['dsn' => 'sqlite::memory:']), $this->tmpDir);
        self::assertSame([$version], $migrator->up());
        self::assertSame([$version], $migrator->down());
        self::assertSame([], $migrator->getAppliedVersions());
    }

    public function testNameSanitization(): void
    {
        $file = (new MigrationGenerator($this->tmpDir))->generate('Create Post-Tags!');
        self::assertStringEndsWith('_create_post_tags.php', $file->path);

        $this->expectException(InvalidConfigException::class);
        (new MigrationGenerator($this->tmpDir))->generate('///');
    }

    public function testConsoleCommandDispatch(): void
    {
        $console = new ConsoleApplication(['soyokaze' => SoyokazeCommand::class], envPath: null);
        ob_start();
        $exit = $console->run(['oikaze', 'soyokaze', 'migration', '--name=create widgets', '--migrations=' . $this->tmpDir]);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit);
        self::assertMatchesRegularExpression('/M\d{12}_create_widgets\.php/', $out);

        $matching = glob($this->tmpDir . '/M*_create_widgets.php') ?: [];
        self::assertCount(1, $matching);

        // existing files are skipped unless --force
        ob_start();
        $exit = $console->run(['oikaze', 'soyokaze', 'migration', '--name=create widgets', '--migrations=' . $this->tmpDir, '--force']);
        ob_end_clean();
        self::assertSame(0, $exit);
    }
}
