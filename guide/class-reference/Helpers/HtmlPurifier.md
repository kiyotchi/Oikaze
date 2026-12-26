# class Oikaze\Helpers\HtmlPurifier

HtmlPurifier (M68), Yii2 `yii\helpers\HtmlPurifier` style

```php
HtmlPurifier extends BaseHtmlPurifier
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `HtmlPurifier::process(?string $content, array $config = …) : string` | ユーザー HTML をサニタイズ(既定は安全な要素のみ許可)(M68) |
| `HtmlPurifier::setDefaults(?array $options) : void` | 全 purify 呼び出しの既定オプションを設定(null で解除)(M68) |
