# class Oikaze\Log\Logger

Multi-target PSR-3 logger (M28). Entries are dispatched to every {@see TargetInterface} that accepts the level/category; the legacy "single file path" constructor keeps working

```php
Logger implements LoggerInterface
```

```php
namespace Oikaze\Log;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$except: array` |  |
| `$path: ?string` | legacy convenience: implicit file target when set (and no targets given) |
| `$redactKeys: array` | Keys whose values are masked in log context (case-insensitive substring match on each array key, applied recursively).監査修正: context のパスワード・ トークン・API キー等がそのままログに書かれるのを防ぐ。 |
| `$targets: array` | Targets as instances, class strings or `['class' => ..., ...props]` arrays (the latter two are instantiated lazily, once) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?string $path = null, array $config = …)` | — |
| `->addTarget(Oikaze\Log\TargetInterface $target) : void` | — |
| `->alert(Stringable|string $message, array $context = …) : void` | Action must be taken immediately |
| `->critical(Stringable|string $message, array $context = …) : void` | Critical conditions |
| `->debug(Stringable|string $message, array $context = …) : void` | Detailed debug information |
| `->emergency(Stringable|string $message, array $context = …) : void` | System is unusable |
| `->error(Stringable|string $message, array $context = …) : void` | Runtime errors that do not require immediate action but should typically be logged and monitored |
| `->info(Stringable|string $message, array $context = …) : void` | Interesting events |
| `->log($level, Stringable|string $message, array $context = …) : void` | マルチターゲットのロギング(levels/except/category フィルタ・placeholder 展開)(M28) |
| `->notice(Stringable|string $message, array $context = …) : void` | Normal but significant events |
| `->warning(Stringable|string $message, array $context = …) : void` | Exceptional occurrences that are not errors |
