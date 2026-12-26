# interface Oikaze\Notification\NotificationInterface

A notification channels a fact to a notifiable through its `via()` list. (M45)

```php
NotificationInterface
```

```php
namespace Oikaze\Notification;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->notificationType() : string` | Stable type name recorded in the database row (default: class name) |
| `->toDatabase(object $notifiable) : array` | database チャンネルに保存する配列を返す |
| `->toMail(object $notifiable) : Oikaze\Mail\Message` | mail チャンネル用の Message を組み立てる |
| `->via() : array` | 使用チャンネル(mail/database)を返す(M45) |
