# class Oikaze\Events\RequestEvent

Application event dispatched before the middleware pipeline runs (M22). Listeners may replace `$request` with a new PSR-7 instance

```php
RequestEvent
```

```php
namespace Oikaze\Events;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$request: Psr\Http\Message\ServerRequestInterface` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Http\Message\ServerRequestInterface $request)` | — |
