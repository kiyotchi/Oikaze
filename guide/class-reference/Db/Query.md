# class Oikaze\Db\Query

Fluent SELECT query builder executed through the connection (data-only results)

```php
Query
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$cacheDuration: string|int|null` | Query result cache duration (M19): null = disabled; 0 = never expire; int > 0 = seconds; string = seconds or strtotime-compatible description |
| `$db: ?Oikaze\Db\Connection` |  |
| `$distinct: bool` | SELECT DISTINCT (M27) |
| `$from: mixed` |  |
| `$groupBy: array` |  |
| `$having: mixed` |  |
| `$indexBy: mixed` | Column name (or callable) used to re-index rows in all() (M18) |
| `$join: array` |  |
| `$limit: ?int` |  |
| `$offset: ?int` |  |
| `$orderBy: array` |  |
| `$params: array` |  |
| `$select: array|string` |  |
| `$union: array` |  |
| `$where: mixed` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Db\Connection $db = null)` | — |
| `->addParams(array $params) : self` | — |
| `->all() : mixed` | 全行を取得(hash の配列) |
| `->andWhere(mixed $condition) : self` | 既存条件に AND で追加する |
| `->cache(string|int|null $duration = 60) : self` | 結果キャッシュを有効化(秒/DateInterval)(M19) |
| `->column() : array` | 第 1 列の値一覧を取得する(オプションは 2 列目)…queryColumn |
| `->count() : int` | 行数を COUNT(*) で取得する |
| `->createCommand() : Oikaze\Db\Command` | — |
| `->distinct(bool $value = true) : self` | SELECT DISTINCT を付与する(M27) |
| `->exists() : bool` | 条件に一致する行が 1 行でもあるか |
| `->filterWhere(mixed $condition, array $params = …) : self` | — |
| `->from(mixed $tables) : self` | — |
| `->groupBy(array|string $columns) : self` | GROUP BY 列を設定する |
| `->having(mixed $condition) : self` | 集計後のフィルタ条件を設定する |
| `->indexBy(callable|string $column) : self` | 結果を列値で添字付け(クロージャ可)(M18) |
| `->join(string $type, string $table, mixed $on) : self` | JOIN 句を追加([type, table, on]) |
| `->limit(int $limit) : self` | 取得件数の上限を設定する |
| `->offset(int $offset) : self` | 取得開始位置を設定ページ) |
| `->one() : mixed` | 先頭 1 行を取得(hash)…存在しない場合は null |
| `->orWhere(mixed $condition) : self` | — |
| `->orderBy(array $columns) : self` | 並び順(列 => 方向)を設定する(単一配列のみ) |
| `->scalar() : mixed` | 先頭行・第 1 列の値を取得する |
| `->select(array|string $columns) : self` | — |
| `->union(Oikaze\Db\Query|string $query) : self` | — |
| `->where(mixed $condition, array $params = …) : self` | 条件を設定(Yii2 形式: ハッシュ/比較/in/like/between/exists) |
