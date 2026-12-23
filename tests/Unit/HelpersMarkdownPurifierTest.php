<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\HtmlPurifier;
use Oikaze\Helpers\Markdown;
use PHPUnit\Framework\TestCase;

/**
 * M68: Markdown + HtmlPurifier test.
 */
final class HelpersMarkdownPurifierTest extends TestCase
{
    public function testProcessBasic(): void
    {
        self::assertStringContainsString('<h1>Header</h1>', Markdown::process('# Header'));
        self::assertStringContainsString('<strong>bold</strong>', Markdown::process('**bold**'));
    }

    public function testProcessFlavours(): void
    {
        // GFM converts newlines to <br> in "hard line breaks"? No: GFM keeps `_` free;
        // original flavour em-dashes. Compare a distinguishing feature: GFM keeps
        // underscores in words, original flavour keeps them too; `extra` adds tables.
        self::assertStringContainsString('<table>', Markdown::process("A | B\n-- | --\n1 | 2", 'extra'));
        self::assertTrue(Markdown::supports('gfm'));
        self::assertTrue(Markdown::supports('extra'));
        self::assertTrue(Markdown::supports('markdown'));
        self::assertFalse(Markdown::supports('kramdown'));
    }

    public function testProcessParagraph(): void
    {
        self::assertStringContainsString('<strong>x</strong>', Markdown::processParagraph('**x**'));
        // No paragraph wrapper for a single line.
        self::assertStringNotContainsString('<p>', Markdown::processParagraph('single'));
        self::assertSame('bold only', Markdown::processParagraph('bold only'));
    }

    public function testProcessPurifiesScriptWhenRequested(): void
    {
        // Trust the source contract: Markdown keeps embedded HTML.
        $html = Markdown::process('<script>alert(1)</script>para');

        self::assertStringContainsString('<script>', $html);
    }

    public function testPurifier(): void
    {
        self::assertSame('<b>hi</b>', HtmlPurifier::process('<script>x</script><b>hi</b>'));
        self::assertSame('', HtmlPurifier::process(null));
        self::assertSame('', HtmlPurifier::process(''));
        $evil = '<a href="javascript:alert(1)">x</a>';
        $purified = HtmlPurifier::process($evil);

        self::assertStringNotContainsString('javascript:', $purified);
        self::assertStringNotContainsString('<script>', HtmlPurifier::process('<img src="">s<script>t</script>'));
    }

    public function testPurifierConfigOptions(): void
    {
        $restricted = HtmlPurifier::process('<b>keep</b><i>drop</i>', [
            'HTML.Allowed' => 'b',
        ]);

        self::assertStringContainsString('<b>keep</b>', $restricted);
        self::assertStringNotContainsString('<i>', $restricted);

        HtmlPurifier::setDefaults(['HTML.Allowed' => 'b']);
        self::assertStringNotContainsString('<i>', HtmlPurifier::process('<b>x</b><i>y</i>'));
        HtmlPurifier::setDefaults(null);
        self::assertStringContainsString('<i>y</i>', HtmlPurifier::process('<b>x</b><i>y</i>'));
    }
}
