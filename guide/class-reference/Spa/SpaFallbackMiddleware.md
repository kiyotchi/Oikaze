# class Oikaze\Spa\SpaFallbackMiddleware

Deep-link fallback: answers unmatched GET (HTML) requests with the SPA shell (M32). Existing MVC routes, static templates and APIs always win — only a NotFoundException from downstream is converted:

```php
SpaFallbackMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Spa;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$allowHead: bool` |  |
| `$spa: Oikaze\Spa\Spa` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Spa\Spa $spa, bool $allowHead = true)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
