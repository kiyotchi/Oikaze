# class Oikaze\Web\TwoFactorMiddleware

The second step of TOTP 2FA login (M30). Users whose identity carries a non-empty `two_factor_secret` must pass the code check once per session:

```php
TwoFactorMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const SESSION_KEY` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$attributeName: string` |  |
| `$verifyRoute: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $verifyRoute = '/auth/verify-2fa', string $attributeName = 'user')` | — |
| `TwoFactorMiddleware::markVerified(Oikaze\Web\Session\SessionStoreInterface $session, string|int $identityId) : void` | Marks the current identity as 2FA-verified for this session |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
