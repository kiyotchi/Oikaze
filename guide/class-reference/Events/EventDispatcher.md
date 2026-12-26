# class Oikaze\Events\EventDispatcher

PSR-14 event dispatcher (M22)

```php
EventDispatcher implements EventDispatcherInterface
```

```php
namespace Oikaze\Events;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$dispatchCount: int` | dispatched-event counter (M42 debug toolbar) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->dispatch(object $event) : object` | イベントを発火(Stoppable の早期停止にも対応) |
| `->hasListeners(string $eventClass) : bool` | — |
| `->listen(string $eventClass, callable $listener, int $priority = 0) : void` | — |
