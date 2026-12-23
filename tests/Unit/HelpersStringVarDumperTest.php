<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\StringHelper;
use Oikaze\Helpers\VarDumper;
use PHPUnit\Framework\TestCase;

/**
 * M65: StringHelper + VarDumper test.
 */
final class HelpersStringVarDumperTest extends TestCase
{
    public function testByteLengthAndSubstring(): void
    {
        self::assertSame(10, StringHelper::byteLength('日本語a')); // 3×3 + 1
        self::assertSame('日', StringHelper::byteSubstring('日本語', 0, 3));
        self::assertSame('語', StringHelper::byteSubstring('日本語', 6));
    }

    public function testTruncate(): void
    {
        self::assertSame('あいうえお', StringHelper::truncate('あいうえお', 5));
        self::assertSame('あいう…', StringHelper::truncate('あいうえお', 4));
        self::assertSame('あいうえお', StringHelper::truncate('あいうえお', 5, '...'));
        self::assertSame('あ...', StringHelper::truncate('あいうえお', 4, '...'));
        self::assertSame('あい…', StringHelper::truncate('あいうえお', 3));
        self::assertSame('', StringHelper::truncate('あいうえお', 0));
        self::assertSame('short', StringHelper::truncate('short', 10));
    }

    public function testTruncateWords(): void
    {
        self::assertSame('one two three four', StringHelper::truncateWords('one two three four', 4));
        self::assertSame('one two…', StringHelper::truncateWords('one two three four', 2));
        self::assertSame('', StringHelper::truncateWords('one two', 0));
    }

    public function testBasename(): void
    {
        self::assertSame('file.txt', StringHelper::basename('/path/to/file.txt'));
        self::assertSame('ファイル.jpg', StringHelper::basename('C:\\dir\\ファイル.jpg'));
        self::assertSame('file', StringHelper::basename('/path/to/file.txt', '.txt'));
        self::assertSame('dir', StringHelper::basename('/path/to/dir/'));
    }

    public function testStartsWithEndsWithContains(): void
    {
        self::assertTrue(StringHelper::startsWith('post/view', 'post'));
        self::assertFalse(StringHelper::startsWith('post/view', 'view'));
        self::assertTrue(StringHelper::endsWith('file.txt', '.txt'));
        self::assertFalse(StringHelper::endsWith('file.txt', '.jpg'));
        self::assertTrue(StringHelper::contains('hello world', 'lo wo'));
        self::assertFalse(StringHelper::contains('hello', 'xyz'));
    }

    public function testCountWords(): void
    {
        self::assertSame(3, StringHelper::countWords('a b c'));
        self::assertSame(0, StringHelper::countWords('   '));
        self::assertSame(3, StringHelper::countWords("hello\nworld\twide"));
    }

    public function testOrdinalize(): void
    {
        self::assertSame('1st', StringHelper::ordinalize(1));
        self::assertSame('2nd', StringHelper::ordinalize(2));
        self::assertSame('3rd', StringHelper::ordinalize(3));
        self::assertSame('4th', StringHelper::ordinalize(4));
        self::assertSame('11th', StringHelper::ordinalize(11));
        self::assertSame('12th', StringHelper::ordinalize(12));
        self::assertSame('21st', StringHelper::ordinalize(21));
        self::assertSame('111th', StringHelper::ordinalize(111));
    }

    public function testUuid(): void
    {
        $uuid = StringHelper::uuid();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $uuid,
        );
        self::assertNotSame($uuid, StringHelper::uuid());
    }

    public function testFloatToString(): void
    {
        self::assertIsString(StringHelper::floatToString(1.5));
        $restored = (float) StringHelper::floatToString(1.5);

        self::assertSame(1.5, $restored);
    }

    public function testHtmlEncodeDecode(): void
    {
        self::assertSame('a&lt;b&gt;&amp;&#039;c&#039;', StringHelper::htmlEncode('a<b>&\'c\''));
        self::assertSame('a<b>&\'c\'', StringHelper::htmlDecode(StringHelper::htmlEncode('a<b>&\'c\'')));
    }

    public function testSplit(): void
    {
        self::assertSame(['a', 'b', 'c'], StringHelper::split('a, b;c', [',', ';']));
        self::assertSame(['a', 'b', 'c'], StringHelper::split('a,b,c'));
        self::assertSame(['a', '', 'c'], StringHelper::split('a,,c', [','], true, false));
    }

    public function testVarDumperDumpScalars(): void
    {
        self::assertSame('null', VarDumper::dump(null));
        self::assertSame('true', VarDumper::dump(true));
        self::assertSame('1', VarDumper::dump(1));
        self::assertSame("'str\\n'", VarDumper::dump("str\n"));
        self::assertSame('1.5', VarDumper::dump(1.5));
    }

    public function testVarDumperDumpArrayAndObject(): void
    {
        self::assertSame('[]', VarDumper::dump([]));
        self::assertSame("[0 => 'a', 1 => 'b']", VarDumper::dump(['a', 'b']));
        self::assertSame("[name => 'Ada', tags => [x => 'y']]", VarDumper::dump(['name' => 'Ada', 'tags' => ['x' => 'y']]));

        $object = new \stdClass();
        $object->name = 'Ada';

        self::assertStringStartsWith('stdClass object(', VarDumper::dump($object));
        self::assertStringContainsString('name => ' . var_export('Ada', true), VarDumper::dump($object));
    }

    public function testVarDumperDumpHighlight(): void
    {
        $highlighted = VarDumper::dump('<b>', 10, true);

        self::assertStringStartsWith('<pre>', $highlighted);
        self::assertStringEndsWith('</pre>', $highlighted);
        self::assertStringContainsString('&lt;b&gt;', $highlighted);
    }

    public function testVarDumperExportEvaluable(): void
    {
        self::assertSame('1', VarDumper::export(1));
        self::assertSame("'s'", VarDumper::export('s'));
        self::assertSame('true', VarDumper::export(true));
        self::assertSame('1.5', VarDumper::export(1.5));
        self::assertSame('[]', VarDumper::export([]));
        self::assertSame("['a', 'b']", VarDumper::export(['a', 'b']));
        self::assertSame("['name' => 'Ada']", VarDumper::export(['name' => 'Ada']));

        $restored = eval(sprintf('return %s;', VarDumper::export(['a', ['b' => 2]])));

        self::assertSame(['a', ['b' => 2]], $restored);
    }
}
