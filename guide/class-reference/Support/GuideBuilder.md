# class Oikaze\Support\GuideBuilder

Markdown → guide HTML builder (M48). Dependency-free; deterministic output; relative links so the site works over file:// and php -S

```php
GuideBuilder
```

```php
namespace Oikaze\Support;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $srcDir, string $outDir)` | — |
| `->addTocEntry(string $label, string $href) : void` | Registers an entry appended to the shared sidebar (idempotent) |
| `->build() : array` | Builds all pages + portal + styles.css |
| `GuideBuilder::htmlPathFor(string $relative) : string` | — |
| `->markdownToHtml(string $markdown, string $file = '') : string` | Pure converter (also used by tests): converts the documented subset. `$file` is only used for warning context |
| `->pageCount() : int` | — |
| `->pageToc(?array $files = null) : array` | — |
| `->warnings() : array` | — |
| `->writePage(string $relativeHtml, string $title, string $bodyHtml) : void` | Writes an HTML page through the shared template (sidebar/pager/styles), for generators that produce non-markdown pages (M50 class reference). $relativeHtml is output-root relative (e.g. 'class-reference/Web.html'); $bodyHtml is the inner article markup (must be trusted, pre-escaped) |
