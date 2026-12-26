# class Oikaze\Web\SecurityHeadersMiddleware

Adds security headers to every response (M29); existing headers are kept

```php
SecurityHeadersMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$headers: array` | header => value; null values are skipped (use to disable defaults) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $headers = …)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
