# class Oikaze\View\ViewEvent

PSR-14 view event dispatched before/after View::renderFile() (M24). Listeners can inspect or modify `$params` (before) and `$output` (after)

```php
ViewEvent
```

```php
namespace Oikaze\View;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const AFTER` |  |
| `const BEFORE` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$file: string` |  |
| `$output: ?string` |  |
| `$params: array` |  |
| `$phase: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $file, array $params, string $phase, ?string $output = null)` | — |
