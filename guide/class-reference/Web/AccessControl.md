# class Oikaze\Web\AccessControl

PSR-15 access control middleware (M20, Yii2 AccessControl style)

```php
AccessControl implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$denyCallback: mixed` |  |
| `$except: array` |  |
| `$guestStatusCode: int` |  |
| `$loginUrl: ?string` |  |
| `$only: array` |  |
| `$rules: array` |  |
| `$urlResolver: ?Oikaze\Web\UrlResolver` | Route resolver used to derive the real action id (same logic dispatch uses) |
| `$user: mixed` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $rules = …, array $only = …, array $except = …, ?string $loginUrl = null, int $guestStatusCode = 403, mixed $denyCallback = null, mixed $user = null, ?Oikaze\Web\UrlResolver $urlResolver = null)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | コールバックの許可判定でパススルー/拒否を分ける(M20) |
