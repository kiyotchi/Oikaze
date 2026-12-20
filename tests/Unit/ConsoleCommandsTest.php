<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application;
use PHPUnit\Framework\TestCase;

final class ConsoleCommandsTest extends TestCase
{
    protected function setUp(): void
    {
        \Oikaze\Base\I18N::setLocale('en');
    }

    protected function tearDown(): void
    {
        \Oikaze\Base\I18N::reset();
    }

    public function testListShowsAllCommandsWithDescriptions(): void
    {
        ob_start();
        $exit = $this->console()->run(['oikaze', 'list']);
        $out = ob_get_clean();

        self::assertSame(0, $exit);
        foreach (['serve', 'db/create', 'db/drop', 'db/migrate', 'asset/build', 'cache/flush', 'user/create', 'queue/listen', 'queue/run', 'queue/retry', 'queue/prune'] as $name) {
            self::assertStringContainsString($name, $out);
        }
        self::assertStringContainsString('Run the queue worker loop', $out);
    }

    public function testUnknownCommandExitsWithUsageCode(): void
    {
        $console = $this->console();

        self::assertSame(2, $console->run(['oikaze', 'definitely/not/a/command']));
    }

    public function testHelpFlagPrintsDescription(): void
    {
        ob_start();
        $exit = $this->console()->run(['oikaze', 'cache/flush', '--help']);
        $out = ob_get_clean();

        self::assertSame(0, $exit);
        self::assertStringContainsString('Delete cache files', $out);

        // --help does not execute: path unchanged
        ob_start();
        $exit2 = $this->console()->run(['oikaze', 'cache/flush', '-h', '--path=' . sys_get_temp_dir() . '/nonexistent-cache']);
        $out2 = ob_get_clean();
        self::assertSame(0, $exit2);
    }

    public function testCacheFlushRemovesFiles(): void
    {
        $dir = sys_get_temp_dir() . '/oikaze-flush-' . bin2hex(random_bytes(4));
        mkdir($dir . '/nested', 0777, true);
        file_put_contents($dir . '/a.txt', 'x');
        file_put_contents($dir . '/nested/b.txt', 'x');

        ob_start();
        $exit = $this->console()->run(['oikaze', 'cache/flush', '--path=' . $dir]);
        $out = ob_get_clean();

        self::assertSame(0, $exit);
        self::assertStringContainsString('Removed 2 file(s)', $out);
        self::assertFalse(is_file($dir . '/a.txt'));
    }

    private function console(): Application
    {
        return new Application([
            'serve' => \Oikaze\Console\ServeCommand::class,
            'db/create' => \Oikaze\Console\DbCreateCommand::class,
            'db/drop' => \Oikaze\Console\DbDropCommand::class,
            'db/migrate' => \Oikaze\Console\MigrateCommand::class,
            'asset/build' => \Oikaze\Console\AssetBuildCommand::class,
            'cache/flush' => \Oikaze\Console\CacheFlushCommand::class,
            'user/create' => \Oikaze\Console\UserCreateCommand::class,
            'queue/listen' => \Oikaze\Console\QueueListenCommand::class,
            'queue/run' => \Oikaze\Console\QueueRunCommand::class,
            'queue/retry' => \Oikaze\Console\QueueRetryCommand::class,
            'queue/prune' => \Oikaze\Console\QueuePruneCommand::class,
        ]);
    }
}
