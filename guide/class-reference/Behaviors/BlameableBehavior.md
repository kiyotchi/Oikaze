# class Oikaze\Behaviors\BlameableBehavior

Sets created_by / updated_by to the current authenticated user id (M22)

```php
BlameableBehavior extends Behavior
```

```php
namespace Oikaze\Behaviors;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$createdByAttribute: string` |  |
| `$updatedByAttribute: string` |  |
| `$user: ?Oikaze\Auth\User` |  |
| `$value: mixed` | fixed user id or callable(Event): mixed; takes precedence over $user |
## メソッド

| メソッド | 概要 |
|---|---|

| `->beforeInsert(Oikaze\Events\Event $event) : void` | — |
| `->beforeUpdate(Oikaze\Events\Event $event) : void` | — |
| `->events() : array` | — |
