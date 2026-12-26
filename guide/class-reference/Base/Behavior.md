# abstract class Oikaze\Base\Behavior

Base class for component behaviors (M22, Yii2-style)

```php
Behavior extends Component
```

```php
namespace Oikaze\Base;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$owner: ?Oikaze\Base\Component` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->attach(Oikaze\Base\Component $owner) : void` | — |
| `->canGetProperty(string $name) : bool` | — |
| `->canSetProperty(string $name) : bool` | — |
| `->detach() : void` | — |
| `->events() : array` | Event handlers to attach to the owner: `event name => method name (on this behavior) \| callable` |
| `->hasMethod(string $name) : bool` | — |
