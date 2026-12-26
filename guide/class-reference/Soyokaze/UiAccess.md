# class Oikaze\Soyokaze\UiAccess

Soyokaze UI（/soyokaze）へのアクセス制御。

```php
UiAccess implements MiddlewareInterface
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$debugKey: string` |  |
| `$envKey: string` |  |
| `$pathPrefix: string` | 対象パス。Soyokaze UI 以外のルートには触れない(M81: パススコープ化) |
| `$user: ?Oikaze\Auth\User` | optional user component (fallback: request attribute "user" set by SessionMiddleware) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $envKey = 'OIKAZE_ENABLE_UI', string $debugKey = 'OIKAZE_DEBUG', string $pathPrefix = '/soyokaze')` | — |
| `UiAccess::enabled() : bool` | 両条件（env + debug）が「本当に true」の場合のみ有効（監査修正: 部分一致廃止）。 |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
