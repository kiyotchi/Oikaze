# 16. 開発者手引き（Getting Started）

Oikaze でアプリを作るときの最短経路。対応表（Yii2 → Oikaze）は最後にあります。

## 0. 雛形生成（`bin/oikaze new`）

実運用はフレームワークリポジトリ内の `example/` を参考にするだけでも可ですが、
公開ディレクトリを分けた本番型の構成は 1 コマンドで作れます:

```bash
bin/oikaze new App --namespace=App     # 公開範囲 = App/public のみ
cd App && composer dump-autoload       # PSR-4 (App\ => App/) は自動追記済み
php -S 127.0.0.1:8080 router.php       # 開発サーバ（静的ファイルは public/ から）
```

生成物:

```
App/
├─ public/index.php     # DocumentRoot（1行ラッパ → ../index.php）
├─ router.php           # php -S 用（静的は public/ から）
├─ index.php            # フロントコントローラ（.env ロード → Application 起動）
├─ .env                 # OIKAZE_DEBUG / OIKAZE_DB_* など
├─ controllers/ views/ assets/ models/ migrations/ jobs/
```

### モジュール雛形生成（M25+）

`--module=<id>`（カンマ区切りで複数、`admin/shop` でネスト）を指定すると、
M25 の `Module` を使う雛形を同時に生成します:

```bash
bin/oikaze new App --namespace=App --module=admin
# ネスト: --module=admin,admin/shop（親が無ければ親 Module クラスも生成）
```

`App/` 内に以下が追加され、`index.php` の `Application` 設定にも `modules` 配列が埋め込まれます:

```
App/modules/admin/
├─ AdminModule.php                 # Oikaze\Base\Module 継承（controllerNamespace/layout/defaultController）
├─ controllers/DefaultController.php
└─ views/
   ├─ default/index.php
   └─ layouts/main.php
```

既存アプリへモジュールだけ追加する場合は Soyokaze コマンドを使います（DB 設定不要）:

```bash
bin/oikaze soyokaze module --id=admin --out=App --namespace=App
bin/oikaze soyokaze module --id=admin/shop --out=App --namespace=App --layout=panel
```

- `--id`: `[a-z][a-z0-9-]*`（ネストは `admin/shop`）。不正 id は exit 2。
- `--layout`: モジュールレイアウト名（既定 `main`、`--layout=null` で親/アプリ継承）。
- 生成後、コマンドが表示する設定スニペット（`'modules' => [...]`、`basePath` 指定）を
  `Application` の `config` に追加します。モジュール URL は `/admin`、ネストは `/admin/shop` です。

本番では nginx/Apache の DocumentRoot を `App/public/` に設定し、
残りは `try_files … /index.php` でフロントコントローラへ集約します。

## 1. プロジェクトの骨格

```
myapp/
├─ index.php            # エントリポイント
├─ router.php           # php -S 用
├─ .env                 # OIKAZE_DB_DSN 等の環境設定
├─ controllers/         # アプリ名前空間の PSR-4 ルート
├─ models/              # ActiveRecord
├─ views/               # controllerId/ 配下にテンプレート
│  └─ layouts/main.php
└─ migrations/
```

`index.php`:

```php
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

use Oikaze\Web\Application;

$app = new Application(
    controllerNamespace: 'MyApp\\controllers',   // composer autoload で MyApp\ → .
    config: [
        'viewPath' => __DIR__ . '/views',
        'layout' => 'main',
        'middlewares' => [
            \Oikaze\Web\SessionMiddleware::class,
            \Oikaze\Web\CsrfMiddleware::class,
        ],
        'components' => [
            \Oikaze\Web\Session\Session::class => [
                'class' => \Oikaze\Web\Session\Session::class,
                'handler' => ['class' => \Oikaze\Web\Session\DbSession::class, 'connection' => $db],
            ],
        ],
    ],
);
$app->run();
```

### Soyokaze テンプレートの上書き（M11）

生成コードをカスタマイズしたい時は、アプリ側 `templates/` に同名 .tpl を置くだけで
フレームワーク既定を上書きできます（Gii の `@app/gii/...` 上書きと同じ思想）:

```
App/templates/soyokaze/crud/controller.tpl   # CRUD コントローラの雛形
App/templates/soyokaze/model/model.tpl       # モデルの雛形
```

- 解決順: **app テンプレート → フレームワーク既定**（フレームワークの既定は削除しなくても上書き優先）
- CLI で場所を明示する場合: `soyokaze --templates=App/templates`
- 生成物に `%TOKEN%` で置換値が入ります（列ブロック等の動的ロジックはジェネレータ側が注入）

## 2. DB と Model

マイグレーションを書いて CLI で適用:

```php
final class M240115120000_create_users extends \Oikaze\Db\Migration
{
    public function up(): void
    {
        $this->createTable('users', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'email' => $this->string(180)->notNull(),
        ]);
    }
    public function down(): void { $this->dropTable('users'); }
}
```

```bash
bin/oikaze migrate --path=migrations   # DB は .env の OIKAZE_DB_DSN から
```

モデルは手でも Soyokaze でも。Soyokaze はスキーマから rules()/ラベルまで生成します:

```bash
bin/oikaze soyokaze model --table=users --namespace='MyApp\\models' --out=models
bin/oikaze crud  --model='MyApp\\models\\User' --out=.
bin/oikaze api   --model='MyApp\\models\\User' --out=. --prefix=/api/v1
bin/oikaze auth  --out=.                       # users/session マイグレーション＋ログイン足場
```

生成したクラスは `composer dump-autoload` 後に読み込まれます。

生成オプション（M14）:

```bash
# ラベルを \Oikaze\Base\t('app', ...) 経由に（messages/ja.php 等で上書き可能）
bin/oikaze soyokaze model --table=users --out=. --i18n
# 継承元クラスを指定（省略時 Oikaze\Db\ActiveRecord。短縮名はモデル名前空間に解決）
bin/oikaze soyokaze model --table=users --out=. --base-class='MyApp\\models\\BaseModel'
# カラムコメントをラベルに使わない
bin/oikaze soyokaze model --table=users --out=. --labels-from-comments=false
# リレーション生成・GridView の日付範囲フィルタを無効化
bin/oikaze soyokaze model --table=users --out=. --no-relations
bin/oikaze soyokaze crud --model='MyApp\\models\\User' --out=. --no-relations --no-date-filter
```

### メッセージ i18n（ja/en）— M15

`.env` の 2 行で、バリデーション文言・HTTP エラーページ・CLI 出力・アプリ名を切り替えられます:

```dotenv
OIKAZE_LANG=ja            # ja | en（既定 ja）
OIKAZE_APP_NAME=MyApp     # 未指定ならカタログの app.name → 既定 'Oikaze'
```

- フレームワーク内蔵カタログ: `src/Support/Messages/{ja,en}.php`
- アプリ側で上書き/追加: `{app}/messages/{ja,en}.php` に同じ形式で記述

```php
// {app}/messages/ja.php
return [
    'app' => ['app.name' => 'マイアプリ', 'crud.index' => '一覧表'],
    'validator' => ['required' => '{attribute} は必須です（カスタム）'],
];
```

- テンプレート/コードから: `\Oikaze\Base\t('app', 'crud.index')`（第 3 引数で `['name' => '...']` の
  `{name}` 置換、第 4 引数で言語明示）。`\Oikaze\Base\I18N::appName()` / `I18N::locale()` も利用可。
- Soyokaze: `soyokaze model --i18n` でラベルを `t('app', ...)` 経由に、
  `soyokaze crud --i18n` で一覧/ボタン等を `t('app', 'crud.*')` 経由に出力します。
### Ajax バリデーション（自前フォームでも使う）— M16

`FormModel` / ActiveRecord のモデルを Ajax で検証するには、コントローラのアクション冒頭で
`validateAjax()` を呼び、ビューで `data-oikaze-form` 属性と `FormAjax::script()` を指定します。

```php
// Controller
public function actionCreate(?ServerRequestInterface $request = null): string|\Psr\Http\Message\ResponseInterface
{
    $item = new Message();
    if ($request !== null) {
        $response = $this->validateAjax($request, $item); // Ajax でなければ null
        if ($response !== null) {
            return $response; // HTTP 200 + JSON（{"": ""} は全 OK のセンチネル）
        }
    }
    // 通常の POST 処理・フォーム表示
}
```

```php
// View
use Oikaze\Web\Html;
use Oikaze\View\FormAjax;

?>
<form method="post" action="/messages/create" data-oikaze-form>
    <?= Html::csrfField($csrf) ?>
    <input type="text" name="author" value="<?= Html::encode((string) $item?->author) ?>">
    <?= Html::firstError($item, 'author') // <p data-error="author">…</p> ?>
    <button type="submit">保存</button>
</form>
<?= FormAjax::script() ?>
```

- フィールドの `blur` / `change` でフォームが `FormData` として同じ action に POST され
  （`X-Requested-With: XMLHttpRequest`、保険で `_ajax=1` も検出）、返った JSON の
  各キーが `[data-error="<attribute>"]` の中身を差し替えます。全 OK なら `{"": ""}` で全クリア。
- 送信ボタンは通常の POST のままです（Ajax 検証は保存しない）。
- 特定属性だけ検証したい場合は `$this->validateAjax($request, $item, ['author'])` のように第 3 引数で指定できます。
- Soyokaze が生成する CRUD（`create` / `edit`）はこの仕組みを既定で組み込んでいます。
### 静的テンプレート（public/*.php の簡易ページ）— M17

> 実際に動かせるデモ用テストアプリ **`example/static-template/`** があります（`README.md` 参照）:
> ```bash
> cd example/static-template
> php ../../bin/oikaze migrate --path=migrations
> php -S 127.0.0.1:8080 -t public router.php
> ```

`public/` 配下に素の PHP ファイルを置くと、コントローラなしで `GET /{name}`（または `/{name}.php`）から
実行できます（通常の Controller / ルートが一致する場合はそちらが優先。フォールバックはルート解決の
`NotFoundException` 時のみ）。`GET` / `HEAD` のみ許可され、それ以外は 405 です。

```php
<?php // public/customer.php → /customer
loadModelTemplate();

$modelTemplate = [
    'tableName' => 'customers',          // 必須
    'key'       => 'id',                 // 必須（複合キーは ['a', 'b']）
    'query'     => [],                   // 任意: Yii2 QueryBuilder 条件の配列（AND 結合）
    'orderBy'   => ['created_at' => 'DESC', 'id' => 'ASC'], // 任意: 静的ソート
    'sortable'  => ['id', 'name', 'created_at'],            // 任意: 動的ソート許可カラム
    // 'sortKey' => 'sort',              // 任意: 動的ソートのパラメータ名（既定 sort）
    // 'offsetKey' => 'offset',          // 任意
    'limit'     => 25,                   // 任意（既定 25）
    'relation'  => [[
        'tableName'  => 'orders',
        'key'        => 'id',
        'objectName' => 'orders',
        'relation'   => ['customer_id' => 'id'], // 関連先カラム => 親カラム（複合可）
        'query'      => [['>', 'point', 0]],     // 任意
        'orderBy'    => ['sort_no' => 'ASC'],    // 任意
    ]],
];

if (isset($_GET['city'])) {
    $modelTemplate['query'][] = ['=', 'city', $_GET['city']];
}

$modelObject = createModelObject($modelTemplate);
// $modelObject['count'] / ['offset'] / ['limit'] / ['model']（ModelRecord の配列）
foreach ($modelObject['model'] as $model) {
    echo $model->name;
    foreach ($model->orders as $order) {   // リレーションは遅延ロード・常に配列
        echo $order->item;
    }
}
```

- URL: `/customer`・`/customer.php` → `public/customer.php`、`/shop/customer` → `public/shop/customer.php`。
  `index` / `index.php` は予約（フロントコントローラ）、`..`・realpath 外は 404。
- 動的ソート: `?sort=-created_at,name`（`-` 降順 / `+` または接頭辞なし 昇順）。`sortable` 外は無視され、
  有効な指定が無ければ静的 `orderBy` にフォールバック。動的ソート時は主キーが tie-breaker として自動追加。
- `ModelRecord` は読み取り専用（`$model->col` / `$model['col']`、`getKey()`、`toArray()`）。
  リレーション名と同名のカラムがある場合はカラムが優先。
- DB 接続: Application の components に `Oikaze\Db\Connection` を登録するか、`ActiveRecord::setDb()` 済みなら動作。
- 設定: `'staticTemplates' => ['enabled' => true, 'publicPath' => __DIR__ . '/public']`
  （既定 `publicPath` は `dirname(viewPath) . '/public'`。ディレクトリが無ければ無効）。
- 注意: `public/*.php` に直接アクセスされると `loadModelTemplate()` 未定義で Fatal になります。
  同梱 `router.php` は `.php` をフロントコントローラへ転送します。本番（Apache/nginx）でも
  `public/*.php` をフロントコントローラ経由にする（`index.php` 以外の直アクセスを拒否する）設定が必要です。
### Soyokaze Web UI — M12

`App/.env` に 2 行を追加すると、ブラウザから生成プレビュー/適用ができます:

```dotenv
OIKAZE_DEBUG=true
OIKAZE_ENABLE_UI=true
```

配線（Application config）:

```php
'components' => [
    'db' => Connection $db,
    GeneratorHub::class => ['class' => GeneratorHub::class, 'connection' => $db],
    UrlResolver::class => ['classMap' => ['soyokaze' => Oikaze\Soyokaze\UiController::class]],
],
'middlewares' => [SessionMiddleware::class, CsrfMiddleware::class, UiAccess::class],
```

- `GET /soyokaze` — ジェネレータ一覧 → `/soyokaze/form/{generator}` でオプション入力
- `POST /soyokaze/preview/{generator}` — **write なし**で生成ファイル一覧＋差分＋ status（new/overwrite/unchanged）
- `POST /soyokaze/apply/{generator}` — 選択済み（checkbox）ファイルのみ適用 → `composer dump-autoload`
- 両 env 未設定 / debug=false では 403

## 3. ルーティング

既定は URL からの自動推測です（設定不要）:

```
/                    → SiteController::actionIndex
/site/about          → SiteController::actionAbout
/post/view/1         → PostController::actionView(id=1)
```

名前空間の切り替えと REST 動詞ルーティングは `UrlResolver` で:

```php
// Application config
'urlResolver' 定義 → components[\Oikaze\Web\UrlResolver::class]:
[
    'pathPrefixes' => ['/api/v1' => 'MyApp\\controllers\\api'],
    'classMap' => ['ai' => \Oikaze\Ai\AiController::class],
]
```

REST コントローラ（`implements \Oikaze\Web\RestController`）は
`GET/POST /plural` ＋ `GET/PUT/DELETE /plural/{id}` が動詞で解決されます。

URL ルールと URL 生成（M21）:

```php
// components[\Oikaze\Web\UrlResolver::class]
[
    'rules' => [
        'post/<id:\d+>' => 'post/view',
        'articles/<slug>' => 'article/view',
        ['pattern' => 'post/<id:\d+>/<page:\d+>', 'route' => 'post/index', 'defaults' => ['page' => '1']],
    ],
    'suffix' => '.html',          // 任意
    'enablePrettyUrl' => true,    // false で index.php?r=route&... 形式
    'baseUrl' => '',              // absolute: true のベース URL
]
```

```php
use Oikaze\Web\Url;

Url::to('post/view', ['id' => 42]);        // '/post/42.html'（ルール逆引き）
Url::to(['post/view', 'id' => 42]);        // 配列形式
Url::to('site/about');                     // ルール未一致 → '/site/about.html'
$this->createUrl('post/view', ['id' => 42]); // Controller 内
return $this->redirectTo('post/view', ['id' => 42]);
```

- ルールは配列順に評価され、コントローラのアクション引数へは名前付きパラメータとしてバインドされます。
- ルールに一致しないルートは従来の規約（`/controller/action`）＋クエリ文字列で生成されます。
## 4. 認証

- `examples` の AuthGenerator 足場で `POST /auth/login`（email+password+rememberMe）。
- 自動ログインクッキーは HMAC 署名付き（`User::$cookieSecret` を必ず変える）。
- API は `BearerTokenMiddleware`（`Authorization: Bearer <token>` →
  `IdentityInterface::findIdentityByToken()`）。
- CSRF は `CsrfMiddleware`（フォームは `Html::csrfField($token)`、
  `/api/`・`/ai/` は既定で免除）。

## 5. キューワーカー

```php
(new \Oikaze\Queue\Pusher($db))->push(new MyApp\jobs\SendMailJob($id), queue: 'mails');
(new \Oikaze\Queue\Worker($db, new \Oikaze\Di\Container([\Oikaze\Db\Connection::class => $db])))
    ->listen(['default', 'mails'], sleepSeconds: 5);
```

```bash
bin/oikaze queue/listen --config=config/console.php --queue=default,mails
```

SIGTERM で現在のジョブ完了後に graceful 終了。失敗は指数バックオフで自動リトライ
（`queue/retry`・`queue/prune` もあります）。

## 6. AI チャット

```php
// Application config
\Oikaze\Ai\AiComponent::class => [
    'class' => \Oikaze\Ai\AiComponent::class,
    'driver' => getenv('OIKAZE_AI_KEY') ? 'neuron' : 'echo',  // echo はキー不要のデモ
    'apiKey' => getenv('OIKAZE_AI_KEY') ?: '',
    'provider' => 'anthropic',
],
// urlResolver classMap: ['ai' => \Oikaze\Ai\AiController::class]
```

- `POST /ai/chat`（`{"input": "..."}`）→ SSE（`data: {"delta":...}` → `data: [DONE]`）。
- ページ側は `<?= \Oikaze\Ai\ChatWidget::render(['endpoint' => '/ai/chat']) ?>`。
- RAG/コンテキスト用の SELECT は `DbQueryTool`（テーブルホワイトリスト制）。

## 7. Yii2 → Oikaze 対応表

| Yii2 | Oikaze | 備考 |
|---|---|---|
| `Yii::$app` | DI コンテナ（`$app->container`） | Service Locator は最小限 |
| `Component` | `Oikaze\Base\Component` | `getXxx`/`setXxx`/`on xxx`/`behaviors` 設定記法 |
| `UrlManager` | `Oikaze\Web\UrlResolver` | PSR-7 ベース。pathPrefixes/classMap |
| `ActiveRecord` | `Oikaze\Db\ActiveRecord` | スキーマ駆動属性・リレーション |
| `Gii` | `Oikaze\Soyokaze` | Web UI なし・CLI (`bin/oikaze soyokaze`) 中心 |
| `AssetBundle` | `Oikaze\Assets\AssetBundle` | Tailwind v4 CLI を内部起動 |
| `User`/`IdentityInterface` | `Oikaze\Auth\*` + `IdentityTrait` | DB セッション標準 |
| `yii\web\ErrorHandler` | `Oikaze\Web\ErrorHandler` | RFC 9457 Problem Details 対応 |
| `yii\queue` | `Oikaze\Queue\*` | DB 保持・シグナル対応 worker |

## 8. まわりの慣習

- PHP 8.2+ / `declare(strict_types=1)` を全ファイルに。
- 設定は Yii2 型定義配列（`['class' => ..., 'prop' => ..., 'on event' => ...]`）を DI で構築。
- `composer ci`（phpunit + phpstan level 8）を通すのが合図。


## 9. ロケール整形と複数形（M31）

- `.env OIKAZE_LANG=ja|en` の切替でバリデーション/CLI/生成ビューの文言とともに
  `Oikaze\Base\Formatter` の日付・数値・通貨表示も変わる（ビューで `t()` と併用）。
- 複数形は `I18N::plural('app', 'items.one', 'items.many', $count)` — カタログの
  `items.one` / `items.many` が count で選ばれ、`{n}` は桁区切り整形される。
- アプリ固有の辞書は `messages/{lang}.php`（framework → `I18N::$sources` → アプリ の順でマージ）。


## 10. SPA ホスティング（M32）

`.env OIKAZE_DEBUG` の Web アプリで `'spa' => [...]` を設定するだけで、
未解決 GET(HTML) が SPA シェルで応答される（ディープリンク `/items/1`・リロード対応）:

```php
'spa' => ['manifest' => __DIR__ . '/public/build/manifest.json'],
// 開発時: 'devServer' => 'http://localhost:5173'
```

- クライアント側は `assets/spa/oikaze-spa.js`（ESM or `window.OikazeSpa`）で
  `document.getElementById('oikaze-boot')` の起動データ（CSRF・ユーザー・flash 含む）を参照する。
- `/api/…`・`POST`・静的ファイル・`Accept: application/json` は SPA に吸われない（404 のまま）。
- POST は起動データの `csrf.header`（`X-CSRF-Token`）／`csrf.param`（`_csrf`）で CSRF を通す。

- 雛形は `bin/oikaze new MyApp --spa` で一発生成（`--spa=vite` で Vite 設定追加、`--module` と併用可）。
  既存アプリへは `bin/oikaze soyokaze spa --out=app --namespace=App`。実演は `example/` の SPA デモ
  （`php8.4 -S 127.0.0.1:8090 -t public router.php`）を参照: 一覧/詳細ルート、ディープリンク、
  boot の CSRF トークンを使った POST、`/api/*` の 404 透過。

## 11. ファイルストレージ(M46)

```php
Storage::configure(['local' => __DIR__ . '/storage']);   // index.php
$file = \Oikaze\Web\UploadedFile::fromRequest($request, 'avatar');
$path = $file->storeAs('public/avatars/user-1.jpg');      // storage 配下へ保存
$url = \Oikaze\Storage\Storage::url($path);             // /storage/avatars/user-1.jpg
```

`storage/public/*` のみ HTTP 公開(StorageMiddleware)。雛形の `middlewares` へ
`new \Oikaze\Storage\StorageMiddleware(__DIR__ . '/storage')` を追加する。
