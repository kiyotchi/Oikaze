# class Oikaze\Soyokaze\Relations

FK → model resolution shared by the model / CRUD generators (M10)

```php
Relations
```

```php
namespace Oikaze\Soyokaze;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Relations::belongsToMethod(string $column, string $referencedTable) : string` | belongsTo method name: users → getUser（衝突時はカラム名由来） |
| `Relations::belongsToMethodFallback(string $column) : string` | belongsTo method fallback: getUserId（同名メソッドが既にあるとき） |
| `Relations::childForeignKeys(Oikaze\Db\Connection $connection, string $table) : array` | FK pairs of other tables pointing at `$table` (for hasMany generation) |
| `Relations::findRelatedModelClass(Oikaze\Db\Connection $connection, string $table, ?string $modelNamespace = null, ?string $outputDir = null) : ?string` | AR model class for `$table`, or null when none is known/exists |
| `Relations::foreignKeyPairs(Oikaze\Db\TableSchema $schema) : array` | — |
| `Relations::hasManyMethod(string $childTable) : string` | hasMany method name: child table posts → getPosts（衝突時はカラム名由来） |
| `Relations::labelAttribute(Oikaze\Db\Connection $connection, string $table) : string` | label 判定: name/title/label/email → 最初の非 PK 列 |
| `Relations::routeForTable(string $table) : string` | route id of a model's table: users → users, blog_posts → blog-posts |
