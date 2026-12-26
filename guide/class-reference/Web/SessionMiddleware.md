# class Oikaze\Web\SessionMiddleware

Starts the session and wires it (and `user`) as request attributes. Identity restore (incl. auto-login) happens here too

```php
SessionMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Web\Application $app)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
