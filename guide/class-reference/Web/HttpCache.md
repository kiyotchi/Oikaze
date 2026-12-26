# class Oikaze\Web\HttpCache

HTTP caching helpers (M29): ETag / Last-Modified generation and 304 short-circuits driven by If-None-Match / If-Modified-Since

```php
HttpCache
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `HttpCache::etag(string $data) : string` | 本文から強い ETag(quote 付き)を生成する(M29) |
| `HttpCache::notModified(Psr\Http\Message\ServerRequestInterface $request, ?string $etag = null, ?DateTimeInterface $lastModified = null) : bool` | If-None-Match / If-Modified-Since で 304 可能か判定する(M29) |
| `HttpCache::notModifiedResponse() : Psr\Http\Message\ResponseInterface` | The 304 response proper (empty body, no entity headers) |
| `HttpCache::shortCircuit(Psr\Http\Message\ServerRequestInterface $request, ?string $etag = null, ?DateTimeInterface $lastModified = null) : ?Psr\Http\Message\ResponseInterface` | 304 short-circuit that also handles the Last-Modified header: combine with `notModified()` at the start of an action |
| `HttpCache::withValidators(Psr\Http\Message\ResponseInterface $response, ?string $etag = null, ?DateTimeInterface $lastModified = null) : Psr\Http\Message\ResponseInterface` | ETag / Last-Modified ヘッダをレスポンスに付与する(M29) |
