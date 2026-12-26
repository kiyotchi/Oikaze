# class Oikaze\Web\CsrfMiddleware

Double-submit CSRF protection backed by the session. GET requests receive the token via the `csrf_token` request attribute; unsafe methods must present it (body field or header) or get 403

```php
CsrfMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$except: array` |  |
| `$headerName: string` |  |
| `$sessionKey: string` |  |
| `$tokenName: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $tokenName = '_csrf', string $headerName = 'X-CSRF-Token', string $sessionKey = '__csrf', array $except = …)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
