# class Oikaze\View\ActiveForm

Yii2-style ActiveForm widget (M24)

```php
ActiveForm
```

```php
namespace Oikaze\View;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$action: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `ActiveForm::begin(string $action = '', array $options = …) : self` | <form> 開始タグ(CSRF+Ajax 属性付き)を出力する(M24) |
| `->closeTag() : string` | — |
| `ActiveForm::end() : string` | Closes the current form (returns closing tag + FormAjax script when ajax) |
| `->field(object $model, string $attribute) : Oikaze\View\ActiveField` | ラベル/入力/エラー表示を持つフィールド構築器を返す(M24) |
| `->openTag() : string` | Opening <form> tag + hidden CSRF field |
