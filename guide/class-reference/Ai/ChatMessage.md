# class Oikaze\Ai\ChatMessage

One chat message (role: system|user|assistant)

```php
ChatMessage
```

```php
namespace Oikaze\Ai;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$content: string` |  |
| `$role: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $role, string $content)` | — |
| `ChatMessage::assistant(string $content) : self` | — |
| `ChatMessage::fromArray(array $data) : self` | — |
| `ChatMessage::system(string $content) : self` | — |
| `ChatMessage::user(string $content) : self` | — |
