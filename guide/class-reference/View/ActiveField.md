# class Oikaze\View\ActiveField

Field builder returned by {@see ActiveForm::field()} (M24)

```php
ActiveField implements Stringable
```

```php
namespace Oikaze\View;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\View\ActiveForm $form, object $model, string $attribute)` | — |
| `->__toString() : string` | — |
| `->checkbox(array $options = …) : self` | — |
| `->dropDownList(array $items, array $options = …) : self` | — |
| `->error(array $options = …) : self` | Customises the error element options (the node itself is rendered via Html::firstError with data-error="<attribute>") |
| `->hint(string $text, array $options = …) : self` | — |
| `->label(?string $text = null, array $options = …) : self` | — |
| `->passwordInput(array $options = …) : self` | — |
| `->render() : string` | — |
| `->textInput(array $options = …) : self` | — |
| `->textarea(array $options = …) : self` | — |
