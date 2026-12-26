# class Oikaze\View\Pjax

Minimal PJAX helpers (M24): request detection + container markup

```php
Pjax
```

```php
namespace Oikaze\View;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Pjax::begin(string $id, array $options = …) : string` | X-PJAX リクエスト時、レイアウトなしで部分描画する(M24) |
| `Pjax::end() : string` | — |
| `Pjax::isPjax(Psr\Http\Message\ServerRequestInterface $request) : bool` | — |
| `Pjax::render(string $id, string $content, array $options = …) : string` | Wraps rendered content in a PJAX container |
