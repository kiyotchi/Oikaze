<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Assets\AssetManager;
use Oikaze\Tests\Support\FontAsset;
use Oikaze\Tests\Support\StyleAsset;
use Oikaze\Web\Html;
use Oikaze\Web\View;
use PHPUnit\Framework\TestCase;

final class ViewAndAssetTest extends TestCase
{
    private string $publishDir;

    protected function setUp(): void
    {
        $this->publishDir = sys_get_temp_dir() . '/oikaze-assets-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->publishDir)) {
            foreach ((array) glob($this->publishDir . '/*') as $file) {
                @unlink((string) $file);
            }
            @rmdir($this->publishDir);
        }
    }

    public function testHeadRendersTitleMetaCssJs(): void
    {
        $view = new View();
        $view->setTitle('タイトル');
        $view->registerMeta(['name' => 'description', 'content' => 'Oikaze test']);
        $view->registerCss('h1{color:red}');
        $view->registerCssFile('/css/app.css', ['media' => 'screen']);
        $view->registerJs('console.log(1);');
        $view->registerJsFile('/js/app.js', ['defer' => '']);

        $head = $view->head();

        self::assertStringContainsString('<title>タイトル</title>', $head);
        self::assertStringContainsString('<meta name="description" content="Oikaze test">', $head);
        self::assertStringContainsString('<style>', $head);
        self::assertStringContainsString('h1{color:red}', $head);
        self::assertStringContainsString('<link rel="stylesheet" href="/css/app.css" media="screen">', $head);
        self::assertStringContainsString('<script src="/js/app.js" defer>', $head);
        self::assertStringContainsString('console.log(1);', $head);
    }

    public function testHtmlEncodeAndTags(): void
    {
        self::assertSame('&lt;b&gt;&amp;&quot;', Html::encode('<b>&"'));
        self::assertSame('<img src="a.png">', Html::tag('img', '', ['src' => 'a.png']));
        self::assertSame('<p class="x">hi</p>', Html::tag('p', 'hi', ['class' => 'x']));
        self::assertSame('<a href="/a" data-x="1">go</a>', Html::a('go', '/a', ['data-x' => 1]));
        self::assertSame('<input type="text" name="n" value="v">', Html::input('text', 'n', 'v'));
        self::assertStringContainsString('<select name="s"><option value="1" selected>one</option></select>', Html::select('s', ['1' => 'one'], ['1']));
        self::assertSame('<button class="b">送信</button>', Html::button('送信', ['class' => 'b']));
    }

    public function testAssetManagerPublishesHashedFiles(): void
    {
        $manager = new AssetManager(basePath: $this->publishDir);

        [$cssUrls, $jsUrls] = $manager->ensure([FontAsset::class]);

        // FontAsset depends on StyleAsset: dependency css comes first.
        self::assertCount(1, $cssUrls);
        self::assertStringStartsWith('/assets/style-', $cssUrls[0]);
        self::assertCount(1, $jsUrls);
        self::assertStringStartsWith('/assets/app-', $jsUrls[0]);

        self::assertFileExists($this->publishDir . '/' . basename($cssUrls[0]));
        self::assertFileExists($this->publishDir . '/' . basename($jsUrls[0]));

        // stable URL on repeat calls
        $second = $manager->ensure([FontAsset::class, StyleAsset::class]);
        self::assertSame($cssUrls, $second[0]);
    }

    public function testViewRegisterAssetPublishesThroughManager(): void
    {
        $view = new View(new AssetManager(basePath: $this->publishDir));

        $view->registerAsset(StyleAsset::class);
        $head = $view->head();

        self::assertStringContainsString('<link rel="stylesheet" href="/assets/style-', $head);
    }
}
