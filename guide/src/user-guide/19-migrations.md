# 19. マイグレーション(M87)

DB スキーマの変更を PHP クラスで管理するマイグレーションの操作ガイド。
`Oikaze\Db\Migration` の API と `migrate` コマンド群を**ここだけで完結**するようにまとめました。

前提: DB 接続は CLI 共通の `OIKAZE_DB_DSN`(`.env` または `--config=ファイル`)を使います。
雛形アプリでは `.env` に設定済み。

## 19.1 コマンド一覧(M87)

| コマンド | 内容 |
|---|---|
| `migrate/create --name=<名前>` | 雛形クラスを出力: `migrations/M<12桁時刻>_<名前>.php`(クラス名=ファイル名) |
| `migrate --path=ディレクトリ` | 未適用を**全件**適用(既定) |
| `migrate <バージョン>` | **そのバージョンまで**(含む)未適用を順に適用。一意な時刻部分の前方一致も可 |
| `migrate --up=N` | 未適用のうち **N 件だけ**適用 |
| `migrate --down=N` | 適用済みを**新しいものから N 件**ロールバック |
| `migrate --down-to=<バージョン>` | **そのバージョンより新しい**適用を巻き戻し(対象は適用済みのまま) |
| `migrate --history` | 適用済み / 未適用の一覧表示 |
| `migrate:fresh` | 全ロールバック + 再適用(開発用リセット) |

`--path` はすべてのサブコマンドで共通(`new` 雛形は `migrations/` を既定にしています)。
Docker 実行時は `docker compose exec web php ../vendor/bin/oikaze migrate --path=migrations ...` の形。
DB が未設定のまま実行すると、`.env` の `OIKAZE_DB_DSN` も `--config` も無くエラーになります。

## 19.2 雛形の作成(migrate/create)

```bash
php ../vendor/bin/oikaze migrate/create --name=create_posts
# → 作成  migrations/M261226123456_create_posts.php
```

- 名前の不正文字は `_` に置換されます(`create Posts!` → `create_posts_`)。
- **クラス名はファイル名と同一**。適用済みのマイグレーションはリネーム不可です。
- 同名ファイルが既に存在する場合は上書きせず `skip` 表示(exit 1)。`--force` 付き実行で上書き。
- `soyokaze migration --name=...` と同一テンプレート/規約(soyokaze 版はジェネレータ
  パイプライン用・`migrate/create` は単発向け)。

## 19.3 ファイルの書き方(`Oikaze\Db\Migration`)

### ファイルの規約

| 規約 | 内容 |
|---|---|
| 配置場所 | `migrations/`(雛形既定。CLI では `--path=` で任意ディレクトリ) |
| ファイル名 | `M` + 12 桁の時刻 + `_` + 名前。例: `M261226123456_create_posts.php` |
| **クラス名 = ファイル名** | `M261226123456_create_posts`(拡張子 .php を除いた名前と完全一致) |
| 名前空間 | **無し**(グローバル空間の `final class`)。`declare(strict_types=1);` 必須 |
| 必須メソッド | `up()`(適用)と `down()`(巻き戻し)の両方を必ず実装 |
| 順序 | **ファイル名の昇順が適用順**。時刻部分が古いものから適用される |
| リネーム | **未適用の間のみ可**。適用済みのファイルは絶対にリネーム/編集しない(履歴が乖離する) |
| 編集 | 適用済みのものを直したい場合は、変更を書く**新しい migration を追加**する |
| 依存 | 番号順なので後半の migration は先行のテーブルを前提に書ける(履歴順序 = 依存順序) |

### 最小テンプレート

```php
<?php

declare(strict_types=1);

final class M261226123456_create_posts extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('posts', [
            'id' => $this->primaryKey(),
            'title' => $this->string(200)->notNull(),
            'body' => $this->text(),
            'status' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->dateTime(),
        ]);

        $this->createIndex('idx_posts_status', 'posts', ['status']);

        $this->createTable('comments', [
            'id' => $this->bigPrimaryKey(),
            'post_id' => $this->integer()->notNull(),
            'body' => $this->text(),
        ]);
        $this->addForeignKey('fk_comments_post', 'comments', ['post_id'], 'posts', ['id'], 'CASCADE');
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_comments_post', 'comments');
        $this->dropTable('comments');
        $this->dropTable('posts');
    }
}
```

### マイグレーションで使える API

| 種類 | メソッド |
|---|---|
| テーブル | `createTable($table, $columns)` / `dropTable($table)` |
| 列の追加・変更 | `addColumns($table, $columns)` / `addColumn($table, $col, $def)`(単数)/ `renameColumn($table, $old, $new)` / `renameTable($table, $new)` / `alterColumn($table, $col, $def)` / `dropColumn($table, $col)` |
| インデックス | `createIndex($name, $table, $columns, bool $unique = false)` / `dropIndex($name, $table)` |
| 外部キー | `addForeignKey($name, $table, $columns, $refTable, $refColumns, $onDelete = 'CASCADE')` / `dropForeignKey($name, $table)` |
| データ操作 | `execute($sql, $params)` / `insert($table, $row)` / `batchInsert($table, $rows)` / `truncateTable($table)` |
| 列ビルダー | `primaryKey()`・`bigPrimaryKey()`・`stringPrimaryKey()`・`integerPrimaryKey()`・`string($len)`・`char($len)`・`text()`・`smallInteger()`・`integer()`(別名 `int()`)・`bigInteger()`・`boolean()`・`decimal($precision, $scale)`・`float()`・`double()`・`money($precision = 19, $scale = 4)`・`dateTime()`・`date()`・`time()`・`timestamp()`・`binary()`・`json()`・`softDeletes()` |
| ビルダー修飾 | `notNull()` / `null()` / `defaultValue($v)` / `unique()` / **`comment($text)`** / `unsigned()` / `append($raw)` / `after($col)` |
| ソフト削除 | `softDeletes()`(`deleted_at int null` 相当列。モデル側は `SoftDeletes` ビヘイビア) |

### comment と Soyokaze のラベル自動化(M90)

```php
'name' => $this->text()->notNull()->comment('宛先'),
'matter_name' => $this->text()->notNull()->defaultValue('名無し')->comment('件名'),
```

- **MySQL/MariaDB**: `COMMENT '<文字列>'` として列定義に展開。**PostgreSQL**:
  `COMMENT ON COLUMN table.column IS '<文字列>'`(CREATE TABLE 直後に別文として実行)。
  **SQLite**: コメントは保持されない(黙って無視)
- `soyokaze model` / `soyokaze crud`(及び Web UI)は `--labels-from-comments`(既定 on)で
  DB の列コメントを **`attributeLabels()` のラベル**に反映する(MySQL コメントの
  introspection は `MySqlSchema` が information_schema から取得)
- `unsigned()`: MySQL/MariaDB のみ(他ドライバは黙って無視 - Yii2 と同じ)。
  `after($col)`: `ADD COLUMN ... AFTER <col>`(MySQL のみ。createTable の順序は記述順)。
  `append($raw)`: 定義末尾に任意 SQL(`COLLATE utf8mb4_bin` 等)。`null()`: 可変長宣言の明示
  (DDL は既定と同じ = NULL 可)

MySQL/MariaDB の DDL は暗黙コミットなので、1 migration = 複数 DDL でも
`Migrator` は履歴行をトランザクション外で書き込みます(コンテナ内実行時も同様)。

## 19.4 実行

```bash
# 一覧を確認
php ../vendor/bin/oikaze migrate --history

# 全件適用
php ../vendor/bin/oikaze migrate

# N 件だけ適用(段階的に進めたいとき)
php ../vendor/bin/oikaze migrate --up=1

# バージョンを指定して適用(そのバージョンまで一気に・省略形は一意な前方一致)
php ../vendor/bin/oikaze migrate M261226123456_create_posts

# バージョン以下に戻す(S は対象のバージョンが適用済みのまま残る)
php ../vendor/bin/oikaze migrate --down-to=M261226123000_create_users

# N 件戻す(新しいものから)
php ../vendor/bin/oikaze migrate --down=1

# 指定バージョンより新しい適用を巻き戻し
php ../vendor/bin/oikaze migrate --down-to=M261226123456

# 適用のやり直し(開発用)
php ../vendor/bin/oikaze migrate:fresh
```

- 未適用がない場合は「新しいマイグレーションはありません」(en: `No new migrations`)。
- `--down=N` で戻したバージョンは、次の `migrate` で再度適用されます(履歴は `migration` テーブル)。

## 19.5 とモデル/CRUD の連携

スキーマを決めたらモデル/CRUD へ流用できます:

```bash
php ../vendor/bin/oikaze soyokaze model --table=posts
php ../vendor/bin/oikaze soyokaze crud --table=posts
```

(生成クラスの autoload 反映は `composer dump-autoload`)
