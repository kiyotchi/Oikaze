# Soyokaze ジェネレータ(Gii 相当)

```bash
bin/oikaze soyokaze model --table=users [--i18n --no-relations]
bin/oikaze soyokaze crud --model=App\\models\\User [--basic --soft-deletes]
bin/oikaze soyokaze api --model=App\\models\\User --prefix=/api/v1   # + OpenAPI 3.1 yaml
bin/oikaze soyokaze auth [--with-password-reset --with-email-verification --with-two-factor]
bin/oikaze soyokaze form / view / controller
bin/oikaze soyokaze module --id=admin
bin/oikaze soyokaze spa [--preset=vite]
bin/oikaze soyokaze migration --name=create_widgets
bin/oikaze soyokaze seed/job/middleware/command --name=...
```

- 出力は `@generated` ヘッダ付き。`--force` で上書き、既存は SKIP 表示。
  再生成すると手書き差分は失われる点に注意(`--force` 指定時のみ上書き)。
- 生成 CRUD コントローラ(M9 以降)には GridView セル編集モーダルの
  `actionUpdate`(使用するのは `columns()` に `'editOnGrid' => true` を足した列のみ)と
  `Oikaze\Web\GridEditTrait` が同梱される(利用ガイド 03 章「GridView セル編集モーダル」参照)。
- テンプレートは `templates/soyokaze/**/*.tpl`。アプリ側 `templates/` で上書き可能(M11)。
- 生成ビューは `Oikaze\Helpers\Html`(タグ/フォーム/エラー表示)と `Oikaze\Helpers\Url`
  (送信先・遷移リンク・削除フォームの URL 構築)を使用(M66/M70 拡張)。テンプレートの
  `%LBL_*%` ラベル置換は置換先の文脈(PHP 式の引数か HTML 本文か)で自動的に
  翻訳ラベルの式/本文が選択される。
- FK 列はリレーション列として `['attribute' => 'category_id', 'value' => 'category.name',
  'filter' => 'select', ...]` 形式(ドットパス表示・M71)で出力され、
  `actionIndex` に対応する `with()` の eager load が同梱される。旧構文
  (`'relation'`/`'relationLabel'`)からの変更点は利用ガイド 03 章「リレーション列」参照。
- 生成したクラスは `composer dump-autoload` を実行してから使用。

## Web UI(/soyokaze)

CLI の代わりにブラウザからコード生成できます(Gii 相当。M12・M47: dry-run に統一 diff プレビュー)。

### 有効化(既定は 403)

**1. `.env` で次の 2 つを true にする**(両方必要・片方欠けでも 403):

```dotenv
OIKAZE_DEBUG=true
OIKAZE_ENABLE_UI=true
```

**2. RBAC 初期化 + 権限付与**(`SessionMiddleware` 配線時は必須 — `User` コンポーネントが
常に存在(guest を含む)し、RBAC 未設定は fail-closed で 403):

```bash
php ../vendor/bin/oikaze rbac/init            # auth_* テーブル作成(1 度だけ)
php ../vendor/bin/oikaze rbac/grant soyokaze --role=guest   # guest ロールへ付与(全員が使える)
```

- コマンドの DB は `.env` / 環境変数の `OIKAZE_DB_DSN` を使用(compose 実行時は
  `docker compose exec web php ../vendor/bin/oikaze rbac/init` 等)
- `--role` 指定時は不足しているロール/権限を自動作成。特定ユーザーへは
  `rbac/grant soyokaze --user=<id>`。付与の確認は `auth_item`(item の種別)と
  `auth_item_child`(親子関係)テーブル
- `rbac/grant <item> --user=<id>` は直接 `auth_assignment` に書き込む(assign)

**3. 本番では必ず `OIKAZE_ENABLE_UI` を false のままにしてください。**
RBAC 未設定の簡易環境(`SessionMiddleware` なし・例: テスト)では、環境変数の
2 条件のみで許可されます。

アクセス制御は `Oikaze\Soyokaze\UiAccess` ミドルウェアが担い、**/soyokaze 配下のみ**
をガードします(他のパスは無効でも素通し。M81 より)。ガードにひっかかり `User`
が存在する場合は RBAC 未設定でも 403(fail-closed)。

`oikaze new` で生成した雛形は **配線込み** です。`index.php` に
`UrlResolver` への `classMap`(`'soyokaze' => Oikaze\Soyokaze\UiController::class`)と
`Oikaze\Soyokaze\UiAccess` ミドルウェア、`Connection` コンポーネント(`OIKAZE_DB_DSN` 系
環境変数から構築)が最初から入っています。既存アプリはフロントコントローラへ次のように
配線します:

```php
use Oikaze\Web\UrlResolver;

$config = [
    'middlewares' => [\Oikaze\Soyokaze\UiAccess::class],
    'components' => [
        \Oikaze\Web\UrlResolver::class => [
            'class' => UrlResolver::class,
            'controllerNamespace' => 'App\\controllers', // components 定義は全体上書きのため必須
            'classMap' => ['soyokaze' => \Oikaze\Soyokaze\UiController::class],
        ],
        \Oikaze\Db\Connection::class => [
            'class' => \Oikaze\Db\Connection::class,
            'dsn' => \Oikaze\Support\Env::get('OIKAZE_DB_DSN'),
            'username' => \Oikaze\Support\Env::get('OIKAZE_DB_USER') ?? '',
            'password' => \Oikaze\Support\Env::get('OIKAZE_DB_PASS') ?? '',
        ],
    ],
];
```

### 事前チェックとモデル指定(M91)

- crud / api / form は**モデルが未生成だと進められません**。未生成ケースは
  500 ではなく **400 + ヒント**(実行コマンド例つき)になるため、画面で理由が分かります:

  ```
  Model class "App\models\Users" is not loadable.
  先にモデルを生成してください: soyokaze model --table=users --out=<out> --namespace=<ns>
  ```

- **crud フォームには "Model class" フィールド**があります(省略可)。同じテーブルで
  複数モデルを作る運用では短いクラス名(`Message`)を入れます — model-namespace 配下で
  解決されます。空欄なら table から命名規約で決定
- テーブルのセレクトボックスにはフレームワーク管理テーブル(`auth_*`・`migration`・
  `queue_job`・`session`)は出ません

### 画面の流れ

| URL | 内容 |
|---|---|
| `GET /soyokaze` | 生成器一覧(model / crud / api / auth / form / view / controller / module / migration / spa / seed / job / middleware / command) |
| `GET /soyokaze/form/{generator}` | オプション入力フォーム |
| `POST /soyokaze/preview/{generator}` | 生成ファイル一覧 + 差分プレビュー(書き込みなし) |
| `POST /soyokaze/apply/{generator}` | 選択したファイルのみ書き込み |

適用後は `composer dump-autoload` を実行してください。

