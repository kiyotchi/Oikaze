# command Oikaze\Console\DocBuildGuideCommand

`doc/build-guide`: builds the `guide/` HTML manual from Markdown sources in `guide/src/` (M48). Dependency-free: an internal MD converter covers the documented subset (headings, paragraphs, lists, fenced code, tables, links, emphasis, inline code). The generated HTML uses a shared template (sidebar TOC, prev/next nav, breadcrumbs) with relative links so it can be read via file:// or php -S. Rebuilds are deterministic

```php
DocBuildGuideCommand extends Command
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->describe() : string` | — |
| `->name() : string` | — |
| `->options() : array` | — |
| `->run(array $args = …) : int` | guide/src の Markdown を guide の HTML にビルド(M48) |
