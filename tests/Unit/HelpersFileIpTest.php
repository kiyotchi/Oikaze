<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\FileHelper;
use Oikaze\Helpers\Ip;
use PHPUnit\Framework\TestCase;

/**
 * M67: FileHelper + Ip test.
 */
final class HelpersFileIpTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir() . '/oikaze-fh-' . uniqid();
        mkdir($this->tmp, 0777, true);
    }

    protected function tearDown(): void
    {
        FileHelper::removeDirectory($this->tmp);
        parent::tearDown();
    }

    public function testNormalizePath(): void
    {
        self::assertSame('/a/b/c', FileHelper::normalizePath('/a\\b//c'));
        self::assertSame('/a/c', FileHelper::normalizePath('/a/b/../c'));
        self::assertSame('/a', FileHelper::normalizePath('/a/b/c/../../'));
        self::assertSame('../x', FileHelper::normalizePath('../x'));
        self::assertSame('/x', FileHelper::normalizePath('/../x'));
    }

    public function testCreateAndRemoveDirectory(): void
    {
        $nested = $this->tmp . '/a/b/c';

        self::assertTrue(FileHelper::createDirectory($nested));
        self::assertDirectoryExists($nested);
        self::assertTrue(FileHelper::createDirectory($nested)); // idempotent
        FileHelper::removeDirectory($nested);
        self::assertDirectoryDoesNotExist($nested);
    }

    public function testFindFiles(): void
    {
        FileHelper::createDirectory($this->tmp . '/sub');
        file_put_contents($this->tmp . '/a.php', '<?php');
        file_put_contents($this->tmp . '/b.txt', 'x');
        file_put_contents($this->tmp . '/sub/c.php', '<?php');

        $all = FileHelper::findFiles($this->tmp);
        self::assertStringEndsWith('sub/c.php', $all[count($all) - 1]);

        $phpOnly = FileHelper::findFiles($this->tmp, ['only' => ['*.php']]);
        self::assertSame(2, count($phpOnly));

        $topOnly = FileHelper::findFiles($this->tmp, ['only' => ['*.php'], 'recursive' => false]);
        self::assertSame(1, count($topOnly));

        $filtered = FileHelper::findFiles($this->tmp, [
            'except' => ['*.txt'],
            'filter' => fn (string $relative): bool => !str_contains($relative, '/'),
        ]);
        self::assertSame(1, count($filtered));
    }

    public function testCopyDirectory(): void
    {
        FileHelper::createDirectory($this->tmp . '/src/sub');
        file_put_contents($this->tmp . '/src/a.php', 'a');
        file_put_contents($this->tmp . '/src/b.txt', 'b');
        file_put_contents($this->tmp . '/src/sub/c.php', 'c');

        $copied = FileHelper::copyDirectory($this->tmp . '/src', $this->tmp . '/dst', ['only' => ['*.php']]);

        self::assertSame(2, $copied);
        self::assertFileExists($this->tmp . '/dst/a.php');
        self::assertFileExists($this->tmp . '/dst/sub/c.php');
        self::assertFileDoesNotExist($this->tmp . '/dst/b.txt');
    }

    public function testMimeTypes(): void
    {
        file_put_contents($this->tmp . '/x.json', '{"a":1}');

        self::assertSame('application/json', FileHelper::getMimeTypeByExtension('x.json'));
        self::assertSame('application/json', FileHelper::getMimeTypeByExtension('X.JSON'));
        self::assertSame('image/png', FileHelper::getMimeTypeByExtension('nope.png'));
        self::assertNull(FileHelper::getMimeTypeByExtension('unknown.bin'));
        self::assertSame('application/json', FileHelper::getMimeType($this->tmp . '/x.json'));
        self::assertSame(['json'], FileHelper::getExtensionsByMimeType('application/json'));
    }

    public function testLocalize(): void
    {
        file_put_contents($this->tmp . '/messages-fr.php', '<?php');
        file_put_contents($this->tmp . '/messages.php', '<?php');

        self::assertStringEndsWith('messages-fr.php', FileHelper::localize($this->tmp . '/messages.php', 'fr'));
        // 'fr-FR' falls back to the existing 'fr' suffix file.
        self::assertStringEndsWith('messages-fr.php', FileHelper::localize($this->tmp . '/messages.php', 'fr-FR'));
        FileHelper::removeDirectory($this->tmp);
        self::assertStringEndsWith('messages.php', FileHelper::localize($this->tmp . '/messages.php', 'fr'));
    }

    public function testIpInRange(): void
    {
        self::assertTrue(Ip::inRange('192.168.1.10', '192.168.1.*'));
        self::assertFalse(Ip::inRange('192.168.2.10', '192.168.1.*'));
        self::assertTrue(Ip::inRange('10.0.2.3', '10.0.0.0/8'));
        self::assertFalse(Ip::inRange('11.0.0.1', '10.0.0.0/8'));
        self::assertTrue(Ip::inRange('192.168.1.1', '192.168.1.1'));
        self::assertTrue(Ip::inRange('10.0.0.1', ['192.168.1.1', '10.0.0.0/8']));
        self::assertFalse(Ip::inRange(null, '10.0.0.0/8'));
        self::assertFalse(Ip::inRange('not-an-ip', '10.0.0.0/8'));
        self::assertFalse(Ip::inRange('192.168.1.1', null));
        self::assertTrue(Ip::inRange('10.0.0.1', '0.0.0.0/0'));
    }

    public function testIpV6RangeAndExpand(): void
    {
        self::assertTrue(Ip::inRange('2001:db8::1', '2001:db8::/32'));
        self::assertFalse(Ip::inRange('2001:db9::1', '2001:db8::/32'));
        self::assertSame('2001:0db8:0000:0000:0000:0000:0000:0001', Ip::expandIPv6('2001:db8::1'));
        self::assertNull(Ip::expandIPv6('192.168.1.1'));
        self::assertNull(Ip::expandIPv6('bad'));
    }

    public function testIpToLong(): void
    {
        self::assertSame(3232235778, Ip::toLong('192.168.1.2'));
        self::assertNull(Ip::toLong('bad'));
        self::assertNull(Ip::toLong('2001:db8::1'));
    }

    public function testIpGetUserIP(): void
    {
        self::assertSame('10.1.2.3', Ip::getUserIP(['REMOTE_ADDR' => '10.1.2.3']));
        self::assertNull(Ip::getUserIP([]));
    }
}
