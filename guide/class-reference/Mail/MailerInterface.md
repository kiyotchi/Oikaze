# interface Oikaze\Mail\MailerInterface

Mailing contract (M30)

```php
MailerInterface
```

```php
namespace Oikaze\Mail;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->send(Oikaze\Mail\Message $message) : bool` | 送信処理(LogMailer はログ記録・PhpMailer は mail()・SymfonyMailer は本番用) |
