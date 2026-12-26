# class Oikaze\Web\ErrorHandler

Converts uncaught exceptions into responses: HTML error pages (debug shows a trace) or RFC 9457 Problem Details for JSON clients

```php
ErrorHandler
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(bool $debug = false, Psr\Log\LoggerInterface $logger = …)` | — |
| `->render(Throwable $e, Psr\Http\Message\ServerRequestInterface $request) : Psr\Http\Message\ResponseInterface` | — |
| `ErrorHandler::statusFor(Throwable $e) : array` | — |
| `ErrorHandler::statusTitle(int $status) : string` | — |
| `ErrorHandler::wantsJson(Psr\Http\Message\ServerRequestInterface $request) : bool` | — |
