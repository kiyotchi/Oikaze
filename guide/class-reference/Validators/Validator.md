# abstract class Oikaze\Validators\Validator

Base class for validators. One instance per rules() entry; may validate several attributes

```php
Validator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$attributes: array` |  |
| `$host: ?object` |  |
| `$name: string` |  |
| `$on: ?array` |  |
| `$skipEmpty: bool` |  |
| `$when: mixed` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name, array $attributes = …, array $options = …, ?array $on = null, ?object $host = null)` | — |
| `->appliesTo(string $scenario) : bool` | — |
| `->attributes() : array` | — |
| `->clientAttributes() : array` | HTML5 属性(required/maxlength など)を取得(M26) |
| `->isEmpty() : bool` | — |
| `->onlyAttributes(array $attributeNames) : ?self` | Restrict to a subset of attributes (used when validating specific names). Returns null when none of this validator's attributes are requested |
| `->validate(Oikaze\Validators\ValidatesModel $model) : void` | モデルの対象属性を検証(失敗は errors へ追加) |
