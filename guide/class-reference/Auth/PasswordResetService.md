# class Oikaze\Auth\PasswordResetService

Password reset flow (M30): request → single-use expiring token by mail → confirm. Tokens are stored hashed (sha256) in the `password_reset_token` table; the plain token only lives in the reset URL

```php
PasswordResetService
```

```php
namespace Oikaze\Auth;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const TABLE` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$ttlSeconds: int` | token lifetime in seconds |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $db, Oikaze\Mail\MailerInterface $mailer = …, ?string $identityClass = null)` | — |
| `->confirm(string $token, string $newPassword) : bool` | トークン検証とパスワード更新(単回使用・auth_key 再生成)(M30) |
| `->ensureTable() : void` | — |
| `PasswordResetService::hashToken(string $token) : string` | — |
| `->prune(int $keepDays = 7) : int` | Housekeeping: removes used and expired tokens older than $keepDays |
| `PasswordResetService::randomToken() : string` | — |
| `->request(string $email, Closure $linkTemplate) : ?string` | リセットトークンを発行してメール送信(平文は URL のみ・存储は sha256)(M30) |
| `->sentMessages() : array` | — |
