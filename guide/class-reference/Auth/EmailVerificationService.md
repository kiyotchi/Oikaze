# class Oikaze\Auth\EmailVerificationService

Email verification flow (M30): send a confirmation link, the verified column is stamped when the token is confirmed:

```php
EmailVerificationService
```

```php
namespace Oikaze\Auth;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const TABLE` |  |
| `const USERS_COLUMN` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$ttlSeconds: int` | token lifetime in seconds |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $db, Oikaze\Mail\MailerInterface $mailer = …, ?string $identityClass = null)` | — |
| `->confirm(string $token) : bool` | email_verified_at を記録する(M30) |
| `->ensureSchema(?Oikaze\Db\ActiveRecord $user = null) : void` | users.email_verified_at 列を追加(M30) |
| `->ensureTable() : void` | — |
| `->isVerified(Oikaze\Db\ActiveRecord $user) : bool` | Whether the user's email is verified (attribute-based duck check) |
| `->request(Oikaze\Db\ActiveRecord $user, Closure $linkTemplate) : ?string` | 確認トークンをメール送信する(M30) |
