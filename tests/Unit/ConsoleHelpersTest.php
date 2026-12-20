<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Command;
use Oikaze\Console\ProgressBar;
use Oikaze\Console\Application as ConsoleApp;
use Oikaze\Console\QueueListenCommand;
use PHPUnit\Framework\TestCase;

/**
 * M28: interactive / formatting helpers on the command base class.
 */
final class ConsoleHelpersTest extends TestCase
{
    /** @var resource|null */
    private $out;

    /** @var resource|null */
    private $err;

    protected function tearDown(): void
    {
        $this->out = null;
        $this->err = null;
    }

    /**
     * A command with test-injected stdout/stderr/input.
     */
    private function command(array $inputLines = []): Command
    {
        $out = $this->out = fopen('php://memory', 'w+b');
        $err = $this->err = fopen('php://memory', 'w+b');
        $queue = new \ArrayIterator($inputLines);

        return new class ($out, $err, $queue) extends Command {
            /**
             * @param resource $out
             * @param resource $err
             */
            public function __construct(
                private $out,
                private $err,
                private \Iterator $queue,
            ) {
            }

            public function name(): string
            {
                return 'test';
            }

            public function describe(): string
            {
                return 'test command';
            }

            /** @return array<string, string> */
            public function options(): array
            {
                return ['--sample=VALUE' => 'sample option', '--force' => 'overwrite things'];
            }

            public function run(array $args): int
            {
                return 0;
            }

            /** @return resource */
            protected function stdout()
            {
                return $this->out;
            }

            /** @return resource */
            protected function stderr()
            {
                return $this->err;
            }

            protected function readLine(): ?string
            {
                return $this->queue->valid() ? $this->queue->current() : null;
            }
        };
    }

    private function outContent(): string
    {
        rewind($this->out);

        return (string) stream_get_contents($this->out);
    }

    private function stderrContent(): string
    {
        rewind($this->err);

        return (string) stream_get_contents($this->err);
    }

    public function testInfoWarnErrorRouting(): void
    {
        $command = $this->command();
        $command->info('to stdout');
        $command->warn('to stderr');
        $command->error('also stderr');

        self::assertSame("to stdout\n", $this->outContent());
        self::assertStringContainsString('to stderr', $this->stderrContent());
        self::assertStringContainsString('also stderr', $this->stderrContent());
    }

    public function testAskUsesDefaultWhenNonInteractive(): void
    {
        $command = $this->command();
        self::assertSame('my-app', $command->ask('App name', 'my-app'));

        $command2 = $this->command(['custom-name']);
        self::assertSame('custom-name', $command2->ask('App name', 'my-app'));
    }

    public function testConfirm(): void
    {
        self::assertTrue($this->command(['y'])->confirm('Drop the database?'));
        self::assertTrue($this->command(['YES'])->confirm('Drop?', false));
        self::assertFalse($this->command(['n'])->confirm('Drop?', true));
        self::assertTrue($this->command([])->confirm('Drop?', true));      // EOF → default
        self::assertFalse($this->command([])->confirm('Drop?', false));
    }

    public function testChoice(): void
    {
        $command = $this->command(['2']);
        self::assertSame('sqlite', $command->choice('Driver', ['mysql', 'sqlite', 'pgsql'], 0));

        $numbered = $this->outContent();
        self::assertStringContainsString('[1] mysql', $numbered);
        self::assertStringContainsString('[3] pgsql', $numbered);

        // by text and by default fallback
        self::assertSame('pgsql', $this->command(['pgsql'])->choice('Driver', ['mysql', 'pgsql']));
        self::assertSame('mysql', $this->command([])->choice('Driver', ['mysql', 'pgsql']));
        self::assertSame('mysql', $this->command(['99'])->choice('Driver', ['mysql', 'pgsql'], 0));
    }

    public function testTable(): void
    {
        $command = $this->command();
        $command->table([
            ['name' => 'Taro', 'count' => 3],
            ['name' => '長い名前のリ', 'age' => 99],
        ]);

        $output = $this->outContent();
        self::assertStringContainsString('name', $output);
        self::assertStringContainsString('Taro', $output);
        self::assertStringContainsString('長い名前のリ', $output);
        self::assertMatchesRegularExpression('/^ *name[^\n]*\n-+\n/', $output);
    }

    public function testTableEmpty(): void
    {
        $this->command()->table([]);
        self::assertSame("(no rows)\n", $this->outContent());
    }

    public function testFormatTableStatic(): void
    {
        $table = Command::formatTable([['a' => 1, 'b' => 2]], ['a', 'b']);
        self::assertStringContainsString('a | b', $table);
        self::assertMatchesRegularExpression('/ 1 \|/', $table);
        self::assertMatchesRegularExpression('/^-+\n/m', $table);
    }

    public function testProgressBar(): void
    {
        $stream = fopen('php://memory', 'w+b');
        $bar = new ProgressBar($stream, 4);
        $bar->start();
        for ($i = 0; $i < 4; $i++) {
            $bar->advance();
        }
        $bar->finish();

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        self::assertStringContainsString('Progress 2/4', $content);
        self::assertStringContainsString('[', $content);
        self::assertStringContainsString('100%', $content);
        self::assertStringEndsWith("\n", $content);
    }

    public function testProgressBarWithoutTotal(): void
    {
        $command = $this->command();
        $bar = $command->progress();
        $bar->advance(3);
        self::assertStringContainsString('Progress 3', $this->outContent());
    }

    public function testOptionsHelpMetadata(): void
    {
        \Oikaze\Base\I18N::setLocale('en');
        $console = new ConsoleApp(['queue/listen' => QueueListenCommand::class], envPath: null);
        ob_start();
        $exit = $console->run(['oikaze', 'queue/listen', '--help']);
        $help = (string) ob_get_clean();
        \Oikaze\Base\I18N::setLocale('ja');

        self::assertSame(0, $exit);
        self::assertStringContainsString('--max-jobs=N', $help);
        self::assertStringContainsString('stop after N processed jobs', $help);
        self::assertStringContainsString('Options:', $help);
    }

    public function testOptionsHelpOmittedWhenUndefined(): void
    {
        $console = new ConsoleApp(['cache/flush' => \Oikaze\Console\CacheFlushCommand::class], envPath: null);
        ob_start();
        $console->run(['oikaze', 'cache/flush', '--help']);
        $help = (string) ob_get_clean();

        self::assertStringNotContainsString('Options:', $help);
    }
}
