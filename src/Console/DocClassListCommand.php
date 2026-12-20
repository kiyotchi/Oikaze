<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Support\GuideBuilder;

/**
 * `doc/class-list`: generates the class reference (M50) — an HTML page per
 * Oikaze namespace (public methods / properties / constants + PHPDoc
 * summary), written through the guide builder's shared template.
 *
 *   bin/oikaze doc/class-list [--out=guide/class-reference]
 */
final class DocClassListCommand extends Command
{
    public function name(): string
    {
        return 'doc/class-list';
    }

    public function describe(): string
    {
        return 'Generate the class reference HTML (public API per namespace; used by doc/build-guide)';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return [
            '--out=DIR' => 'class reference output directory (default: guide/class-reference)',
            '--src=DIR' => 'framework source root (default: src)',
        ];
    }

    /** @param list<string> $args */
    public function run(array $args = []): int
    {
        $out = rtrim((string) ($this->optValue(args: $args, option: 'out', default: 'guide/class-reference') ?? 'guide/class-reference'), '/');
        $src = rtrim((string) ($this->optValue(args: $args, option: 'src', default: 'src') ?? 'src'), '/');

        // the class reference shares the guide template/styles, so its root is --out/..
        $guide = new GuideBuilder($src, dirname($out) === '.' ? 'guide' : dirname($out));
        $written = \Oikaze\Soyokaze\DocClassList::write($guide, $out, $src);
        echo \Oikaze\Base\I18N::translate('cli', 'docClassList', [
            'namespaces' => (string) $written,
            'dir' => $out,
        ]) . "\n";

        return 0;
    }
}
