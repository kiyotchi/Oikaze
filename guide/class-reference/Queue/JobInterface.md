# interface Oikaze\Queue\JobInterface

A queued job. Implementations must be serializable (@see \Serializable-ish), so store only simple properties (no closures)

```php
JobInterface
```

```php
namespace Oikaze\Queue;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->handle(Oikaze\Di\Container $container) : void` | — |
