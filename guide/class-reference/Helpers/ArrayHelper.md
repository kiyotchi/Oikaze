# class Oikaze\Helpers\ArrayHelper

ArrayHelper (M64), Yii2 `yii\helpers\ArrayHelper` style: array manipulation utilities with dot-notation paths

```php
ArrayHelper extends BaseArrayHelper
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `ArrayHelper::asArray(mixed $value) : array` | Normalizes the given value into a plain array |
| `ArrayHelper::exists(array $array, callable|array|string|int $key) : bool` | ドット記法パスのキー存在を確認(array_key_exists 準拠)(M64) |
| `ArrayHelper::filter(iterable $array, array $filters) : array` | only/except パターンで配列を絞り込む(ドット記法)*も可)(M64) |
| `ArrayHelper::getColumn(iterable $array, callable|string|int $name, bool $keepKeys = true) : array` | 多次元配列から指定カラムの値を取り出す(M64) |
| `ArrayHelper::getValue(iterable $array, callable|array|string|int $key, $default = null)` | ドット記法パスで配列/オブジェクトから値を取得する(M64) |
| `ArrayHelper::group(iterable $array, callable|string|int $groupBy, bool $preserveKeys = false) : array` | 指定キーの値で配列をグループ化する(M64) |
| `ArrayHelper::in($needle, array $haystack, bool $strict = true) : bool` | 値の包含判定(=== 比較)(M64) |
| `ArrayHelper::index(iterable $array, callable|string|int $key, $groups = null) : array` | 指定キーで配列を索引化/グループ化する(M64) |
| `ArrayHelper::isAssociative(array $array, bool $allStrings = true) : bool` | 全キーが文字列の連想配列か判定(M64) |
| `ArrayHelper::isIndexed(array $array, bool $consecutive = true) : bool` | 数値キーのインデックス配列か判定(M64) |
| `ArrayHelper::map(iterable $array, callable|string|int $from, $to = null, $group = null) : array` | from キー => to キーの対応表を作る(グループ化も可)(M64) |
| `ArrayHelper::merge(array $a, array $b, array $rest) : array` | 再帰マージ(数値キー追記・文字列キー配列はマージ)(M64) |
| `ArrayHelper::multisort(array $array, $key, $direction = 4, $sortFlag = 0) : void` | 複数キー安定ソート(破壊的・キー保持)(M64) |
| `ArrayHelper::multisortCopy(iterable $array, $key, $direction = 4, $sortFlag = 0) : array` | 複数キー安定ソート(非破壊・キー保持)(M64) |
| `ArrayHelper::remove(array $array, callable|array|string|int $key, $default = null)` | ドット記法パスで値を取り除いて返す(M64) |
| `ArrayHelper::setValue(array $array, callable|array|string|int $key, $value) : void` | ドット記法パスで値を書き込む(中間配列は自動生成)(M64) |
| `ArrayHelper::toArray($object, array $properties = …, bool $recursive = true) : array` | オブジェクト/Traversable を配列に変換する(M64) |
