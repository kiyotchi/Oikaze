<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use cebe\markdown\GithubMarkdown;
use cebe\markdown\Markdown as ClassicMarkdown;
use cebe\markdown\MarkdownExtra;
use cebe\markdown\Parser;

/**
 * Base class for Markdown (M68), Yii2 `BaseMarkdown` style.
 *
 * Wraps {@link https://github.com/cebe/markdown cebe/markdown} — the same
 * dependency Yii2 uses — with three flavours: `markdown` (original),
 * `gfm` (GitHub flavour, default) and `extra`.
 */
class BaseMarkdown
{
    /**
     * Supported cebe/markdown flavours.
     *
     * @var array<string, bool>
     */
    protected const FLAVOURS = ['markdown' => true, 'gfm' => true, 'extra' => true];

    /**
     * Converts Markdown into HTML.
     *
     *   Markdown::process('# Header');          // <h1>Header</h1>
     *   Markdown::process('a_b_c', 'markdown'); // original flavour keeps `_`
     *
     * @param string $markdown the Markdown text
     * @param string $flavour one of `markdown`, `gfm` (default), `extra`
     * @return string the rendered HTML (trust the source; purify with
     *  {@see HtmlPurifier::process()} when the text is user-supplied)
     */
    protected static function process(string $markdown, string $flavour = 'gfm'): string
    {
        $parser = static::parser(static::resolveFlavour($flavour, 'gfm'));

        return (string) $parser->parse($markdown);
    }

    /**
     * Converts a single line / paragraph of Markdown into inline HTML.
     *
     * @param string $flavour one of `markdown`, `gfm` (default), `extra`
     */
    protected static function processParagraph(string $markdown, string $flavour = 'gfm'): string
    {
        $parser = static::parser(static::resolveFlavour($flavour, 'gfm'));

        return (string) $parser->parseParagraph($markdown);
    }

    /**
     * Returns whether the given flavour is supported.
     */
    protected static function supports(string $flavour): bool
    {
        return array_key_exists(strtolower($flavour), static::FLAVOURS);
    }

    /**
     * Instantiates the cebe parser for a flavour.
     */
    protected static function parser(string $flavour): Parser
    {
        return match ($flavour) {
            'markdown' => new ClassicMarkdown(),
            'extra' => new MarkdownExtra(),
            default => new GithubMarkdown(),
        };
    }

    /**
     * Normalises a flavour name, falling back to `$default` for unknown input.
     */
    protected static function resolveFlavour(string $flavour, string $default): string
    {
        $flavour = strtolower($flavour);

        return array_key_exists($flavour, static::FLAVOURS) ? $flavour : $default;
    }
}
