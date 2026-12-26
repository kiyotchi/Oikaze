# class Oikaze\Web\ApiVersion

API versioning helper (M29). Resolution order: 1. `Accept-Version: vN` header 2. structured `Accept` media range: `application/vnd.oikaze.vN+json` 3. `?version=vN` query parameter 4. $default

```php
ApiVersion
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const MEDIA_RANGE_PATTERN` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `ApiVersion::candidate(Psr\Http\Message\ServerRequestInterface $request) : ?string` | The best-effort version hint of the request (null when absent) |
| `ApiVersion::resolve(Psr\Http\Message\ServerRequestInterface $request, array $supported = …, string $default = 'v1') : string` | — |
