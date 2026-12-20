<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Soyokaze\TemplateLoader;

/**
 * `doc/build-guide`: builds the `guide/` HTML manual from Markdown sources
 * in `guide/src/` (M48). Dependency-free: an internal MD converter covers
 * the documented subset (headings, paragraphs, lists, fenced code, tables,
 * links, emphasis, inline code). The generated HTML uses a shared template
 * (sidebar TOC, prev/next nav, breadcrumbs) with relative links so it can
 * be read via file:// or php -S. Rebuilds are deterministic.
 */
final class DocBuildGuideCommand extends Command
{
    private const SRC_DIR = 'guide/src';

    private const OUT_DIR = 'guide';

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--src=DIR' => 'markdown source root (default: guide/src)',
            '--out=DIR' => 'html output root (default: guide)',
            '--strict' => 'exit 1 on unresolved links / parse warnings',
        ];
    }

    public function name(): string
    {
        return 'doc/build-guide';
    }

    public function describe(): string
    {
        return 'Build the guide/ HTML manual from guide/src/*.md (dependency-free, deterministic)';
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $src = rtrim((string) ($this->optValue($args, 'src', self::SRC_DIR) ?? self::SRC_DIR), '/');
        $out = rtrim((string) ($this->optValue($args, 'out', self::OUT_DIR) ?? self::OUT_DIR), '/');
        $strict = $this->hasFlag($args, '--strict');

        if (!is_dir($src)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'guideSrcMissing', ['dir' => $src]) . "\n");

            return 1;
        }

        $builder = new \Oikaze\Support\GuideBuilder($src, $out);
        // the class reference shares the sidebar; register before the build so its
        // pages count as planned outputs for the unresolved-link check
        $builder->addTocEntry('クラスリファレンス', 'class-reference/index.html');
        $warnings = $builder->build();
        // M50: the class reference shares the guide template; refresh it too
        \Oikaze\Soyokaze\DocClassList::write($builder, $out . '/class-reference', 'src');

        $pages = $builder->pageCount();
        echo \Oikaze\Base\I18N::translate('cli', 'guideBuilt', [
            'pages' => (string) $pages,
            'dir' => $out,
        ]) . "\n";

        if ($warnings !== []) {
            foreach ($warnings as $warning) {
                fwrite(\STDERR, 'warning: ' . $warning . "\n");
            }
            if ($strict) {
                return 1;
            }
        }

        return 0;
    }
}
