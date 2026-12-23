<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\View\ViewEvent;
use Oikaze\Web\Application;
use Oikaze\Web\View;
use PHPUnit\Framework\TestCase;

final class BladeEngineTest extends TestCase
{
    /** @var list<string> */
    private array $tempDirs = [];

    /** directory holding the .blade.php fixtures */
    private string $bladeViews;

    protected function setUp(): void
    {
        $bladeViews = \dirname(__DIR__, 2) . '/tests/views/blade';
        self::assertDirectoryExists($bladeViews);
        $this->bladeViews = $bladeViews;
    }

    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            self::deleteDirectory($dir);
        }
        $this->tempDirs = [];
    }

    // ---- helpers ---------------------------------------------------------------

    private static function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach ((array) glob($dir . '/*') as $entry) {
            $entry = (string) $entry;
            if (is_dir($entry)) {
                self::deleteDirectory($entry);
            } else {
                @unlink($entry);
            }
        }
        @rmdir($dir);
    }

    /** @return list<string> */
    private function tempDir(string $suffix): array
    {
        $dir = sys_get_temp_dir() . '/oikaze-blade-' . $suffix . '-' . bin2hex(random_bytes(4));
        $this->tempDirs[] = $dir;

        return [$dir];
    }

    private function view(): View
    {
        $view = new View();
        // search root = tests/views, so `@include('blade.partial')` resolves as tests/views/blade/partial.blade.php
        $view->bladePaths = [\dirname($this->bladeViews)];
        $view->bladeCachePath = $this->tempDir('cache')[0];

        return $view;
    }

    // ---- render ----------------------------------------------------------------

    public function testRendersBladeTemplateWithEscapingAndRawEchos(): void
    {
        $out = $this->view()->renderFile($this->bladeViews . '/basic.blade.php', [
            'name' => '<b>Oikaze</b>',
            'raw' => '<i>raw-ok</i>',
        ]);

        self::assertSame('Hello &lt;b&gt;Oikaze&lt;/b&gt;|[raw]<i>raw-ok</i>[/raw]', trim($out));
    }

    public function testPhpViewsKeepUsingTheIncludeEngine(): void
    {
        $out = $this->view()->renderFile(\dirname($this->bladeViews) . '/messages/index.php', [
            'messages' => [],
        ]);

        self::assertStringContainsString('<h1 id="messages-title">Messages</h1>', $out);
    }

    public function testSectionsAndPushesFlowFromViewToLayoutOnOneFactory(): void
    {
        $view = $this->view();
        $child = $view->renderFile($this->bladeViews . '/child.blade.php', ['n' => 41]);
        $layout = $view->renderFile($this->bladeViews . '/layout.blade.php', ['content' => $child]);

        self::assertStringContainsString('<title>Page One', $layout);
        self::assertStringContainsString('</title>', $layout);
        self::assertStringContainsString('<script src="/x.js"></script>', $layout);
        self::assertStringContainsString('<main>BODY:41', $layout);
        self::assertStringContainsString('</main>', $layout);
    }

    public function testRelativeIncludeResolvesThroughFinderPaths(): void
    {
        $out = $this->view()->renderFile($this->bladeViews . '/nested.blade.php', [
            'n' => 20,
            'name' => 'inc',
        ]);

        self::assertStringContainsString('<section>40</section>', $out);
        self::assertStringContainsString('[part]inc[/part]', $out);
    }

    public function testViewServiceIsSharedWithHeadRegistrations(): void
    {
        $view = $this->view();
        $view->registerCss('h1{color:red}');
        $out = $view->renderFile($this->bladeViews . '/head.blade.php', []);

        self::assertStringContainsString('<style>', $out);
        self::assertStringContainsString('h1{color:red}', $out);
    }

    public function testViewEventsWrapBladeRendering(): void
    {
        $view = $this->view();
        $view->events = new \Oikaze\Events\EventDispatcher();
        $view->events->listen(ViewEvent::class, static function (ViewEvent $event): void {
            if ($event->phase === ViewEvent::BEFORE) {
                $event->params['name'] = 'event-renamed';
            } else {
                $event->output = '<wrapped>' . $event->output . '</wrapped>';
            }
        });

        $out = $view->renderFile($this->bladeViews . '/basic.blade.php', [
            'name' => 'original',
            'raw' => '',
        ]);

        self::assertStringContainsString('Hello event-renamed', $out);
        self::assertStringContainsString('<wrapped>', $out);
    }

    public function testFlushStateClearsSectionsBetweenRenders(): void
    {
        $engine = $this->view()->bladeEngine();
        $engine->render($this->bladeViews . '/child.blade.php', ['n' => 1]);
        $engine->flushState();

        $layout = $engine->render($this->bladeViews . '/layout.blade.php', ['content' => 'X']);

        self::assertStringContainsString('<title>fallback</title>', $layout);
        self::assertStringNotContainsString('/x.js', $layout);
    }

    public function testEngineGuardsAgainstMissingSearchPaths(): void
    {
        $view = new View();

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('bladePaths');
        $view->bladeEngine();
    }

    public function testCompiledCacheStayPrivateUnderRuntime(): void
    {
        [$cachePath] = $this->tempDir('cache');
        $view = new View();
        $view->bladePaths = [$this->bladeViews];
        $view->bladeCachePath = $cachePath;
        $view->renderFile($this->bladeViews . '/basic.blade.php', ['name' => 'x', 'raw' => '']);

        self::assertDirectoryExists($cachePath);
        self::assertSame(0755, fileperms($cachePath) & 0777);
        $compiled = (array) glob($cachePath . '/*.php');
        self::assertNotSame([], $compiled);
        foreach ($compiled as $file) {
            // コンパイル済みテンプレートは同環境ユーザー以外から書き換え可能であっては
            // ならない(グループ/他者書込禁止)。illuminate/view のバージョンにより
            // ファイルモードは 0755 / 0644 と異なるため、書込権ビットで検証する。
            self::assertSame(0, fileperms((string) $file) & 0022);
        }
    }

    // ---- application wiring ------------------------------------------------------

    public function testApplicationWiresBladePathsAndRendersThroughEngine(): void
    {
        [$cachePath] = $this->tempDir('app-cache');
        $app = new Application('X', config: [
            'envPath' => false,
            'viewPath' => \dirname($this->bladeViews),
            'bladeCachePath' => $cachePath,
        ]);

        $out = $app->view->renderFile($this->bladeViews . '/basic.blade.php', [
            'name' => 'wired',
            'raw' => '',
        ]);

        self::assertStringContainsString('Hello wired', $out);
    }

    public function testUnknownViewEngineFailsFast(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('viewEngine');

        new Application('X', config: [
            'envPath' => false,
            'viewPath' => \dirname($this->bladeViews),
            'viewEngine' => 'twig',
        ]);
    }
}
