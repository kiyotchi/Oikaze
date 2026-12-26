# class Oikaze\Web\RateLimiterMiddleware

Fixed-window rate limiter (M29). Counters live in a M19 Cache; without one a per-process store is used (fine for tests, per-worker in production)

```php
RateLimiterMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const FALLBACK_STORE_KEY` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$bucket: string` | bucket name (separate limits per area, e.g. 'login') |
| `$cache: ?Oikaze\Cache\Cache` |  |
| `$except: array` |  |
| `$fallback: array` |  |
| `$identity: string` |  |
| `$limit: int` | requests allowed per window |
| `$windowSeconds: int` | window length in seconds |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->countFor(string $identityId) : int` | Number of recorded requests for a bucket key (helper for tests/monitoring) |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
