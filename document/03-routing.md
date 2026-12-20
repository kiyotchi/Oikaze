# 03. ルーティング（URL → コントローラ自動推測 + URL 生成）

## 目的
- 「URLからコントローラを自動推測」を既定動作にする
- カスタムルール（Yii2 風の正規表現パターン）と逆引き URL 生成（`createUrl` / `Url::to`）を提供する

## 既定ルール（convention over configuration）
```
/{module?}/{controller}/{action-or-id}
→ namespace: {base}\controllers\{Module}\{CamelCase}Controller
→ method:    action{Action}  省略時は "index"
```

- `users/view/5` → `UserController::actionView(id=5)`
- アクション名としても ID としても解釈できる末尾セグメント：`actionXxx` が存在すればアクション、なければ
  `index` アクションの位置パラメータとして扱う（Yii2 の既定と同じ）。
- 大文字小文字: クラス/アクションは PascalCase キャメル化、URL はケバブケース（`site/login`, `blog-post/view`）。
- ケバブ→キャメル変換ユーティリティ `Oikaze\Base\Inflector`。

## UrlResolver（M21 実装済み）

`Oikaze\Web\UrlResolver` が規約解決と URL ルール・URL 生成を担当する。

```php
new UrlResolver(
    controllerNamespace: 'App\\controllers',
    defaultController: 'site',
    pathPrefixes: ['/api/v1' => 'App\\controllers\\api'],   // URL prefix => namespace
    classMap: ['ai' => \Oikaze\Ai\AiController::class],      // ルート id => コントローラクラス
    rules: [
        'post/<id:\d+>' => 'post/view',
        'articles/<slug>' => 'article/view',
        '<controller:\w+>/<action:\w+>' => '<controller>/<action>',
        // 設定配列・UrlRule インスタンスも可
        ['pattern' => 'post/<id:\d+>/<page:\d+>', 'route' => 'post/index', 'defaults' => ['page' => '1']],
        new UrlRule('archive/<year:\d{4}>/<slug:[a-z0-9-]+>', 'post/archive'),
    ],
    enablePrettyUrl: true,   // false で index.php?r=route&... 形式
    suffix: null,            // 例: '.html'
    scriptName: '/index.php',
    baseUrl: '',             // absolute URL 生成用（例: 'https://example.com'）
);
```

### 解決順序（`resolve` / `resolveRequest`）

1. `enablePrettyUrl` が false の場合: クエリパラメータ `r`（`?r=post/view&id=42`）を route として解決
2. それ以外は **`rules` を配列順に評価**し、最初に一致したルールの `route` + 名前付きパラメータで解決
   - ルールに一致したルートのコントローラ/アクションが存在しない場合は `NotFoundException`（404）
   - ルールで得た名前付きパラメータは `Controller::runAction()` がアクション引数へ名前一致でバインドする
3. ルールに一致しない場合は従来の規約解決（`pathPrefixes` → モジュール解決（M25）→ `classMap` → コントローラ自動推測 → REST 動詞ルーティング）
4. `suffix` が設定されている場合、パス末尾のサフィックスを除いてから照合する

- `resolve()` の戻り値: `['class' => ..., 'id' => ..., 'action' => ..., 'params' => array<int|string, string>, 'module' => ?string]`
  （規約ルートは従来どおり位置パラメータの list、ルールルートは名前付きパラメータの連想配列。
  `module` は一致したモジュールパス（例: `'admin'` / `'admin/shop'`）、モジュール外は `null`）
- `parseRequest(ServerRequestInterface|string $path, string $method = 'GET')`:
  `['route' => string, 'params' => array]` を返す（ルール未一致時は規約から route を導出。
  モジュール内なら route は `admin/user/show` のようにモジュール prefix を含む）
- 既存の `pathPrefixes` / `classMap` / REST 動詞ルーティング（`RestController`）は後方互換で維持。

### モジュールルーティング（M25）

`Application` の `modules` 設定から構築されたモジュールツリーが `UrlResolver::$modules` に渡され、
URL 先頭セグメントがモジュール id に一致する場合はモジュール内で解決する。

```php
new Application('app\\controllers', [
    'modules' => [
        'admin' => [
            'class' => AdminModule::class, // controllerNamespace: App\modules\admin\controllers
            'viewPath' => __DIR__ . '/modules/admin/views',
            'layout' => 'admin',
            'modules' => [
                'shop' => ['class' => ShopModule::class, 'layout' => 'shop'],
            ],
        ],
    ],
]);
```

- `/admin` → モジュール `admin` の `defaultController`（既定 `default`）+ `index`
- `/admin/user` → `App\modules\admin\controllers\UserController::actionIndex()`
- `/admin/user/show/5` → `actionShow('5')`（位置パラメータ）
- `/admin/shop/item/show/9` → ネストモジュール `admin/shop` の `ItemController::actionShow('9')`
- ルールの route 側もモジュール表記に対応:
  `'admin/u/<id:\d+>' => 'admin/user/show'` は `/admin/u/5` を `admin/user/show`（名前付き `id`）に解決する
- モジュール内の `classMap` は `'admin/custom' => CustomController::class`（モジュールパス付き）または
  `'custom' => ...` で従来どおり指定可能
- モジュール内の REST コントローラ（`RestController` 実装）も動詞ルーティング対象:
  `GET/POST /admin/item`, `GET/PUT/DELETE /admin/item/{id}`
- URL 生成: `createUrl('admin/user/index')` → `/admin/user/index`、
  `createUrl('admin/shop/item/show', ['id' => 3])` → `/admin/shop/item/show?id=3`、
  ルール逆引き `createUrl('admin/user/show', ['id' => 3])` → `/admin/u/3`
- モジュールの `viewPath`・`layout` は `Controller::render()` に適用され、子モジュールは
  自身の layout が無ければ親モジュールの layout を継承する（`Module::getLayout()`）。
- モジュール一覧は `Application::getModule('admin/shop')` / `hasModule()` / `getModules()`、
  コントローラ生成は `Module::createController()` / `Application::createModuleController()`。
- モジュール雛形の生成（M25+）:
  `bin/oikaze new App --namespace=App --module=admin` または
  `bin/oikaze soyokaze module --id=admin --out=App --namespace=App` が
  `modules/admin/{AdminModule.php,controllers/DefaultController.php,views/...}` と設定スニペットを生成する。
  詳細は `16-getting-started.md` を参照。

### UrlRule

```php
$rule = new UrlRule('post/<id:\d+>', 'post/view');
$rule->parseRequest('post/42');              // ['route' => 'post/view', 'params' => ['id' => '42']]
$rule->createUrl('post/view', ['id' => 42]); // '/post/42'
$rule->createUrl('post/view', ['id' => 42, 'q' => 'a b']); // '/post/42?q=a%20b'
```

- パターントークン: `<name>`（既定 `[^/]+`）／`<name:regex>`（任意の正規表現）
- route 側の `<name>` プレースホルダはパターンの値（または `defaults`）で置換され、route に使われたトークンは params から除かれる
- `defaults`: `createUrl()` でパラメータ省略時の既定値（route プレースホルダの既定値にも使用可）
- `createUrl()` は route が一致しない／必須トークンが欠ける場合 `null`（次のルールへフォールバック）
- パターンに使われない余剰パラメータはクエリ文字列（RFC 3986 エンコード）として付与
- パス値は `rawurlencode` / `rawurldecode` で往復可能

### URL 生成（`createUrl`）

```php
$resolver->createUrl('post/view', ['id' => 42]);            // ルール逆引き → '/post/42'
$resolver->createUrl('site/about');                          // ルール不一致 → '/site/about'
$resolver->createUrl('site/about', ['q' => 'a b']);          // '/site/about?q=a%20b'
$resolver->createUrl('post/view', ['id' => 42], absolute: true); // baseUrl 設定時は絶対 URL
```

- 優先順: ルール逆引き（配列順）→ 規約パス `/{route}` + クエリ文字列
- `suffix` 設定時はパス部分（クエリ `?` の前）へ付与。`parseRequest` / `resolve` も同じサフィックスを除去して照合する
- `enablePrettyUrl: false` の場合は `{scriptName}?r={route}&...` 形式

### Url ヘルパー / Controller

```php
use Oikaze\Web\Url;

Url::to('post/view', ['id' => 42]);       // UrlResolver::createUrl()
Url::to(['post/view', 'id' => 42]);       // 配列 form（Yii2 風）
Url::to('/static/path');                  // 絶対パス・外部 URL（https://... 等）はそのまま
Url::toRoute('site/about');               // route 明示

// Controller 内
$this->createUrl('post/view', ['id' => 42]);
return $this->redirectTo('post/view', ['id' => 42]); // 302
```

- `Application` は起動時に `Url::setResolver($this->urlResolver)` を呼ぶため、コンテナ設定の
  `UrlResolver::class`（`rules` 等を含む）が `Url::to()` に反映される。`Controller::createUrl()` は `$this->app->urlResolver` を使用。

## 404 / 名前解決失敗
- ルート/規約でコントローラクラスまたはアクションが解決できない → `NotFoundException` → ErrorHandler が 404 化。
- REST コントローラの未許可メソッド → `HttpException(405)`。

## 実装タスク
- [x] Inflector ユーティリティ＋単体テスト（M1〜M2）
- [x] 規約ルーティング（`/site/about`, `/post/view/1`、pathPrefixes/classMap/REST）
- [x] `UrlRule`（`<name:regex>` / defaults / parseRequest / createUrl / 余剰パラメータ）
- [x] `UrlResolver` 拡張（`rules` / `enablePrettyUrl` / `suffix` / `parseRequest` / `resolveRequest` / `createUrl`）
- [x] `Url` ヘルパー、`Controller::createUrl()` / `redirectTo()`
- [x] モジュールルーティング（`Module` / `modules` 設定 / ネスト / REST・classMap 共存 / モジュール URL 生成）（M25）
- [ ] runtime キャッシュによる解決結果保存（未実装・将来）

## 受け入れ条件
- 設定ゼロで `/site/about`, `/post/view/1` が解決する
- `'post/<id:\d+>' => 'post/view'` で `/post/42` が `post/view` + `id=42` に解決し、`createUrl('post/view', ['id' => 42])` が `/post/42` を返す
- ルール未一致ルートは規約パス＋クエリ文字列で生成され、既存ルーティングが後方互換で動く
