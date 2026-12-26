# class Oikaze\Web\Html

HTML generation helpers. All values taken from user input must pass through {@see Html::encode()}; raw output requires explicit care

```php
Html
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Html::a(string $text, string $url, array $attributes = …) : string` | リンク生成(配列 URL は Url ヘルパー経由・javascript:/data: は # )(M66) |
| `Html::attributes(array $attributes) : string` | Builds an attribute string: leading space included when non-empty |
| `Html::beginTag(string $name, array $attributes = …) : string` | — |
| `Html::button(string $label, array $attributes = …) : string` | — |
| `Html::csrfField(string $token) : string` | CSRF トークン用の hidden input を返す |
| `Html::encode(Stringable|string|int|float|null $value) : string` | HTML エンティティにエンコード(double_encode 制御可)(M66) |
| `Html::endTag(string $name) : string` | — |
| `Html::firstError(object $model, string $attribute) : string` | 属性の最初のバリデーションエラーを表示(data-error ノード) |
| `Html::input(string $type, string $name, ?string $value = null, array $attributes = …) : string` | <input> タグの生成(Web\Html は属性配列版 / Helpers\Html はタイプ指定版)(M66) |
| `Html::label(string $text, ?string $for = null, array $attributes = …) : string` | — |
| `Html::safeUrl(string $url) : string` | javascript:/vbscript:/data: を無効化する(M66) |
| `Html::select(string $name, array $items, array $selected = …, array $attributes = …) : string` | — |
| `Html::tag(string $name, string $content = '', array $attributes = …) : string` | 任意タグを生成(void 要素は自己完結)(M66) |
| `Html::textarea(string $name, ?string $value = null, array $attributes = …) : string` | — |
