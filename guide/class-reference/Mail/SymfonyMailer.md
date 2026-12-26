# class Oikaze\Mail\SymfonyMailer

Symfony Mailer backed mailer (M54): full SMTP/Sendmail and commercial transport support (SES, Postmark, Mailgun, Brevo, ...) plus MIME attachments and multipart/alternative, behind the framework contract {@see MailerInterface}:

```php
SymfonyMailer implements MailerInterface
```

```php
namespace Oikaze\Mail;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$logger: ?Psr\Log\LoggerInterface` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $dsn = 'null://null', ?Psr\Log\LoggerInterface $logger = null)` | — |
| `->send(Oikaze\Mail\Message $message) : bool` | Symfony Mailer で実送信(DSN 設定・失敗は false+error ログ)(M54) |
| `SymfonyMailer::toSymfonyEmail(Oikaze\Mail\Message $message) : Symfony\Component\Mime\Email` | Message を Symfony Email へ変換(multipart/alternative・添付対応)(M54) |
