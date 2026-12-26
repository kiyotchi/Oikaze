# class Oikaze\Data\Sort

One sort descriptor shared by grid views and REST endpoints

```php
Sort
```

```php
namespace Oikaze\Data;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$attributes: array` |  |
| `$param: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $attributes, ?string $param = null)` | — |
| `->directionOf(string $attribute) : ?string` | — |
| `Sort::fromQuery(array $query, array $attributes, ?string $defaultSort = null, array $baseParams = …, string $param = 'sort') : self` | — |
| `->indicator(string $attribute) : string` | Sort hint for a table header ('' \| ↑ \| ▼) |
| `->link(string $attribute, string $baseUrl = '') : string` | href that toggles the attribute: unsorted → asc, asc → desc, desc → removed |
| `->orders() : array` | — |
| `->toQueryOrders() : array` | orderBy() input for \Oikaze\Db\Query / ActiveQuery |
