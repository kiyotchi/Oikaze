# class Oikaze\Events\Event

Event object used by {@see \Oikaze\Base\Component::trigger()}. Implements PSR-14 StoppableEventInterface so handlers can stop propagation

```php
Event implements StoppableEventInterface
```

```php
namespace Oikaze\Events;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$data: array` |  |
| `$name: string` |  |
| `$sender: object` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name, object $sender, array $data = …)` | — |
| `->isPropagationStopped() : bool` | — |
| `->stopPropagation() : void` | — |
