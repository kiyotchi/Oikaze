# command Oikaze\Console\RouteListCommand

`route/list`: prints the resolved URL map of an application — convention-based controller routes (scanned from the psr-4 directory), UrlResolver `pathPrefixes` / `rules` / `classMap`, static templates and the SPA fallback state

```php
RouteListCommand extends Command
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
| `->run(array $args = …) : int` | ルート一覧を表/JSON で出力する(M40) |
