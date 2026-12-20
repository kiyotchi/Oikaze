# DB と ActiveRecord

## 接続
```php
$db = new Oikaze\Db\Connection(['dsn' => 'sqlite:app.sqlite', 'username' => '', 'password' => '']);
DB::なし → `ActiveRecord::setDb($db)` または components に登録。
```
`pgsq:`/`mysql:`/`sqlite:` は `getSchema()` が自動選択。

## クエリ(QueryBuilder)
```php
$db->createQuery()->from('users')
   ->where(['status' => 1])->orderBy(['id' => 'DESC'])->limit(10)->all();
// 条件記法: ['>', 'age', 20] / ['in', ...] / ['like', ...] / ['between', ...] / ['and', ...]
```

## ActiveRecord
```php
final class Post extends \Oikaze\Db\ActiveRecord
{
    use \Oikaze\Db\SoftDeletes;         // M43: delete()→updated_at、withTrashed()/restore()
    public static function tableName(): string { return 'posts'; }
    public function rules(): array { return [['title', 'string', 'max' => 200]]; }

    public static function find(): ActiveQuery { $q = parent::find(); $q->softDeleteColumn = 'deleted_at'; return $q; }
}
// CRUD
$post = new Post(); $post->load($_POST); $post->save();
$post = Post::findOne(3); $post->title = 'x'; $post->update();
$posts = Post::find()->with('user')->all();          // Eager Loading(M18、N+1 解消)
Post::updateAll(['published' => 1], ['user_id' => 3]); // bulk(M27)
$post->refresh();
```

## Migration & Schema
```php
final class M240101000000_create_posts extends \Oikaze\Db\Migration
{
    public function up(): void {
        $this->createTable('posts', [
            'id' => $this->primaryKey(), 'title' => $this->string(200)->notNull(),
            'deleted_at' => $this->softDeletes(),
        ]);
        $this->addForeignKey('fk_post_user', 'posts', ['user_id'], 'users', ['id'], 'CASCADE');
        $this->createIndex('ix_posts_user', 'posts', ['user_id']);
    }
    public function down(): void { $this->dropTable('posts'); }
}
```
`$this->softDeletes()`・`rename/dropColumn`・`truncateTable` などは [05 章](05-validation-and-forms.md) 内 CLI で確認。コマンド: `db/migrate`・`migrate:fresh`.
