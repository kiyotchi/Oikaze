# class Oikaze\Soyokaze\FileDiff

Unified diff of GeneratedFile contents against the files on disk (M47): used by the Soyokaze Web UI dry-run preview to show what `apply()` would add or change before anything is written

```php
FileDiff
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `FileDiff::diff(string $old, string $new) : string` | Compact unified diff (-/+/context) between old and new content |
| `FileDiff::summarize(array $files) : array` | One diff entry per generated file |
