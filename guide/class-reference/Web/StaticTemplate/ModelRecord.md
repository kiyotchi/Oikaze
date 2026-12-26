# class Oikaze\Web\StaticTemplate\ModelRecord

Read-only row object returned by `createModelObject()` (M17)

```php
ModelRecord implements ArrayAccess
```

```php
namespace Oikaze\Web\StaticTemplate;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $attributes, array $keyColumns = …, array $relations = …, ?Oikaze\Db\Connection $connection = null)` | — |
| `->__get(string $name) : mixed` | — |
| `->__isset(string $name) : bool` | — |
| `->__set(string $name, mixed $value) : void` | — |
| `->__unset(string $name) : void` | — |
| `->getAttributes() : array` | — |
| `->getKey() : mixed` | Primary key value (scalar for a single-column key, key => value map for composite keys) |
| `->offsetExists(mixed $offset) : bool` | — |
| `->offsetGet(mixed $offset) : mixed` | — |
| `->offsetSet(mixed $offset, mixed $value) : void` | — |
| `->offsetUnset(mixed $offset) : void` | — |
| `->toArray() : array` | — |
