# class Oikaze\Auth\Totp

RFC 6238 TOTP (M30). Base32 secrets, ±$window step tolerance (default ±1), SHA-1, 30-second steps — the authenticator-app standard

```php
Totp
```

```php
namespace Oikaze\Auth;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const B32` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$digest: string` |  |
| `$digits: int` |  |
| `$stepSeconds: int` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(int $digits = 6, int $stepSeconds = 30, string $digest = 'sha1')` | — |
| `->code(string $base32Secret, ?DateTimeInterface $at = null) : string` | 指定時刻の TOTP コードを生成する(M30) |
| `Totp::decodeBase32(string $input) : string` | base32 (RFC 4648, no padding) → raw bytes |
| `Totp::encodeBase32(string $bytes) : string` | raw bytes → base32 (used when reading binary secrets); null when empty |
| `->generateSecret(int $length = 32) : string` | base32 のランダムシークレットを生成する(M30) |
| `Totp::hotp(string $binarySecret, int $counter, int $digits = 6, string $digest = 'sha1') : string` | HOTP (RFC 4226) truncation for a counter (64-bit big-endian) |
| `Totp::otpauthUri(string $issuer, string $account, string $base32Secret, int $digits = 6, int $stepSeconds = 30) : string` | QR 用の otpauth:// URI を生成する(M30) |
| `->verify(string $base32Secret, string|int $code, ?DateTimeInterface $at = null, int $window = 1) : bool` | 入力コードを検証(±1 ウィンドウ許容)(M30) |
| `->verifyIdentity(Oikaze\Db\ActiveRecord $identity, string|int $code, ?DateTimeInterface $at = null) : bool` | two_factor_secret 属性を検証する(M30) |
