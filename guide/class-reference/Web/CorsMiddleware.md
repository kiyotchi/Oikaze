# class Oikaze\Web\CorsMiddleware

CORS middleware (M29): allows origins/methods/headers, answers preflight `OPTIONS` requests (detected by the Access-Control-Request-Method header)

```php
CorsMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$allowCredentials: bool` |  |
| `$allowedHeaders: array` |  |
| `$allowedMethods: array` |  |
| `$allowedOrigins: array` |  |
| `$except: array` |  |
| `$exposedHeaders: array` |  |
| `$maxAge: int` | preflight cache in seconds; 0 = no Access-Control-Max-Age header |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
