<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\View;
use PHPUnit\Framework\TestCase;

/**
 * M52: blade engine switching per method / controller / app default,
 * layout resolution with the blade engine, and @section/@push isolation.
 */
final class BladeControllerTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m52-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir . '/views/democ', 0777, true);
        mkdir($this->tmpDir . '/views/layouts', 0777, true);

        file_put_contents($this->tmpDir . '/views/democ/index.php', '<?php ?>P-VIEW:<?= $n ?>');
        file_put_contents(
            $this->tmpDir . '/views/democ/page.blade.php',
            <<<'BLADE'
@section('title')
B-TITLE
@endsection
B-VIEW:{{ $n }}
BLADE,
        );
        file_put_contents($this->tmpDir . '/views/layouts/main.php', 'P-LAYOUT[<?= $content ?>]');
        file_put_contents(
            $this->tmpDir . '/views/layouts/main.blade.php',
            <<<'BLADE'
B-LAYOUT[{!! $content !!}]T:[@yield('title')]
BLADE,
        );
        file_put_contents($this->tmpDir . '/views/democ/only.blade.php', 'ONLY-BLADE:{{ $kind }}');
    }

    protected function tearDown(): void
    {
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        ) as $item) {
            $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
        }
        @rmdir($this->tmpDir);
    }

    // ---- helpers ---------------------------------------------------------------

    /**
     * @param array<string, mixed> $config
     */
    private function controller(?string $controllerEngine = null, array $config = []): Controller
    {
        $app = new Application('X', config: [
            'envPath' => false,
            'viewPath' => $this->tmpDir . '/views',
            'bladeCachePath' => $this->tmpDir . '/blade-cache',
            'layout' => 'main',
        ] + $config);

        $controller = new class ('democ', $app) extends Controller {
        };

        if ($controllerEngine !== null) {
            $controller->viewEngine = $controllerEngine;
        }

        return $controller;
    }

    // ---- method-level switch ------------------------------------------------------

    public function testMethodEngineSwitchesBetweenPhpAndBlade(): void
    {
        $controller = $this->controller();

        $php = $controller->render('index', ['n' => '1']);
        $blade = $controller->render('page', ['n' => '2'], 'blade');

        self::assertSame('P-LAYOUT[P-VIEW:1]', $php);
        self::assertStringContainsString('B-LAYOUT[B-VIEW:2]T:[B-TITLE', trim($blade));
    }

    public function testRenderBladeSugarMatchesExplicitEngine(): void
    {
        $controller = $this->controller();

        self::assertSame(
            trim($controller->render('page', ['n' => '3'], 'blade')),
            trim($controller->renderBlade('page', ['n' => '3'])),
        );
    }

    public function testViewParamsReachBladeLayoutThroughRegistrations(): void
    {
        $controller = $this->controller();

        $out = $controller->renderBlade('page', ['n' => '4']);

        self::assertStringContainsString('B-VIEW:4', $out);
    }

    // ---- controller-level switch ---------------------------------------------------

    public function testControllerEngineDefaultsViewsToBlade(): void
    {
        $controller = $this->controller('blade');

        // extensionless name resolves to .blade.php first, layout to .blade.php first
        $out = $controller->render('page', ['n' => '5']);

        self::assertStringContainsString('B-LAYOUT[B-VIEW:5]T:[B-TITLE', trim($out));

        // blade view without a matching .php twin, wrapped in the blade layout
        $only = $controller->render('only', ['kind' => 'c']);
        self::assertStringContainsString('B-LAYOUT[ONLY-BLADE:c]T:[]', trim($only));
    }

    public function testAppDefaultEngineIsInheritedByController(): void
    {
        $controller = $this->controller(null, ['viewEngine' => 'blade']);

        $out = $controller->render('page', ['n' => '6']);

        self::assertStringContainsString('B-VIEW:6', $out);
    }

    public function testMethodSwitchOverridesControllerAndAppDefaults(): void
    {
        // app blade + controller php + method blade => blade
        $controller = $this->controller('php', ['viewEngine' => 'blade']);
        $out = $controller->render('page', ['n' => '7'], 'blade');
        self::assertStringContainsString('B-VIEW:7', $out);

        // app blade + controller blade + method php => php
        $controller2 = $this->controller('blade', ['viewEngine' => 'php']);
        $out2 = $controller2->render('index', ['n' => '8'], 'php');
        self::assertSame('P-LAYOUT[P-VIEW:8]', $out2);
    }

    // ---- resolution rules ------------------------------------------------------------

    public function testPhpEngineKeepsPhpOnlyResolution(): void
    {
        $controller = $this->controller();

        // extensionless name never resolves to .blade.php under the php engine
        try {
            $controller->render('page', ['n' => '9']);
            self::fail('page.php does not exist; blade-first resolution must not apply');
        } catch (\Oikaze\Base\NotFoundException) {
        }

        // .php twin still resolves normally
        self::assertSame('P-LAYOUT[P-VIEW:phponly]', $controller->render('index', ['n' => 'phponly']));
    }

    public function testExplicitExtensionPassesThrough(): void
    {
        $controller = $this->controller();

        // explicit .php under the blade engine renders through the include engine
        $out = $controller->render('index.php', ['n' => '10'], 'blade');
        self::assertSame('B-LAYOUT[P-VIEW:10]T:[]', trim($out));
    }

    public function testPhpLayoutFallsBackWhenNoBladeLayoutExists(): void
    {
        $app = new Application('X', config: [
            'envPath' => false,
            'viewPath' => $this->tmpDir . '/views',
            'bladeCachePath' => $this->tmpDir . '/blade-cache',
            'layout' => 'main',
        ]);
        @unlink($this->tmpDir . '/views/layouts/main.blade.php');
        $controller = new class ('democ', $app) extends Controller {
        };
        $controller->viewEngine = 'blade';

        $out = $controller->render('page', ['n' => '11']);

        self::assertStringContainsString('P-LAYOUT[', $out);
        self::assertStringContainsString('B-VIEW:11', $out);
    }

    public function testRenderAjaxSupportsEngineSwitch(): void
    {
        $controller = $this->controller();

        self::assertSame('P-VIEW:12', $controller->renderAjax('index', ['n' => '12']));
        self::assertSame('ONLY-BLADE:ajax', trim($controller->renderAjax('only', ['kind' => 'ajax'], 'blade')));
    }

    public function testStateIsolationBetweenTopLevelRenders(): void
    {
        $controller = $this->controller('blade');

        $first = $controller->render('page', ['n' => '13']);
        self::assertStringContainsString('T:[B-TITLE', trim($first));

        // the second top-level render must not see the first's @section state
        $second = $controller->render('only', ['kind' => 'iso']);
        self::assertSame('B-LAYOUT[ONLY-BLADE:iso]T:[]', trim($second));
    }

    public function testUnknownEngineValueThrows(): void
    {
        $controller = $this->controller();

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('viewEngine');
        $controller->render('index', ['n' => '14'], 'twig');
    }

    public function testUnknownControllerEngineThrows(): void
    {
        $controller = new class ('democ', new Application('X', config: [
            'envPath' => false,
            'viewPath' => $this->tmpDir . '/views',
        ])) extends Controller {
        };
        $controller->viewEngine = 'haml';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('viewEngine');
        $controller->render('page', ['n' => '15']);
    }

    public function testViewServiceIsSharedInsideBladeViews(): void
    {
        file_put_contents(
            $this->tmpDir . '/views/democ/head.blade.php',
            '<head>{!! $view->head() !!}</head>',
        );
        $app = new Application('X', config: [
            'envPath' => false,
            'viewPath' => $this->tmpDir . '/views',
            'bladeCachePath' => $this->tmpDir . '/blade-cache',
        ]);
        $controller = new class ('democ', $app) extends Controller {
        };
        $app->view->registerCss('h2{color:blue}');

        $out = $controller->render('head', [], 'blade');

        self::assertStringContainsString('<style>', $out);
        self::assertStringContainsString('h2{color:blue}', $out);
    }
}
