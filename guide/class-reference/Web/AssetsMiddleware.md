# class Oikaze\Web\AssetsMiddleware

Serves published asset files ({@see \Oikaze\Assets\AssetManager}) from the runtime directory for a given URL prefix

```php
AssetsMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $basePath, string $urlPrefix = '/assets/')` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
