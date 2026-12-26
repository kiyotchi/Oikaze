# interface Oikaze\Log\TargetInterface

A logger target receives accepted entries from {@see \Oikaze\Log\Logger} (M28). Implement this to add custom destinations

```php
TargetInterface
```

```php
namespace Oikaze\Log;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->collect(string $level, string $category, string $message, array $context) : void` | — |
