<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\Console;
use Oikaze\Helpers\FormatConverter;
use PHPUnit\Framework\TestCase;

/**
 * M69: Console + FormatConverter test.
 */
final class HelpersConsoleFormatConverterTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir() . '/oikaze-console-' . uniqid();
        mkdir($this->tmp, 0777, true);
        file_put_contents($this->tmp . '/stdin', "\n");
        Console::setStreams(fopen($this->tmp . '/stdin', 'rb'), fopen('php://memory', 'wb'), fopen('php://memory', 'wb'));
    }

    protected function tearDown(): void
    {
        Console::resetStreams();
        @unlink($this->tmp . '/stdin');
        @rmdir($this->tmp);
        parent::tearDown();
    }

    public function testAnsiFormatAndEscapes(): void
    {
        self::assertSame("\x1B[31mError\x1B[0m", Console::ansiFormat('Error', [Console::FG_RED]));
        self::assertSame("\x1B[0mplain\x1B[0m", Console::ansiFormat('plain'));
        self::assertSame("\x1B[1m", Console::beginAnsiFormat([Console::BOLD]));
        self::assertSame("\x1B[0m", Console::endAnsiFormat());
    }

    public function testOutputErrorAndInputWithInjectedStreams(): void
    {
        $stdout = fopen('php://memory', 'wb');
        $stderr = fopen('php://memory', 'wb');
        file_put_contents($this->tmp . '/stdin', "x\n");
        Console::setStreams(fopen($this->tmp . '/stdin', 'rb'), $stdout, $stderr);

        Console::output('hello');
        Console::error('oops');

        rewind($stdout);
        rewind($stderr);

        self::assertStringStartsWith('hello', (string) stream_get_contents($stdout));
        self::assertStringStartsWith('oops', (string) stream_get_contents($stderr));
    }

    public function testPromptAndConfirmUseDefaultsOnEmptyInput(): void
    {
        self::assertSame('fallback', Console::prompt('Name?', 'fallback'));
        self::assertNull(Console::prompt('Name?'));
        self::assertFalse(Console::confirm('Proceed?', false));
        self::assertTrue(Console::confirm('Proceed?', true));
        self::assertNull(Console::select('Pick', ['a' => 'Apple'], null));
        self::assertSame('a', Console::select('Pick', ['a' => 'Apple'], 'a'));
    }

    public function testPromptReadsProvidedAnswer(): void
    {
        file_put_contents($this->tmp . '/stdin', "ada\n");
        Console::setStreams(fopen($this->tmp . '/stdin', 'rb'), fopen('php://memory', 'wb'), fopen('php://memory', 'wb'));

        self::assertSame('ada', Console::prompt('Name?', 'fallback'));
    }

    public function testPhpToIcu(): void
    {
        self::assertSame('yyyy-MM-dd HH:mm:ss', FormatConverter::convertDatePhpToIcu('Y-m-d H:i:s'));
        self::assertSame('yyyy-MM-dd', FormatConverter::convertDatePhpToIcu('Y-m-d'));
        self::assertSame('d', FormatConverter::convertDatePhpToIcu('j'));
    }

    public function testIcuToPhp(): void
    {
        self::assertSame('Y-m-d', FormatConverter::convertDateIcuToPhp('yyyy-MM-dd'));
        self::assertSame('Y-m-d H:i:s', FormatConverter::convertDateIcuToPhp('yyyy-MM-dd HH:mm:ss'));
        // Round trip: date() of an ICU pattern converts to a usable PHP pattern.
        $php = FormatConverter::convertDateIcuToPhp('yy/MM');

        self::assertNotSame('yy/MM', $php);
    }

    public function testLiteralEscaping(): void
    {
        self::assertSame("'q'", FormatConverter::convertDatePhpToIcu('q'));
        self::assertStringEndsWith('-', FormatConverter::convertDateIcuToPhp('y-'));
    }
}
