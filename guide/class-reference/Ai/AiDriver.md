# interface Oikaze\Ai\AiDriver

The pluggable LLM backend: 'neuron' (NeuronAI) or any AiDriver class

```php
AiDriver
```

```php
namespace Oikaze\Ai;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->complete(array $messages) : string` | Blocking completion |
| `->stream(array $messages) : Generator` | Streaming completion: yields text chunks |
