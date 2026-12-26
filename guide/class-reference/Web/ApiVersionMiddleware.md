# class Oikaze\Web\ApiVersionMiddleware

Resolves the API version (M29) and exposes it as the `apiVersion` request attribute; unsupported explicit versions yield 406

```php
ApiVersionMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$default: string` |  |
| `$supported: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $supported = …, string $default = 'v1')` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
