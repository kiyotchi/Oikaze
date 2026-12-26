# class Oikaze\Ai\ChatWidget

Tailwind-styled chat widget that streams from POST /ai/chat (SSE). Rendered as raw HTML into a view: `<?= \Oikaze\Ai\ChatWidget::render() ?>`

```php
ChatWidget
```

```php
namespace Oikaze\Ai;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `ChatWidget::render(array $options = …) : string` | endpoint (default /ai/chat), title, placeholder |
