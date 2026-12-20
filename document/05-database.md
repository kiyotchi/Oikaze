# 05. データベース（Connection / QueryBuilder / ActiveRecord / Migration）

## 目的
PDO を土台に、Yii2 相当の QueryBuilder と ActiveRecord を自前実装する。
Soyokaze（Gii 相当）がスキーマ情報を読める `Schema` クラスが必須。

## Connection
```php
namespace Oikaze\Db;

class Connection extends \Oikaze\Base\Component {
    public string $dsn;       // pdo-mysql / pdo-sqlite / pdo-pgsql
    public string $charset = 'utf8mb4';
    public \PDO $pdo;
    public function createCommand(): Command;
    public function getSchema(): Schema;       // DBMS별分岐
    public function beginTransaction(): Transaction;
    public function transaction(\Closure $cb): mixed;  // 再帰対応（セーブポイント）
    public function getSlavePdo(): \PDO;       // read/write分離は設定ベースで後追い
}
```

## QueryBuilder / Command
- フルエント風ではなくメソッド連結（ Yii2 と同じ記法）:
```php
$rows = $connection->createCommand()
    ->select(['id','name'])->from('users')
    ->where(['status' => 1, ['>', 'age', 20]])
    ->orderBy(['id' => SORT_DESC])->limit(10)->queryAll();
```
- `Oikaze\Db\Query` は上記の ActiveRecord なし版（配列取得用）。
- JOIN / GROUP BY / HAVING / UNION / EXISTS / INDEX HINT の最低限、生SQL混在はプレースホルダで。

## ActiveRecord
```php
namespace Oikaze\Db\AR;

class ActiveRecord extends \Oikaze\Base\Component implements ARInterface {
    public static function tableName(): string;
    // Yii2同等: find(), findOne(), findAll(), relation(), save(), delete(),
    // link()/unlink(), getAttribute/setAttribute, toArray()
}
```
- 主キーは `Schema` から自動検出、attributesはリフレクションではなくスキーマ由来。
- リレーション: `getPosts()` メソッド + `HasManyTrait` / `hasOne` をメソッド型検出。
- 大量取り込み: `batchInsert()`, `upsert()`, `load($post)` に対応。
- Dirty 変更追跡は `setAttributes()` 時にフラグ保持（`update()` で差分 UPDATE）。

## Schema（Soyokaze 情報源）
- `Schema::getTableSchema($name)`, `getTables()`
- `TableSchema`: name, full name, pk[], columns[], foreignKeys[], indexes[], uniqueKeys[]
- `ColumnSchema`: name, dbType, phpType(対応), defaultValue, isPrimaryKey, isUnsigned, enumValues, comment
- 取得元: MySQL/MariaDB → information_schema, MySQL→ pg_catalog, SQLite → pragma

## Migration
- `Oikaze\Console\Command` 系実装が整うまで、「Migration クラス＋migration ディレクトリ＋バージョン管理テーブル」を定義。
- Soyokaze が「モデルから migration 生成」も行う可能性があるため、マイグレーションは単一ファイル・クラス名規約 `M240101000000_xxx` を推奨。
- `up()`/`down()`/`safeUp()/safeDown()`、schema ヘルパー: `createTable()`, `addColumn()`, `createIndex()`, `addForeignKey()`, `dropXxx()`

## 対応DBMS初版
1. MySQL / MariaDB（最優先、information_schema 読み取り含めて完全対応）
2. SQLite（開発・テスト用に完全対応）
3. PostgreSQL（第二期: AR/QueryBuilder は共通、Schema の詳細クエリのみ後対応）

## 実装タスク
- [ ] Connection + PDO ラッパー（charset, profiling via logger）
- [ ] QueryBuilder / Command / Query（where/limit/orderBy 系、条件記法）
- [ ] MySQL 用 Schema（テーブル・カラム・FK・INDEX 取り込み、キャッシュ対応）
- [ ] ActiveRecord コア（CRUD、relational、load, save, delete, batchInsert）
- [ ] Migration 実行器（バージョン管理テーブル、トランザクション内 up/down）
- [ ] SQLite Schema（テスト用）

## 受け入れ条件
- クエリ文字列とパラメータの注入がテストで確認できる
- AR の保存・削除・hasMany/belongsTo がロードされる
- Schema が Soyokaze の入力（テーブル一覧＋カラム詳細）を提供する

## DB 拡張・Migration 操作・AR 補助（M27）

### PostgreSQL Schema
- `PgsqlSchema`（`pgsql:` DSN で `Connection::getSchema()` が自動選択）: テーブル一覧(`pg_tables`)、
  カラ型/nullable/既定値(nextval で serial 判定)/PK(FK)/インデックス(`pg_indexes`、`*_pkey`除外)。
  型マッピング: int2/4/8→integer、numeric/real/double precision→float、bool→boolean。
- `MySqlSchema` を FK(`information_schema.KEY_COLUMN_USAGE`、複合キーは constraint 単位で束ねる)と
  二次インデックス(`STATISTICS`、PRIMARY 除外)の取得まで拡張。
- SQL を検証可能にするため、両スキーマのメタデータ取得 SQL は public static メソッドとして公開
  （`tablesSql` / `columnsSql` / `primaryKeySql` / `foreignKeysSql` / `indexesSql`）。実機検証は未環境のため SQL 生成テストのみ。

### Migration 操作（SchemaBuilder / Migration）
```php
$migration->addForeignKey('fk_post_user', 'posts', ['user_id'], 'users', ['id'], 'CASCADE');
$migration->dropForeignKey('fk_post_user', 'posts');
$migration->renameColumn('posts', 'body', 'content');   // 全 3 ドライバ対応
$migration->dropColumn('posts', 'rating');              // 全 3 ドライバ対応（SQLite は 3.35+）
$migration->renameTable('posts', 'articles');           // 全 3 ドライバ対応
$migration->truncateTable('posts');                     // SQLite は DELETE FROM
$migration->alterColumn('posts', 'rating', $this->integer());  // MySQL/PgSQL のみ
```
- **SQLite の制約**: 既存テーブルへの FK 追加/削除、カラム型変更（alterColumn）はテーブル再作成が必要なため
  `DbException` で明示的に拒否する（エラーメッセージに代替案を記載）。
- SQL は `SchemaBuilder::sqlAddForeignKey()` 等の public sql* メソッドで生成内容を検証できる。

### `soyokaze migration`
- `bin/oikaze soyokaze migration --name=create_widgets [--migrations=dir]`: 
  `M<12桁>_<name>.php` 雛形（クラス名＝ファイル名＝履歴バージョン、`@generated` ヘッダ付き、
  `--force` で上書き）。テンプレートは `templates/soyokaze/migration/migration.tpl`（app 側上書き可）。
- ファイル名変更は**未適用の間のみ**可（適用済みの履歴バージョンと一致しなくなるため）。

### AR 補助・楽観ロック
```php
Post::updateAll(['published' => 1], ['user_id' => 3]);            // 空条件 = 全件（Yii2 同様）
Post::updateAllCounters(['views' => 2], 'category = :c', ['c' => 'news']);
Post::deleteAll('created_at < :t', ['t' => $ts]);
$post->updateCounters(['views' => 1]);                             // メモリ上の値も同期
$post->refresh();                                                  // DB 再読込（行消滅時 false）

// 楽観ロック: モデル側でオーバーライドする
protected function optimisticLock(): ?string { return 'version'; }
// update()/save() は UPDATE ... WHERE ... AND version = <現値> で version+1 を保存。
// 競合時（0 行）は Oikaze\Db\StaleObjectException。refresh() 後に再試行できる。
```
- `Query::distinct()` / `ActiveQuery` 継承先でも使用可（`SELECT DISTINCT`）。
- `Connection::$tablePrefix`（任意）: `{{%table}}` 記法で `tablePrefix + table` を展開。
- read/write 分離（masters/slaves）は将来課題（設計のみ）。

## Eager Loading / リレーション拡張（M18）

### リレーション定義（Yii2 形式）

```php
// belongsTo / hasOne（単一モデル）— ActiveQuery を返す
public function getAuthor(): ActiveQuery
{
    return $this->hasOne(Author::class, ['id' => 'author_id']);   // 関連先カラム => 親カラム
}

// hasMany（配列）
public function getBooks(): ActiveQuery
{
    return $this->hasMany(Book::class, ['author_id' => 'id']);
}

// viaTable（中間テーブル）: 関連先カラム => 中間テーブルカラム
public function getTags(): ActiveQuery
{
    return $this->hasMany(Tag::class, ['id' => 'tag_id'])
        ->viaTable('book_tag', ['book_id' => 'id'], ['book_tag.active' => 1]);
}
```

- `$model->author` / `$model->books` / `$model->tags` は従来どおり遅延ロード（結果は `__related` にキャッシュ）。
- `populateRelation()` / `setRelated()` / `getRelated()` / `isRelationPopulated()` / `unsetRelation()` /
  `unsetRelations()` / `getPopulatedRelations()` で先読み結果を操作できる。
- 旧形式（`getAuthor(): ?Author` のようにモデルを直接返す getter）は遅延・フォールバックで互換維持。

### 先読みとクエリ補助

```php
Message::find()->with('user')->all();                  // 主クエリ + users IN の 2 クエリ
Message::find()->with(['user', 'comments'])->all();
Message::find()->with(['user' => fn (ActiveQuery $q) => $q->where(['status' => 1])])->all();
Message::find()->with('user.profile')->all();          // ネスト先読み
Message::find()->joinWith('user', 'LEFT')->where(['users.status' => 1])->all();

Message::find()->asArray()->all();                     // 連想配列（先読み結果もネスト配列）
Message::find()->indexBy('id')->all();                 // id => model（callable も可）
foreach (Message::find()->batch(100) as $rows) { }     // 100 件ずつ（主キーカーソル）
foreach (Message::find()->each(100) as $model) { }     // 1 件ずつ
```

- `asArray()` + `with()` は関連も配列で返す。`batch()`/`each()` は単一カラム主キーが必要。
- `joinWith()` は直接リレーションのみ JOIN（viaTable は Eager Loading にフォールバック）。
- `Connection::getQueryCount()` / `resetQueryCount()` でテスト時にクエリ回数を計測できる。
- CrudGenerator は FK relation 列がある一覧で `->with([...])` を生成し N+1 を解消する。

## SoftDeletes(M43 実装済み)

`Oikaze\Db\SoftDeletes` trait — テーブルに `deleted_at`(integer タイムスタンプ)列が必要:

```php
final class Post extends \Oikaze\Db\ActiveRecord
{
    use \Oikaze\Db\SoftDeletes;   // delete()/withTrashed()/onlyTrashed()/restore()/trashed()
    public static function tableName(): string { return 'posts'; }
}
```

- `$post->delete()` = `deleted_at` を UPDATE(idempotent)。`$post->forceDelete()` で物理 DELETE。
- `find()/findOne()/findAll()/count()` は既定で `deleted_at IS NULL` スコープ(ActiveQuery の
  fetch 時に andWhere)。`->withTrashed()` / `->onlyTrashed()` で解除/限定。
- `$post->restore()` で復活。マイグレーションは `'deleted_at' => $this->softDeletes()`。
- `QueryBuilder` の論理条件(list 形式)に生 SQL 文字列オペランドを追加(文字列は `(sql)` として結合)。
