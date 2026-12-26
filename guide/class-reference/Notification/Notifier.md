# class Oikaze\Notification\Notifier

Dispatches notifications across channels (M45):

```php
Notifier
```

```php
namespace Oikaze\Notification;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const TABLE` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$logger: ?Psr\Log\LoggerInterface` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Db\Connection $connection = null, Oikaze\Mail\MailerInterface $mailer = …, ?Oikaze\Queue\QueueDriverInterface $queue = null, ?Psr\Log\LoggerInterface $logger = null)` | — |
| `->ensureSchema() : void` | Creates the `notification` table when missing |
| `->markAllRead(object $notifiable) : int` | 全未読を既読化する(M45) |
| `->markRead(object $notifiable, string|int $notificationId) : bool` | 通知を既読化する(M45) |
| `->notifications(object $notifiable, ?array $types = null, ?bool $read = null) : array` | 通知一覧を取得(既読/未読/type フィルタ) |
| `Notifier::resolveNotifiable(string $type, string|int $id) : ?object` | Rebuilds a notifiable from a descriptor (AR classes are auto-resolved) |
| `->send(object $notifiable, Oikaze\Notification\NotificationInterface $notification) : void` | notifiable へ通知を経由送信する(M45) |
| `->sendQueued(object $notifiable, Oikaze\Notification\NotificationInterface $notification, string $queue = 'default') : int` | SendNotificationJob としてキューに投入する(M45) |
