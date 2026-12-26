# trait Oikaze\Base\ValidatableTrait

Shared validation behaviour for ActiveRecord and FormModel: rules parsing, scenario handling and error collection. The class using this trait must provide rules() and attribute labels

```php
ValidatableTrait
```

```php
namespace Oikaze\Base;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$scenario: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->addError(string $attribute, string $message) : void` | — |
| `->attributeLabels() : array` | — |
| `->buildValidators() : array` | Instantiates the validators for the current rule configuration |
| `->clearErrors(?array $attributeNames = null) : void` | — |
| `->clientAttributes(string $attribute) : array` | HTML5 client-side validation attributes for an attribute (M26): merged from the rules of the current scenario, e.g. `['required' => true, 'maxlength' => 100]`. ActiveForm inputs use this automatically; attributes with a `when` condition are excluded |
| `->getAttribute(string $attribute) : mixed` | Returns the value of an attribute; the host class defines raw access ({@see getAttribute()}) |
| `->getAttributeLabel(string $attribute) : string` | — |
| `->getAttributeValue(string $attribute) : mixed` | — |
| `->getErrorMessages(bool $showAll = false) : array` | — |
| `->getErrors() : array` | — |
| `->getFirstErrors() : array` | — |
| `->hasErrors() : bool` | — |
| `->rules() : array` | — |
| `->safeAttributes(?string $scenario = null) : array` | Attribute names that are safe for mass assignment (appear in any rule other than an 'unsafe' one) |
| `->setAttribute(string $attribute, mixed $value) : void` | — |
| `->setAttributes(array $values) : void` | — |
| `->validate(?array $attributeNames = null) : bool` | — |
