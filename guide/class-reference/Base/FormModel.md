# abstract class Oikaze\Base\FormModel

Form model: attributes live in declared (typed) properties, values are mass-assigned from POST-like arrays, and rules() validate them

```php
FormModel extends Component implements ValidatesModel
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
| `->getAttributeLabel(string $attribute) : string` | — |
| `->getAttributeValue(string $attribute) : mixed` | — |
| `->getAttributes() : array` | — |
| `->getErrorMessages(bool $showAll = false) : array` | — |
| `->getErrors() : array` | — |
| `->getFirstErrors() : array` | — |
| `->hasErrors() : bool` | — |
| `->load(array $data, ?string $formName = null) : bool` | フォーム入力を型付きプロパティに読み込む |
| `->rules() : array` | — |
| `->safeAttributes(?string $scenario = null) : array` | Attribute names that are safe for mass assignment (appear in any rule other than an 'unsafe' one) |
| `->setAttribute(string $attribute, mixed $value) : void` | Public so that mutating validators (filter / trim / default) can modify attribute values of any ValidatableTrait host |
| `->setAttributes(array $values) : void` | — |
| `->validate(?array $attributeNames = null) : bool` | ルールに基づく検証(成功 true) |
