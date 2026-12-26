# class Oikaze\Events\ResponseEvent

Application event dispatched after the response has been produced (M22). Listeners may replace `$response` with a new PSR-7 instance

```php
ResponseEvent
```

```php
namespace Oikaze\Events;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$request: Psr\Http\Message\ServerRequestInterface` |  |
| `$response: Psr\Http\Message\ResponseInterface` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Message\ResponseInterface $response)` | — |
