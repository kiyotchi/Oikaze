# class Oikaze\Storage\StorageMiddleware

Serves the public subtree of the storage root (`/storage/*` → `storage/public/*`), matching AssetsMiddleware's traversal guards (M46)

```php
StorageMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Storage;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $baseDir, string $urlPrefix = '/storage/')` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | — |
