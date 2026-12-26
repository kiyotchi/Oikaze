# abstract class Oikaze\Db\ActiveRecord

Yii2-like Active Record. Attributes are discovered from the table schema; relations are declared as get{Relation}() methods returning hasMany/belongsTo

```php
ActiveRecord extends Component implements ValidatesModel
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$scenario: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct()` | — |
| `->__get(string $name) : mixed` | — |
| `->__isset(string $name) : bool` | — |
| `->__set(string $name, mixed $value) : void` | — |
| `->addError(string $attribute, string $message) : void` | — |
| `->attributeLabels() : array` | — |
| `->attributes() : array` | — |
| `->buildValidators() : array` | Instantiates the validators for the current rule configuration |
| `->clearErrors(?array $attributeNames = null) : void` | — |
| `->clientAttributes(string $attribute) : array` | HTML5 client-side validation attributes for an attribute (M26): merged from the rules of the current scenario, e.g. `['required' => true, 'maxlength' => 100]`. ActiveForm inputs use this automatically; attributes with a `when` condition are excluded |
| `->delete() : bool` | レコードを物理削除(SoftDeletes 使用時は論理削除) |
| `ActiveRecord::deleteAll(array|string $condition = …, array $params = …) : int` | 条件に一致する全レコードを一括削除 |
| `->deleteInternal() : void` | — |
| `ActiveRecord::dropdown(int $limit = 100, ?string $labelAttribute = null) : array` | select フィルタ用の pk => label マップ（GridView の FK 列などで使用）。 |
| `ActiveRecord::find() : Oikaze\Db\ActiveQuery` | ActiveQuery(モデルの SELECT ビルダ)を開始する |
| `ActiveRecord::findAll(array|string|int|null $condition = null) : array` | 条件に一致するレコード一覧を取得 |
| `ActiveRecord::findOne(array|string|int $condition) : ?self` | 主キー/条件に一致する 1 レコードを取得(なければ null) |
| `->getAttribute(string $attribute) : mixed` | — |
| `->getAttributeLabel(string $attribute) : string` | — |
| `->getAttributePathLabel(string $path) : string` | ドットパス末端の列ラベルを解決する。'category.name' → Category 型の attributeLabels()['name']。リレーション連鎖は getRelationQuery() を辿る (GridView ヘッダ等のラベル用。解決できないパスは '' を返す)。 |
| `->getAttributeValue(string $attribute) : mixed` | — |
| `ActiveRecord::getDb() : Oikaze\Db\Connection` | — |
| `->getDirtyAttributes() : array` | — |
| `->getErrorMessages(bool $showAll = false) : array` | — |
| `->getErrors() : array` | — |
| `->getFirstErrors() : array` | — |
| `->getPopulatedRelations() : array` | — |
| `->getPrimaryKey() : string|int|null` | — |
| `->getRelated(string $name, bool $refresh = false) : mixed` | — |
| `->hasAttribute(string $attribute) : bool` | — |
| `ActiveRecord::hasDb() : bool` | Whether a default connection was registered via setDb() |
| `->hasErrors() : bool` | — |
| `->hasPrimaryKey() : bool` | — |
| `->insert() : bool` | 検証ありで挿入する |
| `->isDirty(string $attribute) : bool` | — |
| `->isNewRecord() : bool` | — |
| `->isRelationPopulated(string $name) : bool` | — |
| `->keyCondition() : array` | — |
| `ActiveRecord::labelAttribute() : string` | 表示に適した属性（name/title/label/email → 最初の非 PK 列） |
| `->load(array $data, ?string $formName = null) : bool` | フォームデータ(formName 付き)を安全属性に読み込む |
| `->populateRelation(string $name, mixed $value) : void` | 関連を手動で詰める(Eager Loading)(M18) |
| `ActiveRecord::primaryKey() : array` | — |
| `->refresh() : bool` | DB からこのレコードを再読み込みする(M27) |
| `->rules() : array` | — |
| `->safeAttributes(?string $scenario = null) : array` | Attribute names to use for mass assignment: - everything mentioned in rules() that exists as a column - when no rules() are set at all: every schema column except the primary key |
| `->save() : bool` | 検証後に挿入/更新(失敗時 false) |
| `->setAttribute(string $attribute, mixed $value) : void` | — |
| `->setAttributes(array $values) : void` | 安全属性へのマスアサイン(POST 内容など) |
| `ActiveRecord::setDb(Oikaze\Db\Connection $connection) : void` | フレームワーク内で共有するデフォルト接続を登録 |
| `->setRelated(string $name, mixed $value) : self` | — |
| `ActiveRecord::tableName() : string` | — |
| `->tableSchema() : Oikaze\Db\TableSchema` | — |
| `->toArray() : array` | 全属性を連想配列で返す(REST 系の出力元) |
| `->unsetRelation(string $name) : self` | — |
| `->unsetRelations() : self` | — |
| `->update() : bool` | 検証ありで更新する |
| `ActiveRecord::updateAll(array $attributes, array|string $condition = …, array $params = …) : int` | 条件に一致する全レコードを一括更新 |
| `ActiveRecord::updateAllCounters(array $counters, array|string $condition = …, array $params = …) : int` | 数値列を一括増減(col = col + delta)(M27) |
| `->updateCounters(array $counters) : bool` | このレコードの数値列を増減(メモリも同期)(M27) |
| `->validate(?array $attributeNames = null) : bool` | — |
