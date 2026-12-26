# interface Oikaze\Validators\ValidatesModel

What a model must expose for validators: attribute access and error collection. Both FormModel and ActiveRecord satisfy this through ValidatableTrait

```php
ValidatesModel
```

```php
namespace Oikaze\Validators;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->addError(string $attribute, string $message) : void` | — |
| `->getAttributeLabel(string $attribute) : string` | — |
| `->getAttributeValue(string $attribute) : mixed` | — |
| `->getErrors() : array` | — |
| `->load(array $data, ?string $formName = null) : bool` | — |
| `->validate(?array $attributeNames = null) : bool` | — |
