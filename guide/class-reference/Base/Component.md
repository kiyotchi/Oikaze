# abstract class Oikaze\Base\Component

Base class for framework components

```php
Component
```

```php
namespace Oikaze\Base;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__call(string $name, array $arguments) : mixed` | Delegates unknown method calls to attached behaviors |
| `->__get(string $name) : mixed` | — |
| `->__isset(string $name) : bool` | — |
| `->__set(string $name, mixed $value) : void` | 仮想属性(getXxx()/setXxx() 対応)を扱う |
| `->attachBehavior(string $name, Oikaze\Base\Behavior|array|string $behavior) : self` | Behavior を追加しメソッド/イベントフックを共有する(M22) |
| `->behaviors() : array` | Declares behaviors to attach lazily: `name => Behavior\|class-string\|config array` (a plain list is also accepted; the name is derived from the behavior class) |
| `->configure(array $properties) : self` | Configures the component with an array of properties |
| `->detachAllBehaviors() : self` | — |
| `->detachBehavior(string $name) : self` | — |
| `->ensureBehaviors() : array` | Attaches behaviors declared in behaviors() (once) and returns all attached behaviors |
| `->get(string $name) : mixed` | Returns the value of a component property (via `getXxx()`, the property itself, or an attached behavior) |
| `->getBehavior(string $name) : ?Oikaze\Base\Behavior` | — |
| `->hasBehavior(string $name) : bool` | — |
| `->off(string $name, ?callable $handler = null) : self` | Detaches an event handler (or all handlers of the event when `$handler` is null) |
| `->on(string $name, callable $handler) : self` | イベントリスナを登録する(M22) |
| `->set(string $name, mixed $value) : self` | Sets the value of a component property (via `setXxx()`, public property, event `on ...`, behavior `as ...` or an attached behavior) |
| `->trigger(Oikaze\Events\Event $event) : self` | イベントを発火する(リスナへ優先順に通知) |
