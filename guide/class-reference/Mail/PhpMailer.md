# class Oikaze\Mail\PhpMailer

PHP mail() based mailer (M30). Subject and From are encoded for RFC 2047; text bodies are sent as 8-bit UTF-8

```php
PhpMailer implements MailerInterface
```

```php
namespace Oikaze\Mail;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$charset: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->send(Oikaze\Mail\Message $message) : bool` | mail() による実送信(M30) |
