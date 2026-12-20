<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\UploadedFile as PsrUploadedFile;
use Oikaze\Testing\TestCase as OikazeTestCase;
use Oikaze\Storage\LocalFilesystemAdapter;
use Oikaze\Storage\Storage;
use Oikaze\Storage\StorageMiddleware;
use Oikaze\Web\UploadedFile;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M46: Storage facade — disk registry, public URL, middleware serving and
 * UploadedFile::storeAs/store.
 */
final class StorageTest extends OikazeTestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/oikaze-m46-' . bin2hex(random_bytes(4));
        Storage::reset();
        Storage::configure(['local' => $this->root]);
    }

    protected function tearDown(): void
    {
        Storage::reset();
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testPutGetExistsDeleteCycle(): void
    {
        $disk = Storage::disk('local');
        self::assertTrue($disk->put('reports/a.txt', "line1\nline2"));
        self::assertSame("line1\nline2", $disk->get('reports/a.txt'));
        self::assertTrue($disk->exists('reports/a.txt'));
        self::assertTrue(Storage::exists('reports/a.txt'));
        self::assertTrue(Storage::missing('reports/nope.txt'));
        self::assertFalse($disk->get('reports/nope.txt') !== null);

        self::assertTrue($disk->copy('reports/a.txt', 'reports/copy.txt'));
        self::assertTrue($disk->move('reports/copy.txt', 'reports/moved.txt'));
        self::assertTrue($disk->exists('reports/moved.txt'));
        self::assertFalse($disk->exists('reports/copy.txt'));

        self::assertTrue($disk->delete('reports/moved.txt'));
        self::assertFalse($disk->exists('reports/moved.txt'));
    }

    public function testPublicUrlMappingAndMiddlewareServing(): void
    {
        $disk = Storage::disk('local');
        self::assertTrue($disk->put('public/avatar.png', 'PNGDATA'));
        self::assertTrue(Storage::put('private/safe.txt', 'secret'));

        // private files have no public URL
        self::assertNull(Storage::url('private/safe.txt'));
        self::assertSame('/storage/avatar.png', Storage::url('public/avatar.png'));
        self::assertNull(Storage::url('outside.txt'));

        // middleware serves the public file and rejects traversal/private files
        $middleware = new StorageMiddleware($this->root);
        $next = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \Nyholm\Psr7\Response(404);
            }
        };

        $served = $middleware->process(new ServerRequest('GET', '/storage/avatar.png'), $next);
        self::assertSame(200, $served->getStatusCode());
        self::assertSame('PNGDATA', (string) $served->getBody());
        self::assertStringContainsString('image/png', $served->getHeaderLine('Content-Type'));

        $missing = $middleware->process(new ServerRequest('GET', '/storage/private/safe.txt'), $next);
        self::assertSame(404, $missing->getStatusCode());
        $traversal = $middleware->process(new ServerRequest('GET', '/storage/../app/private.txt'), $next);
        self::assertSame(404, $traversal->getStatusCode());
    }

    public function testCustomDiskRegistration(): void
    {
        $alt = $this->root . '-alt';
        Storage::setDisk('archive', new LocalFilesystemAdapter($alt));
        Storage::put('local-root.txt', 'a');

        $archive = Storage::disk('archive');
        $archive->put('q1/z.txt', 'z');

        self::assertFileExists($alt . '/q1/z.txt');
        self::assertFileDoesNotExist($this->root . '/q1/z.txt');
        exec('rm -rf ' . escapeshellarg($alt));
    }

    public function testUnknownDiskThrows(): void
    {
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        Storage::disk('s3');
    }

    private function upload(string $content, string $filename = 'photo.jpg'): UploadedFile
    {
        $stream = fopen('php://memory', 'w+b') ?: throw new \RuntimeException();
        fwrite($stream, $content);
        rewind($stream);

        return new UploadedFile(new PsrUploadedFile($stream, strlen($content), \UPLOAD_ERR_OK, $filename, 'image/jpeg'));
    }

    public function testUploadedFileStoreAsAndStore(): void
    {
        $storedPath = $this->upload('JPEGBYTES')->storeAs('public/avatars/user-1.jpg');
        self::assertSame('public/avatars/user-1.jpg', $storedPath);
        self::assertSame('JPEGBYTES', (string) Storage::get('public/avatars/user-1.jpg'));
        self::assertSame('/storage/avatars/user-1.jpg', Storage::url($storedPath));

        $autoPath = $this->upload('AUTO', 'doc.pdf')->store('docs');
        self::assertMatchesRegularExpression('#^docs/u[a-f0-9]+\.pdf$#', $autoPath);
        self::assertSame('AUTO', (string) Storage::get($autoPath));
    }

    public function testUploadedFileErrorStopsStore(): void
    {
        $failed = new UploadedFile(
            new PsrUploadedFile(fopen('php://memory', 'r+') ?: throw new \RuntimeException(), 0, \UPLOAD_ERR_PARTIAL),
        );
        try {
            $failed->storeAs('public/x.jpg');
            self::fail('failed uploads must not be stored');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('Upload failed', $e->getMessage());
        }
        self::assertTrue(Storage::missing('public/x.jpg'));
    }

    /** 監査修正: パストラバーサル(..・絶対パス・null バイト)はすべて拒否 */
    public function testTraversalPathsAreRejected(): void
    {
        $disk = Storage::disk('local');
        $disk->put('reports/a.txt', 'x'); // normal relative path still works

        foreach ([
            '../evil.txt', 'reports/../../evil.txt', '/etc/passwd', "..\0hidden",
        ] as $bad) {
            try {
                $disk->put($bad, 'x');
                self::fail("put() must reject \"$bad\"");
            } catch (\InvalidArgumentException) {
            }
            try {
                $disk->get($bad);
                self::fail("get() must reject \"$bad\"");
            } catch (\InvalidArgumentException) {
            }
        }

        self::assertTrue($disk->exists('reports/a.txt'));
    }
}
