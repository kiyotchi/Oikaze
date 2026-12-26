# class Oikaze\Log\FileTarget

File target with size- or date-based rotation (M28)

```php
FileTarget implements TargetInterface
```

```php
namespace Oikaze\Log;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$except: array` |  |
| `$levels: ?array` |  |
| `$maxFiles: int` |  |
| `$maxSize: int` |  |
| `$path: string` |  |
| `$rotateBy: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->accepts(string $level, string $category) : bool` | Level whitelist + category blacklist filter |
| `->collect(string $level, string $category, string $message, array $context) : void` | サイズ/日付ローテーション対応のファイル出力(M28) |
