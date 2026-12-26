# class Oikaze\Notification\SendNotificationJob

Queue worker job that dispatches a stored notification (M45):

```php
SendNotificationJob implements JobInterface
```

```php
namespace Oikaze\Notification;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$notifiableId: string|int|null` |  |
| `$notifiableType: string` |  |
| `$notification: Oikaze\Notification\NotificationInterface|string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $notifiableType = '', string|int|null $notifiableId = null, Oikaze\Notification\NotificationInterface|string $notification = '')` | — |
| `->handle(Oikaze\Di\Container $container) : void` | — |
