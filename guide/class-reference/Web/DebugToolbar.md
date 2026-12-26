# class Oikaze\Web\DebugToolbar

Debug footer toolbar (M42). Registerable only while debugging:

```php
DebugToolbar implements MiddlewareInterface
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const HEADER_PREFIX` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$cspNonce: ?string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Web\Application $app, ?string $cspNonce = null)` | — |
| `->process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler) : Psr\Http\Message\ResponseInterface` | debug 時、HTML にツールバー(SQL/route/メモリ)を注入、それ以外は X-Debug-* ヘッダ |
