# class Oikaze\Web\MiddlewarePipeline

PSR-15 middleware pipeline

```php
MiddlewarePipeline implements RequestHandlerInterface
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Di\Container $container = null, ?Psr\Http\Server\RequestHandlerInterface $terminalHandler = null)` | — |
| `->handle(Psr\Http\Message\ServerRequestInterface $request) : Psr\Http\Message\ResponseInterface` | — |
| `->handleFromIndex(int $index, Psr\Http\Message\ServerRequestInterface $request) : Psr\Http\Message\ResponseInterface` | — |
| `->pipe(Psr\Http\Server\MiddlewareInterface|callable|array|string $middleware) : self` | — |
