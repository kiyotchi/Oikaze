# abstract class Oikaze\Notification\Notification

Default helpers shared by notification classes (M45)

```php
Notification implements NotificationInterface
```

```php
namespace Oikaze\Notification;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Notification::buildMail(object $notifiable, string $subject, string $text) : Oikaze\Mail\Message` | Convenience mail building for identity-like notifiables |
| `->notificationType() : string` | Stable type recorded in the database row: the notification's class name |
| `Notification::recipient(object $notifiable) : ?string` | Resolves the mail recipient of a notifiable: `email` attribute/property on an identity-like object. Returns null when not addressable |
| `->toDatabase(object $notifiable) : array` | Persisted payload; only called when 'database' is in via(). Mail-only notifications default to an empty payload |
| `->via() : array` | — |
