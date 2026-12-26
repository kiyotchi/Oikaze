# class Oikaze\Web\BearerTokenMiddleware

Bearer-token API authentication: `Authorization: Bearer {token}` is matched against `IdentityInterface::findIdentityByToken()`. Requires `bearerIdentityClass` (registered through the DI container)

```php
BearerTokenMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$except: array` |  |
| `$headerName: string` |  |
| `$identityClass: string` |  |
| `$prefix: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $identityClass = '', string $headerName = 'Authorization', string $prefix = 'Bearer', array $except = …)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
