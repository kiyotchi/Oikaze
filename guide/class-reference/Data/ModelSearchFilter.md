# class Oikaze\Data\ModelSearchFilter

Applies SearchModel attribute values to an ActiveQuery, mapping schema column types to filter conditions (the runtime half of the SearchModel)

```php
ModelSearchFilter
```

```php
namespace Oikaze\Data;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->apply(Oikaze\Db\ActiveQuery $query, Oikaze\Db\ActiveRecord $model) : Oikaze\Db\ActiveQuery` | — |
| `ModelSearchFilter::rangeValue(Oikaze\Db\ActiveRecord $model, string $property) : mixed` | Range property ({attr}_from/{attr}_to) declared on the search model. Also used by GridView to render the range filter inputs |
