<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * Markdown (M68), Yii2 `yii\helpers\Markdown` style: cebe/markdown wrapper.
 *
 *   Markdown::process('# Header');   // <h1>Header</h1>
 *   Markdown::process('**x**', 'extra');
 */
final class Markdown extends BaseMarkdown
{
    /**
     * Converts Markdown into HTML.
     *
     * @param string $markdown the Markdown text
     * @param string $flavour one of `markdown`, `gfm` (default), `extra`
     */
    public static function process(string $markdown, string $flavour = 'gfm'): string
    {
        return parent::process($markdown, $flavour);
    }

    /**
     * Converts a single line / paragraph of Markdown into inline HTML.
     *
     * @param string $flavour one of `markdown`, `gfm` (default), `extra`
     */
    public static function processParagraph(string $markdown, string $flavour = 'gfm'): string
    {
        return parent::processParagraph($markdown, $flavour);
    }

    /**
     * Returns whether the given flavour is supported.
     */
    public static function supports(string $flavour): bool
    {
        return parent::supports($flavour);
    }
}
