# class Oikaze\Testing\FakeMailer

Recording mailer fake (M41): nothing leaves the process, every message is inspectable

```php
FakeMailer implements MailerInterface
```

```php
namespace Oikaze\Testing;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$sentMessages: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->assertBodyContains(string $needle) : void` | — |
| `->assertNothingSent() : void` | — |
| `->assertSentTo(string $email, int $count = 1, ?callable $filter = null) : void` | — |
| `->assertSubjectContains(string $needle) : void` | — |
| `->messagesTo(string $email) : array` | — |
| `->send(Oikaze\Mail\Message $message) : bool` | — |
