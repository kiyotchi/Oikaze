# class Oikaze\Db\RelationLoader

Internal engine for eager loading (`ActiveQuery::with()`, M18) and junction-table relations (`ActiveQuery::viaTable()`)

```php
RelationLoader
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `RelationLoader::load(array $models, array $paths, ?Oikaze\Db\Connection $db = null) : void` | Eager-loads the given relation paths onto $models (all of the same class) |
| `RelationLoader::loadViaForParents(array $parents, Oikaze\Db\ActiveQuery $query) : array` | Loads a via-table relation for all parents |
