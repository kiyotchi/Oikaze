# class Oikaze\Mail\Message

Value object for outgoing mail (M30). Fluent builder:

```php
Message
```

```php
namespace Oikaze\Mail;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$attachments: array` |  |
| `$bcc: array` |  |
| `$cc: array` |  |
| `$from: array` |  |
| `$headers: array` |  |
| `$html: ?string` |  |
| `$subject: ?string` |  |
| `$text: ?string` |  |
| `$to: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?string $to = null, ?string $subject = null, ?string $text = null, array $headers = …)` | — |
| `->attach(string $path, ?string $displayName = null, string $contentType = 'application/octet-stream') : self` | ファイルを添付する(M30) |
| `->attachData(string $content, string $name, string $contentType = 'application/octet-stream') : self` | — |
| `->bcc(string $addresses) : self` | — |
| `->cc(string $addresses) : self` | — |
| `->from(string $addresses) : self` | — |
| `->header(string $name, string $value) : self` | — |
| `->html(string $body) : self` | HTML 本文を設定する(M30) |
| `->subject(string $subject) : self` | — |
| `->text(string $body) : self` | 平文の本文を設定する(M30) |
| `->to(string $addresses) : self` | — |
