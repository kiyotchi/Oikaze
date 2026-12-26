# class Oikaze\Ai\AiController

Ready-made chat endpoint (route id `ai`):

```php
AiController extends Controller
```

```php
namespace Oikaze\Ai;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $id, Oikaze\Web\Application $app)` | — |
| `->actionChat(?Psr\Http\Message\ServerRequestInterface $request = null) : Psr\Http\Message\ResponseInterface` | — |
| `AiController::parseChatRequest(Psr\Http\Message\ServerRequestInterface $request) : array` | — |
| `AiController::sseResponse(iterable $chunks) : Psr\Http\Message\ResponseInterface` | — |
