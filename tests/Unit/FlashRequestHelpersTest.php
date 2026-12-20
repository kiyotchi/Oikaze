<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\UploadedFile as PsrUploadedFile;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\Cookie;
use Oikaze\Web\Cookies;
use Oikaze\Web\Request;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\Session\ArraySession;
use Oikaze\Web\Session\Session;
use Oikaze\Web\SessionMiddleware;
use Oikaze\Web\UploadedFile;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * M23: flash messages, Request helper, UploadedFile, Cookie/Cookies helpers.
 */
final class FlashRequestHelpersTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m23-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
    }

    protected function tearDown(): void
    {
        Request::setCurrent(null);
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

    // ---- Flash --------------------------------------------------------------

    public function testFlashTwoRequestLifecycle(): void
    {
        $session = new ArraySession();
        self::assertFalse($session->hasFlash('notice'));

        $session->setFlash('notice', 'Saved!');
        self::assertTrue($session->hasFlash('notice'));
        // readable in the same session immediately
        self::assertSame('Saved!', $session->getFlash('notice'));
        self::assertSame(['notice' => 'Saved!'], $session->getAllFlashes());

        // next request: available
        $session->advanceFlashes();
        self::assertTrue($session->hasFlash('notice'));
        self::assertSame('Saved!', $session->getFlash('notice'));

        // the request after next: removed
        $session->advanceFlashes();
        self::assertFalse($session->hasFlash('notice'));
        self::assertSame('fallback', $session->getFlash('notice', 'fallback'));
        self::assertSame([], $session->getAllFlashes());
    }

    public function testFlashMultipleKeysDeleteAndRemove(): void
    {
        $session = new ArraySession();
        $session->setFlash('a', 1);
        $session->setFlash('b', ['x' => 2]);

        self::assertSame(['a' => 1, 'b' => ['x' => 2]], $session->getAllFlashes());
        self::assertSame(1, $session->getFlash('a', null, true));
        self::assertFalse($session->hasFlash('a'));
        self::assertTrue($session->hasFlash('b'));

        $session->removeFlash('b');
        self::assertSame([], $session->getAllFlashes());

        $session->setFlash('c', 3);
        $session->advanceFlashes();
        self::assertSame(['c' => 3], $session->getAllFlashes(true));
        self::assertFalse($session->hasFlash('c'));
    }

    public function testControllerRedirectWithFlashAndViewFlashInjection(): void
    {
        mkdir($this->tmpDir . '/flash', 0777, true);
        file_put_contents(
            $this->tmpDir . '/flash/show.php',
            '<?= htmlspecialchars((string) ($flash["notice"] ?? "none")) ?>|<?= htmlspecialchars((string) ($flash["error"] ?? "none")) ?>',
        );
        mkdir($this->tmpDir . '/layouts', 0777, true);
        file_put_contents(
            $this->tmpDir . '/layouts/layout.php',
            '<layout><?= htmlspecialchars((string) ($flash["notice"] ?? "none")) ?></layout><?= $content ?>',
        );

        $session = new ArraySession();
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => $this->tmpDir,
                'envPath' => false,
                'components' => [Session::class => $session],
            ],
        );
        $controller = new class ('flash', $app) extends Controller {
        };

        $response = $controller->redirectWithFlash('/next', 'notice', 'Saved!');
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/next', $response->getHeaderLine('Location'));
        self::assertSame('Saved!', $session->getFlash('notice'));

        // request 2: view receives $flash
        $session->advanceFlashes();
        $html = $controller->render('show');
        self::assertSame('Saved!|none', $html);
        self::assertSame('Saved!', $controller->flash('notice'));

        // layout also receives $flash
        $app->layout = 'layout';
        self::assertSame('<layout>Saved!</layout>Saved!|none', $controller->render('show'));
        $app->layout = null;

        // setter via Controller::flash
        self::assertSame('Oops', $controller->flash('error', 'Oops'));
        self::assertSame('Oops', $session->getFlash('error'));

        // request 3: notice is gone, error (set during request 2) is now available
        $session->advanceFlashes();
        self::assertSame('none|Oops', $controller->render('show'));
        self::assertNull($controller->flash('notice'));

        // request 4: error is gone too
        $session->advanceFlashes();
        self::assertSame('none|none', $controller->render('show'));
    }

    public function testSessionMiddlewareAdvancesFlashLifecycle(): void
    {
        $session = new ArraySession();
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'components' => [Session::class => $session],
                'middlewares' => [SessionMiddleware::class],
            ],
        );

        $session->setFlash('notice', 'Hello');
        $app->handle(RequestFactory::create('GET', '/site/index'));
        // after first request the flash is available
        self::assertSame('Hello', $session->getFlash('notice'));

        $app->handle(RequestFactory::create('GET', '/site/index'));
        // after the second request it is gone
        self::assertFalse($session->hasFlash('notice'));
    }

    // ---- Request helper -----------------------------------------------------

    public function testRequestHelperAccessors(): void
    {
        $psr = RequestFactory::create(
            'POST',
            '/user/view?id=7&q=hello',
            ['X-Custom' => 'yes', 'X-Requested-With' => 'XMLHttpRequest'],
            [],
            ['name' => 'Taro', 'q' => 'body'],
            'raw-body',
        )->withCookieParams(['sid' => 'abc123']);

        $request = Request::from($psr);
        self::assertSame($psr, $request->psr());

        self::assertSame('7', $request->query('id'));
        self::assertSame('def', $request->query('missing', 'def'));
        self::assertSame('Taro', $request->post('name'));
        self::assertNull($request->post('missing'));
        self::assertSame('body', $request->input('q')); // body wins
        self::assertSame('7', $request->input('id'));   // then query
        self::assertSame('def', $request->input('missing', 'def'));

        self::assertSame('POST', $request->method());
        self::assertTrue($request->isPost());
        self::assertFalse($request->isGet());
        self::assertTrue($request->isAjax());

        self::assertSame('yes', $request->header('X-Custom'));
        self::assertSame('def', $request->header('X-Missing', 'def'));
        self::assertSame('abc123', $request->cookie('sid'));
        self::assertSame('def', $request->cookie('missing', 'def'));

        self::assertSame('/user/view', $request->path());
        self::assertStringContainsString('/user/view?id=7&q=hello', $request->url());
        self::assertSame('raw-body', $request->body());
        self::assertSame('raw-body', $request->body()); // rewound

        // non-ajax / GET / _ajax=1 fallback
        $get = Request::from(RequestFactory::create('GET', '/plain?_ajax=1'));
        self::assertTrue($get->isGet());
        self::assertFalse($get->isPost());
        self::assertTrue($get->isAjax());
        self::assertFalse(Request::from(RequestFactory::create('GET', '/plain'))->isAjax());
    }

    public function testRequestCurrentIsSetDuringApplicationRequest(): void
    {
        self::assertNull(Request::getCurrent());
        try {
            Request::current();
            self::fail('Expected RuntimeException without current request');
        } catch (\RuntimeException) {
            self::assertTrue(true);
        }

        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: [
                'viewPath' => __DIR__ . '/../views',
                'envPath' => false,
                'middlewares' => [
                    static function (ServerRequestInterface $request, RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface {
                        $current = Request::current();
                        $response = $handler->handle($request);

                        return $response->withHeader('X-Current-Path', $current->path());
                    },
                ],
            ],
        );

        $response = $app->handle(RequestFactory::create('GET', '/site/index'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('/site/index', $response->getHeaderLine('X-Current-Path'));
        // restored after the request
        self::assertNull(Request::getCurrent());
    }

    // ---- UploadedFile -------------------------------------------------------

    private function makeUpload(string $content = 'PNGDATA', string $clientName = 'Avatar.PNG', string $mime = 'image/png', int $error = \UPLOAD_ERR_OK): PsrUploadedFile
    {
        $src = $this->tmpDir . '/src-' . bin2hex(random_bytes(4));
        file_put_contents($src, $content);

        return new PsrUploadedFile($src, \strlen($content), $error, $clientName, $mime);
    }

    public function testUploadedFileMetadataValidationAndSave(): void
    {
        $file = UploadedFile::fromUploadedFile($this->makeUpload());

        self::assertInstanceOf(UploadedFileInterface::class, $file->getUploadedFile());
        self::assertSame('Avatar.PNG', $file->getName());
        self::assertSame('png', $file->getExtension());
        self::assertSame(7, $file->getSize());
        self::assertSame('image/png', $file->getMimeType());
        self::assertSame(\UPLOAD_ERR_OK, $file->getError());

        self::assertTrue($file->validate(['extensions' => ['jpg', 'png']]));
        self::assertTrue($file->validate(['extensions' => ['.PNG']]));
        self::assertFalse($file->validate(['extensions' => ['jpg', 'gif']]));
        self::assertTrue($file->validate(['mimeTypes' => ['image/*']]));
        self::assertTrue($file->validate(['mimeTypes' => ['image/png']]));
        self::assertFalse($file->validate(['mimeTypes' => ['image/jpeg']]));
        self::assertTrue($file->validate(['mimeTypes' => ['*']]));
        self::assertTrue($file->validate(['minSize' => 5, 'maxSize' => 10]));
        self::assertFalse($file->validate(['maxSize' => 5]));
        self::assertFalse($file->validate(['minSize' => 10]));

        $dest = $this->tmpDir . '/nested/dir/out.png';
        $file->saveAs($dest);
        self::assertFileExists($dest);
        self::assertSame('PNGDATA', (string) file_get_contents($dest));

        // failed upload status is rejected
        $failed = UploadedFile::fromUploadedFile(
            new PsrUploadedFile(null, 0, \UPLOAD_ERR_NO_FILE, 'x.png', 'image/png'),
        );
        self::assertFalse($failed->validate());
    }

    public function testUploadedFileFromRequestAndGlobals(): void
    {
        $upload = $this->makeUpload();
        $request = RequestFactory::create('POST', '/upload')->withUploadedFiles(['avatar' => $upload]);
        $found = UploadedFile::fromRequest($request, 'avatar');
        self::assertNotNull($found);
        self::assertSame('Avatar.PNG', $found->getName());
        self::assertNull(UploadedFile::fromRequest($request, 'missing'));

        // array of uploaded files returns the first element
        $upload2 = $this->makeUpload('SECOND', 'b.jpg', 'image/jpeg');
        $requestList = RequestFactory::create('POST', '/upload')->withUploadedFiles(['photos' => [$upload2]]);
        $first = UploadedFile::fromRequest($requestList, 'photos');
        self::assertNotNull($first);
        self::assertSame('b.jpg', $first->getName());

        // RequestFactory::fromGlobals() picks up $_FILES via ServerRequestCreator
        $src = $this->tmpDir . '/globals-upload.txt';
        file_put_contents($src, 'FILEBODY');
        $savedFiles = $_FILES;
        $savedPost = $_POST;
        $_POST = ['title' => 'Doc'];
        $_FILES = [
            'doc' => [
                'name' => 'doc.txt',
                'type' => 'text/plain',
                'tmp_name' => $src,
                'error' => \UPLOAD_ERR_OK,
                'size' => 8,
            ],
        ];
        try {
            $globals = RequestFactory::fromGlobals();
            $uploaded = $globals->getUploadedFiles();
            self::assertArrayHasKey('doc', $uploaded);
            self::assertInstanceOf(UploadedFileInterface::class, $uploaded['doc']);
            $wrapped = UploadedFile::fromRequest($globals, 'doc');
            self::assertNotNull($wrapped);
            self::assertSame('doc.txt', $wrapped->getName());
            self::assertSame('text/plain', $wrapped->getMimeType());
            self::assertSame('Doc', Request::from($globals)->post('title'));
        } finally {
            $_FILES = $savedFiles;
            $_POST = $savedPost;
        }
    }

    // ---- Cookie / Cookies ---------------------------------------------------

    public function testCookieSerializationAndCookiesHelpers(): void
    {
        $cookie = new Cookie(
            name: 'session',
            value: 'hello world',
            expires: 1700000000,
            path: '/',
            domain: 'example.com',
            secure: true,
            httpOnly: true,
            sameSite: 'Strict',
        );
        $header = $cookie->toHeaderValue();
        self::assertStringContainsString('session=hello%20world', $header);
        self::assertStringContainsString('Expires=' . gmdate('D, d M Y H:i:s \\G\\M\\T', 1700000000), $header);
        self::assertStringContainsString('Path=/', $header);
        self::assertStringContainsString('Domain=example.com', $header);
        self::assertStringContainsString('Secure', $header);
        self::assertStringContainsString('HttpOnly', $header);
        self::assertStringContainsString('SameSite=Strict', $header);
        self::assertSame($header, (string) $cookie);

        $sessionCookie = new Cookie('theme', 'dark');
        self::assertStringNotContainsString('Expires=', $sessionCookie->toHeaderValue());
        self::assertStringContainsString('SameSite=Lax', $sessionCookie->toHeaderValue());

        $response = Cookies::set(new Response(200), $cookie);
        self::assertSame([$header], $response->getHeader('Set-Cookie'));
        $response = Cookies::setMany($response, $sessionCookie, Cookies::expire('old'));
        self::assertCount(3, $response->getHeader('Set-Cookie'));
        self::assertStringContainsString('old=', $response->getHeader('Set-Cookie')[2]);
        self::assertStringContainsString('Expires=Thu, 01 Jan 1970', $response->getHeader('Set-Cookie')[2]);

        $request = RequestFactory::create('GET', '/')->withCookieParams(['session' => 'abc', 'empty' => '']);
        self::assertSame('abc', Cookies::get($request, 'session'));
        self::assertSame('', Cookies::get($request, 'empty', 'default'));
        self::assertSame('default', Cookies::get($request, 'missing', 'default'));

        $this->expectException(\InvalidArgumentException::class);
        new Cookie('bad name');
    }
}
