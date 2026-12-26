# class Oikaze\Mail\LogMailer

PSR-3 backed mailer (M30): mail bodies go to the log (default file logger / StreamTarget) instead of the network. The default Oikaze mailer — works in tests and never loses messages:

```php
LogMailer implements MailerInterface
```

```php
namespace Oikaze\Mail;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$logger: ?Psr\Log\LoggerInterface` |  |
| `$sentMessages: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Psr\Log\LoggerInterface $logger = null)` | — |
| `->send(Oikaze\Mail\Message $message) : bool` | 記録のみ(テスト/開発用) |
