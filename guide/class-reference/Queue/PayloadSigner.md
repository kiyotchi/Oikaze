# class Oikaze\Queue\PayloadSigner

HMAC-signed queue payloads (監査修正)。

```php
PayloadSigner
```

```php
namespace Oikaze\Queue;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const PREFIX` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `PayloadSigner::sign(string $payload, ?string $key) : string` | Wraps $payload with an HMAC when $key is a non-empty string |
| `PayloadSigner::verify(string $payload, ?string $key) : ?string` | Verifies a possibly-signed payload |
