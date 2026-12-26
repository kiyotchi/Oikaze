# class Oikaze\Web\AjaxValidation

Yii2 `enableAjaxValidation` equivalent (M16)

```php
AjaxValidation
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `AjaxValidation::errorsJson(Oikaze\Validators\ValidatesModel $model, ?array $attributes = null) : string` | Yii2 ActiveForm::validate equivalent JSON string |
| `AjaxValidation::requested(Psr\Http\Message\ServerRequestInterface $request) : bool` | — |
| `AjaxValidation::validateRequest(Psr\Http\Message\ServerRequestInterface $request, Oikaze\Validators\ValidatesModel $model, ?array $attributes = null) : string` | Loads the model from the request (GET params merged with the parsed body) and validates the given attributes |
