<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\FormModel;
use Oikaze\Cache\ArrayCache;
use Oikaze\Cache\Cache;
use Oikaze\Data\Pagination;
use Oikaze\Events\EventDispatcher;
use Oikaze\Tests\Support\Models\SignupForm;
use Oikaze\View\ActiveForm;
use Oikaze\View\Breadcrumbs;
use Oikaze\View\DetailView;
use Oikaze\View\LinkPager;
use Oikaze\View\ListView;
use Oikaze\View\Nav;
use Oikaze\View\Pjax;
use Oikaze\View\ViewEvent;
use Oikaze\View\Widget;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\RequestFactory;
use Oikaze\Web\View;
use PHPUnit\Framework\TestCase;

/**
 * M24: Widget base, ActiveForm/ActiveField, DetailView, ListView, Breadcrumbs,
 * Nav, LinkPager, Pjax, View renderAjax/fragment cache/events/theme.
 */
final class WidgetViewTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-m24-' . bin2hex(random_bytes(4));
        mkdir($this->tmpDir, 0777, true);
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
            @rmdir($this->tmpDir);
        }
    }

    // ---- Widget / ActiveForm -------------------------------------------------

    public function testWidgetBaseRenderAndBeginEnd(): void
    {
        $widget = new WrapWidget(['x' => 1]);
        self::assertSame(['x' => 1], $widget->options);
        self::assertSame('<inner>', $widget->render());

        ob_start();
        WrapWidget::begin(['y' => 1]);
        echo 'hello';
        $wrapped = WrapWidget::end();
        ob_end_clean();

        self::assertSame('<div class="wrap">hello</div>', $wrapped);
    }

    public function testActiveFormGeneratesCsrfErrorsAjaxAttributesAndFields(): void
    {
        $model = new SignupForm();
        $model->load(['name' => 'Ai', 'email' => 'bad-email', 'password' => 'short', 'passwordConfirm' => 'other']);
        self::assertFalse($model->validate());

        ob_start();
        $form = ActiveForm::begin('/signup', ['csrf' => 'tok123', 'class' => 'my-form']);
        echo $form->field($model, 'name')->textInput();
        echo $form->field($model, 'email')->textInput(['type' => 'email'])->hint('valid email');
        echo $form->field($model, 'password')->passwordInput();
        echo $form->field($model, 'passwordConfirm')->passwordInput()->label('Confirm');
        $html = (string) ob_get_clean();
        $closing = ActiveForm::end();
        $html .= $closing;

        self::assertStringContainsString('<form', $html);
        self::assertStringContainsString('method="post"', $html);
        self::assertStringContainsString('action="/signup"', $html);
        self::assertStringContainsString('class="my-form"', $html);
        self::assertStringContainsString('data-oikaze-form', $html);
        self::assertStringContainsString('name="_csrf"', $html);
        self::assertStringContainsString('value="tok123"', $html);

        self::assertStringContainsString('type="email"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('data-error="email"', $html);
        self::assertStringContainsString('有効なメールアドレス', $html);
        self::assertStringContainsString('data-error="password"', $html);
        self::assertStringContainsString('type="password"', $html);
        self::assertStringContainsString('Confirm', $html);
        self::assertStringContainsString('valid email', $html);
        self::assertStringContainsString('</form>', $html);
        // FormAjax script is included by ActiveForm::end()
        self::assertStringContainsString('__oikazeFormAjaxLoaded', $html);
    }

    public function testActiveFormDropdownCheckboxTextareaAndAjaxOptions(): void
    {
        $model = new class extends FormModel {
            public string $status = 'active';
            public bool $published = true;
            public string $body = 'hello <b>world</b>';

            public function rules(): array
            {
                return [];
            }

            public function attributeLabels(): array
            {
                return ['status' => 'Status', 'published' => 'Published', 'body' => 'Body'];
            }
        };

        ob_start();
        $form = ActiveForm::begin('/save', ['ajax' => false, 'method' => 'POST']);
        echo $form->field($model, 'status')->dropDownList(['draft' => 'Draft', 'active' => 'Active'], ['prompt' => '--']);
        echo $form->field($model, 'published')->checkbox();
        echo $form->field($model, 'body')->textarea(['rows' => 6]);
        $html = (string) ob_get_clean();
        $closing = ActiveForm::end();
        $html .= $closing;

        self::assertStringNotContainsString('data-oikaze-form', $html);
        self::assertStringNotContainsString('__oikazeFormAjaxLoaded', $html);
        self::assertStringContainsString('<select name="status"', $html);
        self::assertStringContainsString('<option value="active" selected>Active</option>', $html);
        self::assertStringContainsString('<option value="">--</option>', $html);
        self::assertStringContainsString('type="hidden" name="published" value="0"', $html);
        self::assertStringContainsString('type="checkbox" name="published" value="1" checked', $html);
        self::assertStringContainsString('<textarea name="body"', $html);
        self::assertStringContainsString('rows="6"', $html);
        self::assertStringContainsString('hello &lt;b&gt;world&lt;/b&gt;', $html);

        // end() without begin() throws
        $this->expectException(\RuntimeException::class);
        ActiveForm::end();
    }

    // ---- DetailView / ListView / LinkPager / Breadcrumbs / Nav / Pjax ------

    public function testDetailViewFormatsLabelsValuesAndEscaping(): void
    {
        $model = new SignupForm();
        $model->load(['name' => 'Ai', 'email' => 'ai@example.com']);

        $html = DetailView::widget([
            'model' => $model,
            'attributes' => [
                'name',
                'email' => ['label' => 'Mail'],
                ['label' => 'Raw', 'value' => static fn (): string => '<b>unsafe</b>', 'format' => 'raw'],
            ],
        ]);

        self::assertStringContainsString('<dl', $html);
        self::assertStringContainsString('お名前', $html);
        self::assertStringContainsString('Ai', $html);
        self::assertStringContainsString('Mail', $html);
        self::assertStringContainsString('ai@example.com', $html);
        self::assertStringContainsString('<b>unsafe</b>', $html);

        $arrayHtml = DetailView::widget([
            'model' => ['id' => 5, 'active' => 1, 'created_at' => '2026-01-02 03:04:05', 'note' => '<script>x</script>'],
            'attributes' => [
                'id',
                ['attribute' => 'active', 'format' => 'boolean'],
                ['attribute' => 'created_at', 'format' => 'datetime'],
                ['attribute' => 'note'],
            ],
        ]);
        self::assertStringContainsString('>5</dd>', $arrayHtml);
        self::assertStringContainsString('はい', $arrayHtml);
        self::assertStringContainsString('2026-01-02 03:04:05', $arrayHtml);
        self::assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $arrayHtml);
        self::assertStringNotContainsString('<script>x</script>', $arrayHtml);
    }

    public function testListViewWithAndWithoutPagination(): void
    {
        $items = [['title' => 'Alpha'], ['title' => 'Beta']];
        $pagination = new Pagination(1, 2, 5);
        $html = ListView::widget(
            $items,
            static fn (array $item, int|string $key): string => '<div class="row">' . $key . ':' . $item['title'] . '</div>',
            $pagination,
            '/items',
        );

        self::assertStringContainsString('<div class="row">0:Alpha</div>', $html);
        self::assertStringContainsString('<div class="row">1:Beta</div>', $html);
        self::assertStringContainsString('aria-label="Pagination"', $html);
        self::assertStringContainsString('/items?page=2', $html);

        $empty = ListView::widget([], static fn (): string => '', null, '', ['emptyText' => 'Nothing']);
        self::assertStringContainsString('listview', $empty);
        self::assertStringContainsString('Nothing', $empty);
    }

    public function testLinkPagerRendering(): void
    {
        $pagination = new Pagination(2, 10, 35);
        $html = LinkPager::widget($pagination, '/items');

        self::assertStringContainsString('aria-label="Pagination"', $html);
        self::assertStringContainsString('aria-current="page">2</span>', $html);
        self::assertStringContainsString('href="/items?page=1&amp;per-page=10"', $html);
        self::assertStringContainsString('rel="prev"', $html);
        self::assertStringContainsString('rel="next"', $html);
        self::assertStringContainsString('/items?page=4', $html);

        // single page → no pager
        self::assertSame('', LinkPager::widget(new Pagination(1, 10, 5), '/items'));
    }

    public function testBreadcrumbsAndNavAndPjax(): void
    {
        $crumbs = Breadcrumbs::widget([
            'Home' => '/',
            'Posts' => '/posts',
            'Detail <x>' => null,
        ]);
        self::assertStringContainsString('aria-label="breadcrumb"', $crumbs);
        self::assertStringContainsString('href="/posts"', $crumbs);
        self::assertStringContainsString('aria-current="page">Detail &lt;x&gt;</span>', $crumbs);
        self::assertStringNotContainsString('<x>', $crumbs);

        $nav = Nav::widget([
            'Home' => '/',
            'Messages' => ['url' => '/messages', 'active' => true],
        ], ['active' => '/']);
        self::assertStringContainsString('<nav', $nav);
        self::assertStringContainsString('href="/"', $nav);
        self::assertStringContainsString('aria-current="page"', $nav);
        self::assertStringContainsString('href="/messages"', $nav);

        $pjaxRequest = RequestFactory::create('GET', '/x', ['X-PJAX' => 'true']);
        self::assertTrue(Pjax::isPjax($pjaxRequest));
        self::assertFalse(Pjax::isPjax(RequestFactory::create('GET', '/x')));
        self::assertFalse(Pjax::isPjax(RequestFactory::create('GET', '/x', ['X-PJAX' => 'false'])));

        $wrapped = Pjax::render('main', '<p>content</p>', ['class' => 'box']);
        self::assertStringContainsString('id="main"', $wrapped);
        self::assertStringContainsString('data-pjax', $wrapped);
        self::assertStringContainsString('class="box"', $wrapped);
        self::assertStringContainsString('<p>content</p>', $wrapped);
        self::assertStringEndsWith("</div>\n", $wrapped);
    }

    // ---- View extensions ----------------------------------------------------

    public function testViewRenderAjaxAndControllerRenderAjax(): void
    {
        mkdir($this->tmpDir . '/demo', 0777, true);
        file_put_contents($this->tmpDir . '/demo/ajax.php', 'AJAX-CONTENT');
        file_put_contents($this->tmpDir . '/standalone.php', 'STANDALONE');

        $view = new View();
        self::assertSame('STANDALONE', $view->renderAjax($this->tmpDir . '/standalone.php'));

        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: ['viewPath' => $this->tmpDir, 'envPath' => false],
        );
        $controller = new class ('demo', $app) extends Controller {
        };
        self::assertSame('AJAX-CONTENT', $controller->renderAjax('ajax'));
    }

    public function testViewFragmentCacheAndCacheHelper(): void
    {
        $view = new View();
        $view->cache = new Cache(new ArrayCache());

        $template = $this->tmpDir . '/fragment.php';
        file_put_contents(
            $template,
            '<?php if ($view->beginCache("frag", 60)): ?>RENDERED-<?= $counter->n++ ?><?php $view->endCache(); endif; ?>',
        );
        $counter = new \stdClass();
        $counter->n = 0;

        $first = $view->renderFile($template, ['view' => $view, 'counter' => $counter]);
        $second = $view->renderFile($template, ['view' => $view, 'counter' => $counter]);

        self::assertStringContainsString('RENDERED-0', $first);
        self::assertStringContainsString('RENDERED-0', $second);
        self::assertStringNotContainsString('RENDERED-1', $second);
        self::assertSame(1, $counter->n);

        $calls = 0;
        $renderer = static function () use (&$calls): string {
            $calls++;

            return 'C' . $calls;
        };
        self::assertSame('C1', $view->cache('k', 60, $renderer));
        self::assertSame('C1', $view->cache('k', 60, $renderer));
        self::assertSame(1, $calls);
        self::assertSame('C2', $view->cache('other', 60, $renderer));

        // without a cache component the renderer always runs
        $noCache = new View();
        $n = 0;
        $r = static function () use (&$n): string {
            $n++;

            return (string) $n;
        };
        self::assertSame('1', $noCache->cache('k', 60, $r));
        self::assertSame('2', $noCache->cache('k', 60, $r));
    }

    public function testViewEventsAndThemeMapping(): void
    {
        $baseDir = $this->tmpDir . '/app/views';
        $themeDir = $this->tmpDir . '/themes/dark/views';
        mkdir($baseDir, 0777, true);
        mkdir($themeDir, 0777, true);
        file_put_contents($baseDir . '/page.php', 'BASE');
        file_put_contents($themeDir . '/page.php', 'THEME');

        $view = new View();
        $view->theme = [$baseDir => $themeDir];
        self::assertSame('THEME', $view->renderFile($baseDir . '/page.php'));

        // fallback to base when the theme file does not exist
        file_put_contents($baseDir . '/only-base.php', 'ONLY-BASE');
        self::assertSame('ONLY-BASE', $view->renderFile($baseDir . '/only-base.php'));

        // view events: params modification (before) / output modification (after)
        file_put_contents($this->tmpDir . '/event-view.php', 'Hi <?= $who ?>');
        $dispatcher = new EventDispatcher();
        $phases = [];
        $dispatcher->listen(ViewEvent::class, static function (ViewEvent $e) use (&$phases): void {
            $phases[] = $e->phase;
            if ($e->phase === ViewEvent::BEFORE) {
                $e->params['who'] = 'Oikaze';
            } else {
                $e->output .= '!';
            }
        });
        $view->events = $dispatcher;
        $output = $view->renderFile($this->tmpDir . '/event-view.php', ['who' => 'World']);

        self::assertSame('Hi Oikaze!', $output);
        self::assertSame([ViewEvent::BEFORE, ViewEvent::AFTER], $phases);
    }
}

/**
 * @phpstan-consistent-constructor
 */
final class WrapWidget extends Widget
{
    public function run(): string
    {
        return '<inner>';
    }

    protected function wrap(string $content): string
    {
        return '<div class="wrap">' . $content . '</div>';
    }
}
