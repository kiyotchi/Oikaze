# class Oikaze\Behaviors\TimestampBehavior

Sets created_at / updated_at automatically on insert and update (M22)

```php
TimestampBehavior extends Behavior
```

```php
namespace Oikaze\Behaviors;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$createdAtAttribute: ?string` |  |
| `$format: string` |  |
| `$updatedAtAttribute: ?string` |  |
| `$value: mixed` | Fixed value (string / DateTimeInterface / int timestamp) or a callable receiving the event and returning one of those; null = current time |
## メソッド

| メソッド | 概要 |
|---|---|

| `->beforeInsert(Oikaze\Events\Event $event) : void` | — |
| `->beforeUpdate(Oikaze\Events\Event $event) : void` | — |
| `->events() : array` | — |
