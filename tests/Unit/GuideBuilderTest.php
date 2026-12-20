<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Console\Application as ConsoleApp;
use Oikaze\Console\DocBuildGuideCommand;
use Oikaze\Support\GuideBuilder;
use PHPUnit\Framework\TestCase;

/**
 * M48: guide HTML build — markdown conversion subset, template assembly,
 * portal, relative links.
 */
final class GuideBuilderTest extends TestCase
{
    private string $src;

    private string $out;

    protected function setUp(): void
    {
        $this->src = sys_get_temp_dir() . '/oikaze-guide-src-' . bin2hex(random_bytes(4));
        $this->out = $this->src . '-out';
        mkdir($this->src . '/user-guide', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->src) . ' ' . escapeshellarg($this->out));
    }

    // ---- markdown subset ------------------------------------------------------------

    public function testMarkdownSubsetConversion(): void
    {
        $builder = new GuideBuilder($this->src, $this->out);
        $html = $builder->markdownToHtml(<<<'MD'
# 見出し1

段落テキスト **太字** と *強調* と `コード`。

## 見出し2

- 項目 A
  - ネスト B
- 項目 C

1. 一番
2. 二番

> 引用文です

| 列A | 列B |
|---|---|
| 1 | `コード` |

[内部](other.md) [外部](https://example.com/x) [アンカー](#anch)
MD);
        self::assertStringContainsString('<h2>見出し1</h2>', $html);
        self::assertStringContainsString('<strong>太字</strong>', $html);
        self::assertStringContainsString('<em>強調</em>', $html);
        self::assertStringContainsString('<code>コード</code>', $html);
        self::assertStringContainsString('<h3>見出し2</h3>', $html);
        self::assertSame(1, substr_count($html, '<li>項目 A<ul>'));
        self::assertStringContainsString('<ul><li>ネスト B</li></ul>', $html);
        self::assertStringContainsString('<ol><li>一番</li><li>二番</li></ol>', $html);
        self::assertStringContainsString('<blockquote><p>引用文です</p></blockquote>', $html);
        self::assertStringContainsString('<td><code>コード</code></td>', $html);
        self::assertStringContainsString('<a href="other.html">内部</a>', $html);
        self::assertStringContainsString('<a href="https://example.com/x">外部</a>', $html);
        self::assertStringContainsString('<a href="#anch">アンカー</a>', $html);
    }

    public function testFencedCodeIsEscapedVerbatim(): void
    {
        $builder = new GuideBuilder($this->src, $this->out);
        $html = $builder->markdownToHtml("```bash\nbin/oikaze new <App> && echo \"x\"\n```");
        self::assertStringContainsString('&lt;App&gt;', $html);
        self::assertStringContainsString('&quot;x&quot;', $html);
        self::assertStringNotContainsString('<App>', $html);
    }

    // ---- full build -------------------------------------------------------------------

    public function testBuildProducesPortalPagesStylesAndPager(): void
    {
        file_put_contents($this->src . '/startup.md', "# スタートアップ\n\n本文 [目次](user-guide/toc.md)。\n");
        file_put_contents($this->src . '/user-guide/toc.md', "# 目次\n\n内容です。\n");

        $builder = new GuideBuilder($this->src, $this->out);
        $builder->build();

        self::assertFileExists($this->out . '/index.html');
        self::assertFileExists($this->out . '/startup.html');
        self::assertFileExists($this->out . '/user-guide/toc.html');
        self::assertFileExists($this->out . '/styles.css');
        self::assertSame(2, $builder->pageCount());

        $startup = (string) file_get_contents($this->out . '/startup.html');
        self::assertStringContainsString('<link rel="stylesheet" href="styles.css">', $startup);
        self::assertStringContainsString('href="user-guide/toc.html"', $startup);       // body link
        self::assertStringContainsString('<a class="nav-link" href="user-guide/toc.html">toc →</a>', $startup);

        // nested page links back with ../
        $toc = (string) file_get_contents($this->out . '/user-guide/toc.html');
        self::assertStringContainsString('href="../startup.html"', $toc);
        self::assertStringContainsString('href="../index.html"', $toc);
    }

    public function testPortalListsExtraTocPages(): void
    {
        file_put_contents($this->src . '/a.md', "# A\n\nx\n");

        $builder = new GuideBuilder($this->src, $this->out);
        $builder->addTocEntry('クラスリファレンス', 'class-reference/index.html');
        $builder->build();

        $portal = (string) file_get_contents($this->out . '/index.html');
        self::assertStringContainsString('href="class-reference/index.html"', $portal);
        self::assertStringContainsString('クラスリファレンス', $portal);
    }

    public function testBuildIsDeterministic(): void
    {
        file_put_contents($this->src . '/a.md', "# A\n\nx\n");
        file_put_contents($this->src . '/b.md', "# B\n\ny\n");

        $first = new GuideBuilder($this->src, $this->out);
        $first->build();
        $runOne = [(string) file_get_contents($this->out . '/a.html'), (string) file_get_contents($this->out . '/index.html')];

        $second = new GuideBuilder($this->src, $this->out);
        $second->build();
        $runTwo = [(string) file_get_contents($this->out . '/a.html'), (string) file_get_contents($this->out . '/index.html')];

        self::assertSame($runOne, $runTwo, 'rebuild must be deterministic');
    }

    // ---- CLI ---------------------------------------------------------------------------

    public function testCliBuildsGuideAndReportsWarnings(): void
    {
        file_put_contents($this->src . '/a.md', "# A\n\n[壊れ](missing-file.md) リンク。\n");

        $console = new ConsoleApp(['doc/build-guide' => DocBuildGuideCommand::class], envPath: null);
        ob_start();
        $exit = $console->run(['oikaze', 'doc/build-guide', '--src=' . $this->src, '--out=' . $this->out]);
        $out = (string) ob_get_clean();

        self::assertSame(0, $exit, $out);
        self::assertFileExists($this->out . '/a.html');

        ob_start();
        $exitStrict = $console->run(['oikaze', 'doc/build-guide', '--src=' . $this->src, '--out=' . $this->out, '--strict']);
        ob_end_clean();
        self::assertSame(1, $exitStrict);
    }
}
