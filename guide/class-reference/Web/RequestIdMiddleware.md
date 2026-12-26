# class Oikaze\Web\RequestIdMiddleware

Assigns (or forwards) a X-Request-Id for correlation in logs

```php
RequestIdMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `RequestIdMiddleware::generate() : string` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
