# class Oikaze\Helpers\Markdown

Markdown (M68), Yii2 `yii\helpers\Markdown` style: cebe/markdown wrapper

```php
Markdown extends BaseMarkdown
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Markdown::process(string $markdown, string $flavour = 'gfm') : string` | Markdown を HTML に変換(cebe/flavour: gfm/extra/markdown)(M68) |
| `Markdown::processParagraph(string $markdown, string $flavour = 'gfm') : string` | 単行 Markdown をインライン HTML に変換(M68) |
| `Markdown::supports(string $flavour) : bool` | Returns whether the given flavour is supported |
