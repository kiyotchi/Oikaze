<?php

declare(strict_types=1);

namespace Oikaze\Support;

/**
 * Markdown → guide HTML builder (M48). Dependency-free; deterministic
 * output; relative links so the site works over file:// and php -S.
 *
 * Documented markdown subset: ATX headings (#{1,4}), paragraphs, unordered/
 * ordered lists (flat + one nested level), fenced code blocks, tables
 * (header + rows), blockquotes, bold/emphasis, inline code, links
 * (relative .md → .html rewrite, unresolved ones are reported).
 */
final class GuideBuilder
{
    /** @var list<string> collected warnings (unresolved links etc.) */
    private array $warnings = [];

    /** @var array{dir: string, outDir: string, out: string}|null active page context for link checks */
    private ?array $linkTarget = null;

    /** @var list<string> html paths that will exist after the build */
    private array $plannedOutputs = [];

    /** @var list<string> markdown pages included in the shared sidebar */
    private array $mdFiles = [];

    private int $pages = 0;

    public function __construct(
        private readonly string $srcDir, // markdown source root
        private readonly string $outDir, // html output root
    ) {
    }

    /** @return list<string> */
    public function warnings(): array
    {
        return $this->warnings;
    }

    public function pageCount(): int
    {
        return $this->pages;
    }

    /**
     * Builds all pages + portal + styles.css.
     *
     * @return list<string> warnings (unresolved links, ...)
     */
    public function build(): array
    {
        $this->warnings = [];
        $this->pages = 0;
        if (!is_dir($this->outDir)) {
            @mkdir($this->outDir, 0777, true);
        }

        $files = $this->markdownFiles();
        $this->mdFiles = $files;
        // planned output tree (link checks run before later pages are written);
        // extraToc targets (e.g. class-reference) are planned too
        $this->plannedOutputs = array_map(
            static fn (string $file): string => self::htmlPathFor($file),
            $files,
        );
        foreach ($this->extraToc as $entry) {
            $this->plannedOutputs[] = $this->stripDepthPrefix((string) $entry['href']);
        }
        $this->writeStyles();
        $this->buildPortal($files);

        foreach ($files as $sourcePath) {
            $this->buildPage($sourcePath, $files);
        }

        return $this->warnings;
    }

    /**
     * The sidebar entries shared by every generated page: md pages plus
     * extra entries registered with addTocEntry() (e.g. class reference).
     *
     * @return list<array{label: string, href: string}>
     */
    /**
     * @param list<string>|null $files
     * @return list<array{label: string, href: string}>
     */
    public function pageToc(?array $files = null): array
    {
        $toc = $this->tocEntries($files ?? $this->mdFiles);
        foreach ($this->extraToc as $entry) {
            $toc[] = $entry;
        }

        return $toc;
    }

    /** @var list<array{label: string, href: string}> */
    private array $extraToc = [];

    /** Registers an entry appended to the shared sidebar (idempotent). */
    public function addTocEntry(string $label, string $href): void
    {
        $href = $this->stripDepthPrefix($href);
        foreach ($this->extraToc as $entry) {
            if ($entry['href'] === $href) {
                return;
            }
        }
        $this->extraToc[] = ['label' => $label, 'href' => $href];
    }

    /**
     * Writes an HTML page through the shared template (sidebar/pager/styles),
     * for generators that produce non-markdown pages (M50 class reference).
     * $relativeHtml is output-root relative (e.g. 'class-reference/Web.html');
     * $bodyHtml is the inner article markup (must be trusted, pre-escaped).
     */
    public function writePage(string $relativeHtml, string $title, string $bodyHtml): void
    {
        $target = $this->outDir . '/' . $relativeHtml;
        $dir = dirname($target);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        file_put_contents($target, $this->template(
            title: $title,
            body: $bodyHtml,
            depth: substr_count($relativeHtml, '/'),
            toc: $this->pageToc(),
            prevNext: [null, null],
            crumb: $title,
        ));
    }

    /** @return list<string> relative .md paths, sorted */
    private function markdownFiles(): array
    {
        /** @var list<string> $result */
        $result = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            $this->srcDir,
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'md') {
                $result[] = (string) substr((string) $file, strlen($this->srcDir) + 1);
            }
        }
        sort($result);

        return $result;
    }

    /**
     * @param list<string> $files
     */
    private function buildPage(string $relative, array $files): void
    {
        $markdown = (string) file_get_contents($this->srcDir . '/' . $relative);
        $this->linkTarget = [
            'dir' => dirname($relative) === '.' ? '' : (string) dirname($relative),
            'outDir' => $this->outDir,
            'out' => $this->outDir,
        ];

        $title = self::firstHeading($markdown) ?? basename($relative, '.md');
        $html = $this->markdownToHtml($markdown, basename($relative));
        $outputPath = self::htmlPathFor($relative);

        $page = $this->template(
            title: $title,
            body: $html,
            depth: substr_count($relative, '/'),
            toc: $this->tocEntries($files),
            prevNext: $this->prevNext($files, $relative),
            crumb: $title,
        );

        $target = $this->outDir . '/' . $outputPath;
        $dir = dirname($target);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        file_put_contents($target, $page);
        $this->pages++;
        $this->linkTarget = null;
    }

    public static function htmlPathFor(string $relative): string
    {
        return preg_replace('/\.md$/', '.html', $relative) ?? $relative;
    }

    private static function firstHeading(string $markdown): ?string
    {
        if (preg_match('/^#\s+(.+)$/m', $markdown, $m) === 1) {
            return trim((string) $m[1]);
        }

        return null;
    }

    /**
     * Sidebar TOC (portal-style label + path) shared by every page.
     *
     * @param list<string> $files
     * @return list<array{label: string, href: string}>
     */
    private function tocEntries(array $files): array
    {
        $entries = [['label' => 'ホーム', 'href' => self::prefixFor(0) . 'index.html']];
        foreach ($files as $file) {
            $markdown = (string) file_get_contents($this->srcDir . '/' . $file);
            $entries[] = [
                'label' => self::firstHeading($markdown) ?? basename($file, '.md'),
                'href' => self::prefixFor(substr_count($file, '/'))
                    . self::htmlPathFor($file),
            ];
        }

        return $entries;
    }

    /** Relative prefix so file:// keeps working at any depth. */
    private static function prefixFor(int $depth): string
    {
        return str_repeat('../', $depth);
    }

    /** Normalizes a link href that may carry '../' prefixes. */
    private function stripDepthPrefix(string $href): string
    {
        $stack = [];
        foreach (explode('/', $href) as $segment) {
            if ($segment === '..') {
                array_pop($stack);
                continue;
            }
            if ($segment !== '.' && $segment !== '') {
                $stack[] = $segment;
            }
        }

        return implode('/', $stack);
    }

    /**
     * @param list<string> $files
     * @return array{0: null|array{label: string, href: string}, 1: null|array{label: string, href: string}}
     */
    private function prevNext(array $files, string $current): array
    {
        $position = array_search($current, $files, true);
        if ($position === false) {
            return [null, null];
        }

        $link = static function (?string $file): ?array {
            if ($file === null) {
                return null;
            }

            return [
                'label' => basename($file, '.md'),
                'href' => self::htmlPathFor($file),
            ];
        };

        return [
            $link($files[$position - 1] ?? null),
            $link($files[$position + 1] ?? null),
        ];
    }

    // ---- markdown conversion --------------------------------------------------------

    /**
     * Pure converter (also used by tests): converts the documented subset.
     * `$file` is only used for warning context.
     */
    public function markdownToHtml(string $markdown, string $file = ''): string
    {
        $lines = preg_split("/\r\n|\n/", $markdown) ?: [];
        $total = count($lines);
        $out = [];
        $index = 0;

        while ($index < $total) {
            $line = $lines[$index];

            if (preg_match('/^\s*```/', $line) === 1) {
                $code = [];
                $index++;
                while ($index < $total && preg_match('/^\s*```/', $lines[$index]) !== 1) {
                    $code[] = $lines[$index];
                    $index++;
                }
                $index++; // closing fence
                $out[] = '<pre><code>' . htmlspecialchars(implode("\n", $code), \ENT_QUOTES, 'UTF-8') . '</code></pre>';

                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.*)$/', $line, $head) === 1) {
                $level = strlen($head[1]) + 1; // content headings render as h2..h5
                $out[] = '<h' . $level . '>' . $this->inline($head[2], $file) . '</h' . $level . '>';
                $index++;

                continue;
            }

            if (trim($line) === '') {
                $index++;

                continue;
            }

            if (preg_match('/^>\s?/', $line) === 1) {
                $quote = [];
                while ($index < $total && preg_match('/^>\s?/', $lines[$index]) === 1) {
                    $quote[] = preg_replace('/^>\s?/', '', $lines[$index]);
                    $index++;
                }
                $out[] = '<blockquote><p>' . $this->inline(implode(' ', $quote), $file) . '</p></blockquote>';

                continue;
            }

            if (preg_match('/^\|.*\|\s*$/', $line) === 1
                && $index + 1 < $total
                && preg_match('/^\|[\s:|-]+\|\s*$/', $lines[$index + 1]) === 1
            ) {
                [$tableHtml, $index] = $this->parseTable($lines, $index, $file);
                $out[] = $tableHtml;

                continue;
            }

            if (preg_match('/^(\s*)[-*+]\s+/', $line, $bullet) === 1) {
                [$html, $index] = $this->parseList($lines, $index, 'ul', $file);
                $out[] = $html;

                continue;
            }

            if (preg_match('/^(\s*)\d+[\.)]\s+/', $line) === 1) {
                [$html, $index] = $this->parseList($lines, $index, 'ol', $file);
                $out[] = $html;

                continue;
            }

            $paragraph = [];
            while ($index < $total
                && trim($lines[$index]) !== ''
                && preg_match('/^\s*(```|#{1,4}\s|>|\||[-*+]\s|\d+[\.)]\s)/', $lines[$index]) !== 1
            ) {
                $paragraph[] = $lines[$index];
                $index++;
            }
            $out[] = '<p>' . $this->inline(implode(' ', $paragraph), $file) . '</p>';
        }

        return implode("\n", $out);
    }

    /** @return array{0: string, 1: int} html, next index */
    /**
     * @param list<string> $lines
     * @return array{0: string, 1: int} html, next index
     */
    private function parseTable(array $lines, int $start, string $file): array
    {
        $headers = self::tableCells($lines[$start]);
        $index = $start + 2;
        $rows = [];
        while ($index < count($lines) && preg_match('/^\|.*\|\s*$/', $lines[$index]) === 1) {
            $rows[] = self::tableCells($lines[$index]);
            $index++;
        }

        $cell = static fn (string $content): string => preg_match('/^\s*`[^`]+`\s*$/', $content) === 1
            ? '<code>' . htmlspecialchars(trim($content, '` '), \ENT_QUOTES, 'UTF-8') . '</code>'
            : htmlspecialchars($content, \ENT_QUOTES, 'UTF-8');

        $rowHtml = static function (array $cells, string $tag) use ($cell): string {
            return '<tr>' . implode('', array_map(
                static fn (string $content): string => '<' . $tag . '>' . $cell($content) . '</' . $tag . '>',
                $cells,
            )) . '</tr>';
        };
        $html = '<table><thead>' . $rowHtml($headers, 'th') . '</thead><tbody>'
            . implode('', array_map(static fn (array $cells): string => $rowHtml($cells, 'td'), $rows))
            . '</tbody></table>';

        return [$html, $index];
    }

    /** @return list<string> */
    private static function tableCells(string $row): array
    {
        $trimmed = trim($row);
        $trimmed = preg_replace('/^\|/', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\\|$/', '', $trimmed) ?? $trimmed;

        return array_map('trim', explode('|', $trimmed));
    }

    /**
     * Flat and one-level-nested lists. Nested items are indented at least
     * two spaces more than their parent bullet.
     *
     * @return array{0: string, 1: int} html, next index
     */
    /**
     * @param list<string> $lines
     * @return array{0: string, 1: int} html, next index
     */
    private function parseList(array $lines, int $start, string $tag, string $file): array
    {
        $pattern = $tag === 'ul'
            ? '/^( *)([-*+])\s+(.*)$/'
            : '/^( *)(\d+)[\.)]\s+(.*)$/';

        $index = $start;
        $total = count($lines);
        $baseIndent = null;

        /** @var list<array{text: string, children: list<string>}> $items */
        $items = [];
        $current = -1;

        while ($index < $total) {
            $line = $lines[$index];
            if (trim($line) === '') {
                $index++;
                continue;
            }
            if (preg_match($pattern, $line, $m) !== 1) {
                break;
            }
            $indent = strlen($m[1]);
            $baseIndent ??= $indent;

            if ($indent < $baseIndent) {
                break; // belongs to an outer list
            }
            if ($indent === $baseIndent) {
                $items[] = ['text' => trim($m[3]), 'children' => []];
                $current = count($items) - 1;
                $index++;

                continue;
            }

            // deeper indent → child of the current top-level item
            if ($current !== -1) {
                $items[$current]['children'][] = trim($m[3]);
            }
            $index++;
        }

        $html = '<' . $tag . '>';
        foreach ($items as $item) {
            $html .= '<li>' . $this->inline($item['text'], $file);
            if ($item['children'] !== []) {
                $html .= '<' . $tag . '>';
                foreach ($item['children'] as $child) {
                    $html .= '<li>' . $this->inline($child, $file) . '</li>';
                }
                $html .= '</' . $tag . '>';
            }
            $html .= '</li>';
        }
        $html .= '</' . $tag . '>';

        return [$html, $index];
    }

    /** Inline markdown syntax. */
    private function inline(string $text, string $file): string
    {
        $text = htmlspecialchars($text, \ENT_NOQUOTES, 'UTF-8');

        // inline code first so it is not further processed
        $text = preg_replace_callback(
            '/`([^`]+)`/',
            static fn (array $m): string => '<code>' . $m[1] . '</code>',
            $text,
        ) ?? $text;

        // links [label](target.md#anchor or http...) — .md → .html rewrite + existence check
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            function (array $m) use ($file): string {
                [$label, $target] = [$m[1], $m[2]];
                if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://') || str_starts_with($target, '#')) {
                    return '<a href="' . $target . '">' . $label . '</a>';
                }
                $target = preg_replace('/\.md(?=[#.)]|$)/', '.html', $target) ?? $target;

                // unresolved relative target → warning (checked against the planned tree)
                if ($this->linkTarget !== null) {
                    $target = str_contains($target, '#') ? substr($target, 0, (int) strpos($target, '#')) : $target;
                    // resolve from the current page's directory inside the output tree
                    $segments = explode('/', $this->linkTarget['dir'] !== '' ? $this->linkTarget['dir'] . '/' . $target : $target);
                    $stack = [];
                    foreach ($segments as $segment) {
                        if ($segment === '..') {
                            array_pop($stack);
                            continue;
                        }
                        if ($segment !== '.' && $segment !== '') {
                            $stack[] = $segment;
                        }
                    }
                    $planned = implode('/', $stack);

                    if (!in_array($planned, $this->plannedOutputs, true)) {
                        $this->warnings[] = $file . ': unresolved link "' . $target . '"';
                    }
                }

                return '<a href="' . $target . '">' . $label . '</a>';
            },
            $text,
        ) ?? $text;

        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $text) ?? $text;

        return $text;
    }

    // ---- templates -----------------------------------------------------------------

    /**
     * @param list<array{label: string, href: string}> $toc
     * @param array{0: null|array{label: string, href: string}, 1: null|array{label: string, href: string}} $prevNext
     */
    private function template(string $title, string $body, int $depth, array $toc, array $prevNext, string $crumb): string
    {
        [$prev, $next] = $prevNext;
        $prefix = self::prefixFor($depth);

        $tocHtml = '';
        foreach ($toc as $entry) {
            $tocHtml .= '<li><a href="' . htmlspecialchars($prefix . $entry['href'], \ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($entry['label'], \ENT_QUOTES, 'UTF-8') . '</a></li>';
        }

        $prevHtml = $prev !== null
            ? '<a class="nav-link" href="' . $prefix . $prev['href'] . '">← ' . $prev['label'] . '</a>'
            : '<span class="nav-link muted">← 前のページ</span>';
        $nextHtml = $next !== null
            ? '<a class="nav-link" href="' . $prefix . $next['href'] . '">' . $next['label'] . ' →</a>'
            : '<span class="nav-link muted">次のページ →</span>';

        return <<<HTML
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$this->escape($title)} — Oikaze guide</title>
<link rel="stylesheet" href="{$prefix}styles.css">
</head>
<body>
<div class="guide-layout">
    <aside class="guide-sidebar">
        <a class="guide-brand" href="{$prefix}index.html">Oikaze guide</a>
        <ul class="guide-toc">{$tocHtml}</ul>
    </aside>
    <main class="guide-content">
        <nav class="guide-crumbs">{$this->escape($crumb)}</nav>
        <article>
{$body}
        </article>
        <nav class="guide-pager">{$prevHtml}{$nextHtml}</nav>
    </main>
</div>
</body>
</html>
HTML;
    }

    /**
     * @param list<string> $files
     */
    private function buildPortal(array $files): void
    {
        $entries = '';
        foreach ($files as $file) {
            $markdown = (string) file_get_contents($this->srcDir . '/' . $file);
            $title = self::firstHeading($markdown) ?? basename($file, '.md');
            $href = self::htmlPathFor($file);
            $entries .= '<li><a href="' . $this->escape($href) . '">' . $this->escape($title) . '</a></li>';
        }
        // extra pages (class reference) registered via addTocEntry()
        foreach ($this->extraToc as $entry) {
            $entries .= '<li><a href="' . $this->escape((string) $entry['href']) . '">'
                . $this->escape((string) $entry['label']) . '</a></li>';
        }

        $html = <<<HTML
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Oikaze guide</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="guide-layout">
    <aside class="guide-sidebar">
        <span class="guide-brand">Oikaze guide</span>
    </aside>
    <main class="guide-content">
        <h1>Oikaze ガイド</h1>
        <ul class="guide-portal">{$entries}</ul>
    </main>
</div>
</body>
</html>
HTML;
        file_put_contents($this->outDir . '/index.html', $html);
    }

    private function writeStyles(): void
    {
        $css = <<<'CSS'
:root{--ink:#0f172a;--muted:#64748b;--accent:#0284c7;--bg:#f8fafc;--line:#e2e8f0}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:var(--bg);line-height:1.7}
.guide-layout{display:flex;min-height:100vh}
.guide-sidebar{width:260px;flex:0 0 260px;padding:24px 16px;border-right:1px solid var(--line);background:#fff;position:sticky;top:0;align-self:flex-start;max-height:100vh;overflow-y:auto}
.guide-brand{font-weight:700;font-size:17px;color:var(--accent);text-decoration:none;display:block;margin-bottom:16px}
.guide-toc,.guide-portal{list-style:none;padding:0;margin:0}
.guide-toc li a,.guide-portal li a{display:block;padding:6px 10px;border-radius:8px;color:var(--ink);text-decoration:none;font-size:14px}
.guide-toc li a:hover,.guide-portal li a:hover{background:#eff6ff;color:var(--accent)}
.guide-content{flex:1;padding:32px 40px;max-width:980px;margin:0 auto}
.guide-crumbs{font-size:12px;color:var(--muted);margin-bottom:20px}
article pre{background:#0f172a;color:#e2e8f0;padding:14px 16px;border-radius:10px;overflow-x:auto;font-size:13px;line-height:1.6}
article code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.92em}
article pre code{background:transparent;color:inherit;padding:0}
article :not(pre)>code{background:#e2e8f0;padding:1px 5px;border-radius:5px}
article table{border-collapse:collapse;width:100%;margin:16px 0;font-size:14px}
article th,article td{border:1px solid var(--line);padding:6px 10px;text-align:left}
article th{background:#fff}
article blockquote{border-left:4px solid var(--accent);margin:12px 0;padding:8px 16px;background:#fff;color:var(--muted)}
article a{color:var(--accent)}
article h2{border-bottom:1px solid var(--line);padding-bottom:6px;margin-top:34px}
.guide-pager{display:flex;justify-content:space-between;margin-top:36px;padding-top:16px;border-top:1px solid var(--line)}
.nav-link{color:var(--accent);text-decoration:none}
.nav-link.muted{color:var(--muted)}
@media (max-width:900px){.guide-sidebar{display:none}.guide-content{padding:20px 16px}}
CSS;
        file_put_contents($this->outDir . '/styles.css', $css);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES, 'UTF-8');
    }
}
