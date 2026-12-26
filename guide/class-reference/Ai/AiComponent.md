# class Oikaze\Ai\AiComponent

AI integration component: driver selection, prompt helpers and the safe DB context tool. Apps use it via the DI container

```php
AiComponent
```

```php
namespace Oikaze\Ai;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$apiKey: string` |  |
| `$dbTool: ?Oikaze\Ai\DbQueryTool` |  |
| `$driver: string` |  |
| `$model: string` |  |
| `$provider: string` |  |
| `$resolvedDriver: ?Oikaze\Ai\AiDriver` |  |
| `$systemPrompt: ?string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Di\Container $container = null, string $driver = 'echo', string $provider = 'anthropic', string $model = 'claude-sonnet-5-5', string $apiKey = '', ?Oikaze\Ai\DbQueryTool $dbTool = null, ?string $systemPrompt = null)` | — |
| `->chat(array|string $input, array $history = …) : string` | Blocking chat: string input → [user message] |
| `->resolve() : Oikaze\Ai\AiDriver` | — |
| `->streamChat(array|string $input, array $history = …) : Generator` | Streaming chat: yields text chunks |
