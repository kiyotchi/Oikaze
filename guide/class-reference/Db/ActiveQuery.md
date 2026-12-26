# class Oikaze\Db\ActiveQuery

Query bound to an ActiveRecord model class; results are hydrated models

```php
ActiveQuery extends Query
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$link: array` |  |
| `$modelClass: string` |  |
| `$onlyTrashed: bool` |  |
| `$single: bool` | true when the relation returns a single model (belongsTo / hasOne) |
| `$softDeleteColumn: ?string` | Soft-delete scope (M43): set by SoftDeletes::find() |
| `$viaLink: array` |  |
| `$viaOn: mixed` | optional extra condition applied to the junction table |
| `$viaTable: ?string` | junction table name for viaTable() relations |
| `$withTrashed: bool` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $modelClass, ?Oikaze\Db\Connection $db = null)` | — |
| `->all() : array` | — |
| `->asArray(bool $value = true) : self` | モデルではなく連想配列で結果を受けとる(M18) |
| `->batch(int $batchSize = 100) : Generator` | 全件を主キーカーソルでチャンク取得する(M18) |
| `->count() : int` | — |
| `->each(int $batchSize = 100) : Generator` | 1 モデルずつ反復処理する(M18) |
| `->hydrateLinkedFrom(object $model) : self` | Applies the hasMany/belongsTo link to this query (used for lazy loading) |
| `->joinWith(array|string $with, string $type = 'INNER') : self` | JOIN 付きの関連ロード(INNER/LEFT)(M18) |
| `->onCondition(array $condition) : self` | — |
| `->one() : Oikaze\Db\ActiveRecord|array|null` | — |
| `->onlyTrashed(bool $value = true) : self` | 削除済み(論理削除)の行だけ取得する(M43) |
| `->total() : int` | Returns the number of records; alias of count() |
| `->viaTable(string $table, array $link, mixed $on = null) : self` | 中間テーブルを經由する関連(多対多)を定義する(M18) |
| `->with(array|string $with) : self` | 関連を Eager Loading(‘ドット記法ネスト対応)(M18) |
| `->withTrashed(bool $value = true) : self` | SoftDeletes のスコープを解除(trash した行も取得)(M43) |
