# class Oikaze\Web\MaintenanceModeMiddleware

Maintenance mode (M44): when the down-file written by `bin/oikaze down` exists, every request is answered with 503 (Retry-After + message)

```php
MaintenanceModeMiddleware implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const DOWN_FILE_FORMAT` |  |
| `const SECRET_COOKIE` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$downFile: string` |  |
| `$message: ?string` |  |
| `$retryAfter: int` |  |
| `$secret: ?string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $downFile = 'runtime/down', ?string $secret = null, int $retryAfter = 60, ?string $message = null)` | — |
| `->downPayload() : ?array` | Active down-file contents (null when up): `{message, retry, down_at}` |
| `->isDown() : bool` | メンテナンスモード中かどうか |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | maintenance ファイルがある間、全リクエストに 503 を返す(M44) |
| `MaintenanceModeMiddleware::setDown(string $downFile, ?string $message, int $retryAfter) : void` | メンテナンスモードに入る(down ファイル生成) |
| `MaintenanceModeMiddleware::setUp(string $downFile) : bool` | メンテナンスモードを解除(down ファイル削除) |
