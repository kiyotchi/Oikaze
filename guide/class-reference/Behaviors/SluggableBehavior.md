# class Oikaze\Behaviors\SluggableBehavior

Generates a URL-friendly slug from a source attribute (M22)

```php
SluggableBehavior extends Behavior
```

```php
namespace Oikaze\Behaviors;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$attribute: string` | target attribute to receive the slug |
| `$ensureUnique: bool` | append -2, -3, ... when the slug already exists in the table |
| `$separator: string` |  |
| `$sourceAttribute: string` | source attribute to slugify |
## メソッド

| メソッド | 概要 |
|---|---|

| `->beforeInsert(Oikaze\Events\Event $event) : void` | — |
| `->beforeUpdate(Oikaze\Events\Event $event) : void` | — |
| `->events() : array` | — |
| `->slugify(string $value) : string` | — |
