# class Oikaze\Events\ExceptionEvent

Application event dispatched when an uncaught throwable occurs (M22). A listener may set `$response` to override the ErrorHandler output

```php
ExceptionEvent
```

```php
namespace Oikaze\Events;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$exception: Throwable` |  |
| `$request: Psr\Http\Message\ServerRequestInterface` |  |
| `$response: ?Psr\Http\Message\ResponseInterface` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Throwable $exception, Psr\Http\Message\ServerRequestInterface $request, ?Psr\Http\Message\ResponseInterface $response = null)` | — |
