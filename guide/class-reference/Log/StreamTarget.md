# class Oikaze\Log\StreamTarget

Stream target: writes to any PHP stream (php://stdout, php://stderr, ...) opened lazily on first write. Levels/except filtering matches FileTarget

```php
StreamTarget implements TargetInterface
```

```php
namespace Oikaze\Log;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$except: array` |  |
| `$levels: ?array` |  |
| `$stream: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->accepts(string $level, string $category) : bool` | Level whitelist + category blacklist filter |
| `->collect(string $level, string $category, string $message, array $context) : void` | stdout/stderr への出力(M28) |
| `StreamTarget::forStream($stream, array $config = …) : self` | Creates a target writing to an already-open stream (tests / custom sinks) |
