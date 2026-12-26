# class Oikaze\Ai\NeuronDriver

NeuronAI-backed driver. The agent/provider is built from the AiComponent configuration; apps may subclass Agent instead and pass it through the container (`AiComponent::driver('app\\ai\\MyAgent')` when it extends Agent)

```php
NeuronDriver implements AiDriver
```

```php
namespace Oikaze\Ai;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$agent: ?NeuronAI\Agent\Agent` |  |
| `$apiKey: string` |  |
| `$model: string` |  |
| `$provider: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?NeuronAI\Agent\Agent $agent = null, string $provider = 'anthropic', string $apiKey = '', string $model = 'claude-sonnet-5-5')` | — |
| `->agent() : NeuronAI\Agent\Agent` | Builds the NeuronAI agent lazily (only when actually used) |
| `->complete(array $messages) : string` | — |
| `->stream(array $messages) : Generator` | — |
