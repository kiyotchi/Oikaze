# 20. SPA 支援計画（Yii2 にはない Oikaze 独自機能）

## 位置づけ

Oikaze に **SPA（Single Page Application）を「フレームワーク標準機能」として作るための基盤**を追加する。
Yii2 には SPA 向けの標準レイヤーがなく、Oikaze では以下を一体で提供する:

1. **サーバー側ホスト** — SPA シェル HTML、HTML5 History フォールバック、起動データ（CSRF / ユーザー / ロケール / ルート）の安全な埋め込み
2. **クライアント側ランタイム** —依存なしの ES Module 製ルーター + API クライアント + データローダ/ガード
3. **ジェネレータ** — `new --spa` / `soyokaze spa` で SPA 雛形を即生成
4. **デモ** — `example/spa/` で実 HTTP 動作を検証

特定の JS フレームワーク（React / Vue / Svelte 等）に依存しない。標準ランタイムだけで完結し、
必要な場合は任意のフレームワークを `render(ctx)` 内にマウントできる。MVC の通常ビュー・REST API・
Modules・Soyokaze と共存し、既存アプリの一部画面だけ SPA 化することも可能。

```
ブラウザ
  ├─ HTML5 History ルーティング（oikaze-spa.js）
  ├─ fetch（JSON + CSRF ヘッダ）
  ▼
Oikaze Application
  ├─ SessionMiddleware → CsrfMiddleware
  ├─ API ルート（/api/...）→ Controller / RestController / Modules
  ├─ 通常 MVC ルート（既存どおり）
  └─ SpaFallbackMiddleware ── NotFound かつ GET/HEAD + HTML → SPA シェル 200
```

### スコープ外（初期）

- サーバーサイドレンダリング（SSR）・ハイドレーション（将来拡張）
- Oikaze 側での JS バンドラ実装（Vite/esbuild は任意で併用）
- PWA / オフラインキャッシュ
- SPA 専用の新認証方式（既存のセッション + CSRF を利用。トークン API は M29 / 既存 API に委譲）

### マイルストーン構成

| ID | テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M32** | SPA サーバー基盤 | `Spa`、`SpaFallbackMiddleware`、シェル/起動データ、マニフェスト解決、`Application` の `spa` 設定 | M21, M23, M24（M29 推奨） | M |
| **M33** | SPA クライアントランタイム / アセット | `oikaze-spa.js`（ルーター・API クライアント・ローダ・ストア）、`SpaRuntimeAsset`、CSP 対応 | M32, M19/M24 Assets | L |
| **M34** | Soyokaze SPA 生成 + デモ | `SpaGenerator`、`new --spa`、`soyokaze spa`、`example/spa/`、機能テスト | M32, M33, M25+ | M |

推奨着手順（Phase 3）: **M32 → M33 → M34**。
M32 / M33 は M26〜M31 と独立して着手可能だが、本番向け API 体験を揃えるには M29（Serializer / CORS /
RateLimiter）完了後の着手が望ましい。M34 は M32/M33 完了後。

---

## M32: SPA サーバー基盤 — **✅ 完了（2026-12-20）**: 446 tests / 2358 assertions、phpstan 0（Redis 1 件 skip）。

### 目的

サーバー側で SPA シェルを返し、ディープリンク（`/items/1` を直接開く・リロード）を成立させる。

### スコープ / API

#### `Oikaze\Spa\Spa`

```php
namespace Oikaze\Spa;

final class Spa
{
    /**
     * @param array{
     *   shellView?: string,          // カスタム PHP シェルビュー（省略時は内蔵シェル）
     *   mountId?: string,           // 既定 'oikaze-app'
     *   title?: string,
     *   apiPrefixes?: list<string>, // 既定 ['/api']
     *   ignoreExtensions?: list<string>, // 既定 ['js','css','map','png','jpg','jpeg','gif','svg','ico','webp','woff','woff2','ttf','txt','xml','json','php']
     *   ignorePaths?: list<string>, // 例 ['/soyokaze']
     *   manifest?: string,          // ビルド済みマニフェスト JSON パス
     *   manifestFormat?: 'oikaze'|'vite', // 既定 'oikaze'
     *   devServer?: string|null,    // 例 'http://localhost:5173'（開発時）
     *   devEntry?: string,          // 例 'resources/js/app.js'
     *   routes?: array<string, mixed>, // クライアントへ渡すルート定義（名前付き URL など）
     *   cspNonce?: string|null,     // script/stylesheet に付与する nonce
     *   userAttributes?: list<string>, // 起動データへ含めるユーザー属性（既定は id + 安全な公開属性のみ）
     *   runtime?: bool,             // 内蔵ランタイムを読み込む（既定 true）
     * } $config
     */
    public function __construct(array $config = []);

    /**
     * 起動データ + アセットタグを含む SPA シェル HTML を返す。
     * @param array<string, mixed> $initialData ページ単位の初期データ（GET 時）
     */
    public function render(ServerRequestInterface $request, array $initialData = []): ResponseInterface;

    /**
     * JSON として安全に埋め込むための起動データ。
     * @return array<string, mixed>
     */
    public function boot(ServerRequestInterface $request, array $initialData = []): array;

    /** @return array{styles: list<string>, scripts: list<string>, runtime: list<string>} */
    public function assets(): array;
}
```

- **シェル**: `<div id="%MOUNT_ID%">`、`<script type="application/json" id="oikaze-boot">`、CSS、
  ランタイム JS、アプリエントリ JS を出力。
- **起動データ（`boot`）**:
  ```json
  {
    "basePath": "",
    "url": "/items/1",
    "route": "items/1",
    "locale": "ja",
    "csrf": {"token": "...", "param": "_csrf", "header": "X-CSRF-Token"},
    "user": {"id": 1, "name": "..."},
    "flash": {"success": ["保存しました"]},
    "routes": {},
    "initialData": {},
    "config": {"apiPrefixes": ["/api"], "mountId": "oikaze-app"}
  }
  ```
  - CSRF はリクエスト属性 `csrf_token`（`CsrfMiddleware` が設定）から取得。
  - ユーザーは `Auth\User` が利用可能なら安全な公開属性のみ出力（パスワード・トークン等は含めない）。
  - flash はセッションの現在のフラッシュから取得。
- **XSS 対策**: JSON 埋め込みは `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`
  （`</script>` 等を含む値でもスクリプト終端しない）。`<script type="application/json">` は実行されない。
  - HTML 属性・タイトル・URL は `Html::encode` / `htmlspecialchars`。
- **CSP 対応**: `cspNonce` 指定時は `<script nonce="...">` / `<link nonce="...">` に付与。
  ランタイムは外部 JS のみで `eval` を含まない。開発時の `devServer` は別オリジンになるため、
  本番は同一オリジン配信を前提とし、開発時は CSP を調整する旨をドキュメント化。
- **アセット解決**:
  - `devServer` 設定時: `{devServer}/@vite/client`（Vite 形式）＋ `{devServer}/{devEntry}` を読み込む。
  - 本番: `manifest` を読み、形式に応じてエントリの JS/CSS/preload を解決。
    - `oikaze` 形式: `{"scripts": ["assets/app-abc.js"], "styles": [...], "preload": [...]}`
    - `vite` 形式: `{"resources/js/app.js": {"file": "assets/app-abc.js", "css": [...], "imports": [...]}}`
  - マニフェスト未設定・ファイル不在時は例外ではなく空（または `devServer` なしなら app エントリなしの
    シェル）とし、設定ミスは警告ログへ。
  - 内蔵ランタイムは `SpaRuntimeAsset`（M33）を `AssetManager::ensure()` で配信。
- **`Application` の `spa` 設定**:
  ```php
  config: [
      'spa' => [
          'mountId' => 'oikaze-app',
          'manifest' => __DIR__ . '/public/build/manifest.json',
          // または 'devServer' => 'http://localhost:5173'
      ],
  ],
  ```
  - `Application` は `Spa::class` をコンテナに登録し、`SpaFallbackMiddleware` をミドルウェア列の末尾へ自動追加
    （`'spa' => false` で無効）。
  - `Spa` インスタンスは `$app->spa` から参照可能。

#### `Oikaze\Spa\SpaFallbackMiddleware`（PSR-15）

```php
final class SpaFallbackMiddleware implements MiddlewareInterface
{
    public function __construct(
        public Spa $spa,
        public bool $allowHead = true,
    ) {}
}
```

処理:

1. `GET`（および `allowHead` 時は `HEAD`）以外はそのまま下へ。
2. パスが `apiPrefixes` のいずれかで始まる、または `ignorePaths` に一致 → そのまま下へ（404 を維持）。
3. パス末尾が `ignoreExtensions` の拡張子を持つ → そのまま下へ（静的 404 を維持）。
4. `Accept` ヘッダが HTML を許容しない（`application/json` のみ等）→ そのまま下へ
   （`*/*` や空は HTML 許容とみなす）。
5. 下流ハンドラを呼び、`NotFoundException` が投げられた場合のみ SPA シェル（200）を返す。
   - 既存の通常ルート・静的テンプレート（M17）・API が応答できた場合はその応答を優先。
   - `POST /dashboard` 等の非 GET は 404 のまま。
   - API の 404 は JSON 404 のまま。
6. シェル返却時は `Content-Type: text/html; charset=UTF-8`、`Cache-Control: no-cache`（既定）。
   `initialData` を返す拡張フック（`Spa::render()` 呼び出し）はカスタムミドルウェアで可能。

### 実装タスク

- [x] `src/Spa/Spa.php`（シェル描画、boot データ、XSS 安全な JSON 埋め込み、CSP nonce、アセット解決）
- [x] `src/Spa/SpaFallbackMiddleware.php`（PSR-15、Accept/API/拡張子/メソッド判定、NotFound のみフォールバック）
- [x] `src/Spa/ManifestResolver.php`（oikaze / vite マニフェスト、imports グラフ重複除去）
- [x] `Application` の `spa` 設定対応（`Spa` 登録・ミドルウェア自動追加・`$app->spa`）
- [x] シェル: 内蔵簡易シェル＋`shellView` カスタム PHP テンプレート（`$boot`/`$bootJson`/`$*Tags` を受ける）
- [x] テスト: `tests/Unit/SpaServerTest.php` 10 件
- [x] ドキュメント: `document/04-middleware-http.md` / `08-view-tailwind.md` / `16-getting-started.md`

### 受け入れ条件

1. `spa` 有効時、`GET /items/1`（Accept: text/html）が SPA シェルを 200 で返し、
   boot JSON に CSRF トークン・ロケール・ユーザー・flash・ルートが含まれる
2. `GET /api/missing`・`POST /items`・`GET /assets/missing.js`・`Accept: application/json` は SPA に吸われず 404 のまま
3. 既存の MVC ルート・静的テンプレートの応答は優先され、SPA フォールバックに置き換わらない
4. `</script><script>alert(1)</script>` 等の値を初期データに含めてもシェルが壊れず XSS が発生しない
5. oikaze 形式 / Vite 形式のマニフェストと devServer のタグ出力が切り替わる。CSP nonce が script/link に付く
6. CSRF ヘッダを使った SPA からの POST が `CsrfMiddleware` を通過する
7. テスト全緑・PHPStan level 8 エラーゼロ

### 実装メモ

- 新設: `src/Spa/{Spa,SpaFallbackMiddleware,ManifestResolver,SpaRuntimeAsset}.php`＋
  `assets/spa/oikaze-spa.js`（ESM＋`window.OikazeSpa`、boot 読取/mount ヘルパの最小版。本格ルータは M33）。
- `Spa::boot()` は url/route/locale/csrf（`csrf_token` 属性 → `_csrf`/`X-CSRF-Token`）/user
  （`userAttributes` 既定 `['id','name']` のみ、scalar 限定）/flash（`getAllFlashes(false)`）/
  routes/initialData/config を JSON_HEX_* で埋め込み（受け入れ条件 1・4：XSS テストで
  `</script>…` ブレイクアウト不可と値の完全性を検証）。
- フォールバック規則（受け入れ条件 2・3）: acceptsAsShell() — GET/HEAD・apiPrefixes/ignorePaths・
  ignoreExtensions・Accept 判定。アップストリーム応答優先・NotFound のみシェル化。
  単体テストでは非対象リクエストの NotFound がパイプラインへ伝播することを含めて検証。
- アセット（受け入れ条件 5）: ManifestResolver は oikaze 形式（scripts/styles/preload）と
  vite 形式（entry の imports グラフ追跡・重複除去）に対応。不在/壊れは警告ログ＋空（500 にしない）。
  `devServer` は `@vite/client`＋エントリの module タグ。`cspNonce` は boot/link/script へ付与
  （`AssetManager` 併用時は runtime JS もハッシュ付き URL・nonce 対象）。
- 受け入れ条件 6（CSRF）は boot の `csrf.header` が `CsrfMiddleware` 既定の `X-CSRF-Token` と一致する
  ことで接続する（Header 送信の挙動自体は M4 の CsrfMiddleware テストで担保）。

---

## M33: SPA クライアントランタイム / アセット — **✅ 完了（2026-12-20）**: 451 tests / 2380 assertions（＋Node `--test` 16 件）、phpstan 0（Redis 1 件 skip）。

### 目的

依存なしの ES Module ランタイムで、ルーティング・API 通信・データ読み込み・画面マウントを提供する。
React/Vue 等を使う場合もマウント関数を差し替えるだけで共存できる。

### スコープ / API

#### 配布・アセット

- ソース: `assets/spa/oikaze-spa.js`（ES2020、外部依存なし、`eval` 不使用）。
- `Oikaze\Spa\SpaRuntimeAsset extends AssetBundle`:
  - `basePath` はフレームワークの `assets/spa`、`js = ['oikaze-spa.js']`
  - `Spa::assets()` が `AssetManager::ensure([SpaRuntimeAsset::class])` でハッシュ付き URL を取得
  - ユーザーアプリのエントリは `<script type="module">` で読み込み、`window.OikazeSpa` または
    `import { createApp } from '/assets/oikaze-spa-xxxx.js'` の両方をサポート
    （グローバル公開 + `export`）。
- ランタイム更新時もコンテンツハッシュでキャッシュバスティングされる。

#### クライアント API（グローバル `OikazeSpa` / ESM exports）

```js
import { createApp, createRouter, createApiClient, createStore, boot } from '/assets/oikaze-spa.js';

const app = createApp({
  mount: '#oikaze-app',
  routes: [
    { path: '/', name: 'home', render: renderHome },
    {
      path: '/items/:id',
      name: 'item.show',
      loader: async ({ params, api }) => api.get(`/api/items/${params.id}`),
      render: renderItem,
    },
    { path: '*', name: 'not-found', render: renderNotFound },
  ],
  // beforeEach(to) { ... return false | '/login' },
  // afterEach(to, from) { ... },
  // scrollRestoration: true,
});

app.start();
```

- **ルーター**:
  - History API（`pushState` / `replaceState` / `popstate`）、`basePath` 対応
  - パターン: 静的セグメント、`:param`、ワイルドカード `*`（404 フォールバック）
  - クエリ文字列パース（`URLSearchParams`、`to.query`）、ハッシュ
  - リンクインターセプト: 同一オリジン `a[href]` のクリックを横取り（modifier キー / `target` / `download` /
    `data-spa-reload` は除外）、`data-spa-link` 明示も可
  - プログラム遷移: `app.navigate(path, { replace, state })`、`app.back()`、`app.current()`
  - ナビゲーションガード: `beforeEach`（`false` で中止、文字列でリダイレクト）、`afterEach`
  - `loader` の結果を `render({ el, params, query, data, api, navigate, boot, signal })` に渡す。
    `AbortController` で遷移キャンセル時の旧リクエストを中断
  - スクロール復元・`history.state` 保持・`document.title` / `meta[name=description]` 更新ヘルパ
  - イベント: `window` に `oikaze:route:start` / `oikaze:route:end` / `oikaze:route:error` を dispatch
  - `render` の戻り値が関数ならクリーンアップとして遷移時に呼ぶ（フレームワークの unmount 用）
- **API クライアント** `createApiClient(options)`:
  - `get/post/put/patch/delete(url, { query, body, headers, signal })`
  - JSON 送受信（`Accept: application/json`、`Content-Type: application/json`）、FormData も可
  - boot の CSRF トークンを `csrf.header` に自動付与、`credentials: 'same-origin'`
  - レスポンス: `2xx` は JSON（空なら null）、非 `2xx` は `ApiError { status, data, headers }` を throw
  - `setHeader` / `onRequest` / `onResponse` / `onError` フック、タイムアウト（`AbortController`）
  - `OikazeSpa.api`（既定インスタンス）でグローバル利用可能
- **起動データ**:
  - `boot()` が `#oikaze-boot` の JSON をパースして返す（`textContent` を `JSON.parse`、実行しない）
  - `createApiClient` は自動で boot の csrf / config を参照
- **ストア（任意・軽量）**:
  - `createStore(initial)` — `get()` / `set(next)` / `update(fn)` / `subscribe(listener)`
  - ルート間で共有する UI 状態（テーマ・通知など）向け。大規模状態管理は外部ライブラリに委譲
- **フォーム補助**:
  - `serializeForm(form)`（`FormData` → object）
  - `submitForm(form, { api, method, url })` — CSRF 自動付与、API エラー時に `ApiError.data`（バリデーションエラー）を返す
- **フレームワーク共存**:
  - `render(ctx)` 内で React/Vue/Svelte 等をマウントし、戻り値でアンマウント関数を返す例をドキュメントに記載
  - 既存 MVC ページへのリンクは `data-spa-reload` またはサーバー遷移で共存可能

### 実装タスク

- [x] `assets/spa/oikaze-spa.js`（ルーター、API クライアント、boot、ストア、フォーム補助）
- [x] `src/Spa/SpaRuntimeAsset.php`（AssetBundle、AssetManager 配信・ハッシュ URL）
- [x] `Spa::assets()` との連携（ランタイム → エントリ順にシェルへ出力）
- [x] JS 単体テスト（Node `--test`、Node 不在環境では PHPUnit がスキップ）:
      tests/js/spa-runtime.test.mjs — ルートマッチング、クエリ、pushState/popstate、ガード/リダイレクト、
      loader/Abort、API クライアントの CSRF ヘッダ・エラー・クエリ、ストア、submitForm
- [x] PHP テスト: ランタイムアセットの配信・ハッシュ URL・シェルにランタイムが含まれること（SpaRuntimeTest 5 件）
- [x] ドキュメント: `document/20-spa-plan.md` の利用例、`document/08-view-tailwind.md`（フレームワーク共存）

### 受け入れ条件

1. npm / バンドラなしでも `OikazeSpa` ランタイムが配信され、シェルから読み込める
2. ルーターで `/`・`/items/1`・未知パスの 404 が動作し、リンククリック・戻る/進む・直接 URL 遷移が一致する
3. `loader` の結果が `render` に渡り、遷移中断時に `AbortController` が中断される
4. API クライアントが boot の CSRF トークンを自動付与し、非 2xx で `ApiError` を投げる
5. `beforeEach` の `false` / リダイレクト、`afterEach`、スクロール復元、title 更新が動作する
6. ランタイムは `eval` / `new Function` / インラインスクリプト必須の機能を持たない（CSP 互換）
7. JS テスト（Node がある環境）と PHPUnit・PHPStan level 8 がすべて緑

### 実装メモ（M33）

- `assets/spa/oikaze-spa.js`: ESM＋`window.OikazeSpa` の両公開。`boot()` / `mount()` /
  `createStore()` / `createApiClient()`＋`ApiError` / `serializeForm()` / `submitForm()` /
  `createRouter()`＋`createApp()` ファサード。ルーターは History API（`basePath` 対応・静的/`:param`/
  `*` の最初一致・`matchRoute()` はクエリ文字列を除去）・リンク横取り（`data-spa-reload`/`target`/
  `download`/修飾キー除外）・`pushState`/`replaceState`/`popstate`・`beforeEach`（false＝中止/
  文字列＝リダイレクト）・`afterEach`・`loader` に `{params, query, api, boot, signal}` を渡し
  次の遷移で中断（AbortController）・`render` が関数を返したらアンマウント用 cleanup・
  `oikaze:route:start/end/error` イベント・title 更新ヘルパ。
- テスト容易性: Node でも動くようブラウザ API はレイazy ガードし、History へはテストシーム
  （`_goWithHistory(history, path)` / `_handlePopstate(history)`・`boot` は `createApiClient({boot})` で注入）。
- PHP テストは `node --version` 無し環境で `markTestSkipped`、有り環境で `node --test` の成否を検証。
- 受け入れ条件 6（CSP 互換）はソース文字列の `eval(` / `new Function` / `document.write` 不在テストで担保。

---

## M34: Soyokaze SPA 生成 + デモ — **✅ 完了（2026-12-20）**: 467 tests / 2457 assertions（＋Node --test 16 件）、phpstan 0（Redis 1 件 skip）。**Phase 3 完了**。

### 目的

`bin/oikaze new --spa` / `bin/oikaze soyokaze spa` で M32/M33 を使う SPA アプリを即生成し、
`example/spa/` で実 HTTP 動作を検証する。

### スコープ / API

#### `Oikaze\Soyokaze\SpaGenerator`

```php
final class SpaGenerator
{
    public function __construct(?TemplateLoader $loader = null);

    /**
     * @param array{
     *   out?: string,          // アプリルート（既定 'app'）
     *   namespace?: string,    // アプリ基底名前空間（既定 'App'）
     *   apiPrefix?: string,    // 既定 '/api/v1'
     *   preset?: 'vanilla'|'vite', // 既定 'vanilla'
     *   mountId?: string,      // 既定 'oikaze-app'
     * } $options
     * @return list<GeneratedFile>
     */
    public function generate(array $options = []): array;

    /** Application config に追加する 'spa' 設定スニペットを返す */
    public function configSnippet(array $options = []): string;
}
```

生成物（`preset=vanilla`）:

```
app/
├─ views/spa/app.php                 # カスタマイズ可能なシェル（boot/アセットを含む）
├─ resources/js/
│  ├─ app.js                         # createApp + ルート定義
│  └─ pages/{home,about,not-found}.js
├─ controllers/api/HealthController.php  # GET /api/v1/health → {ok, time}
└─ assets/css/spa.css                # Tailwind エントリ（@import "tailwindcss"）
```

- `preset=vite` を指定した場合は上記に加えて `package.json` / `vite.config.js` / `.gitignore` の
  ビルド設定例を生成し、`manifestFormat: 'vite'` の設定スニペットを出力する。
  - Node 依存は任意。`vanilla` は Node 不要で AssetManager のみで動作。
- 生成されるルート: `/`（Home）、`/about`（About）、`*`（Not Found）。
  Home で `/api/v1/health` を fetch して表示（API と SPA の連携例）。
- `apiPrefix` は設定スニペットの `pathPrefixes`（`UrlResolver`）と `Spa` の `apiPrefixes` の両方に反映。
- DB 接続不要。`ModuleGenerator` と同様に `TemplateLoader` を共有し、アプリ側テンプレートで上書き可能。

#### コマンド統合

- `NewCommand`:
  - `--spa`（または `--spa=vite`）オプション。アプリ雛形＋ SPA 雛形を生成し、
    `front-controller.tpl` に `'spa' => [...]` 設定と `SpaFallbackMiddleware`（または `spa` 設定による自動追加）を埋め込む。
  - `--module` と併用可能（SPA シェルとモジュール API の共存）。
- `SoyokazeCommand`:
  - `soyokaze spa --out=app --namespace=App [--api-prefix=/api/v1] [--preset=vanilla|vite] [--force]`
  - 既存アプリへ SPA 雛形のみ生成し、`'spa'` 設定・`SpaFallbackMiddleware` 追加のスニペットを出力。
- テンプレート: `templates/soyokaze/spa/{shell,app-js,home-js,about-js,not-found-js,health-controller,tailwind-entry,package-json,vite-config}.tpl`
- i18n: `src/Support/Messages/{ja,en}.php` に usage / 設定スニペット / next steps を追加。

#### デモアプリ `example/spa/`

- `example/spa/`:
  - `index.php` / `router.php` / `public/`（`public/index.php`、ビルド済み or 配信アセット）
  - API: `GET /api/items`（SQLite または固定配列）、`POST /api/items`（CSRF 検証付き）、`GET /api/items/{id}`
  - SPA シェル + クライアントルート `/`（一覧 + 追加フォーム）、`/items/:id`（詳細）、`*`（Not Found）
  - ディープリンク `/items/1` の直接アクセス・リロードでシェル 200、API 404 は JSON 404
- 機能テスト `tests/Functional/SpaDemoAppTest.php`:
  - ビルトインサーバで実際に HTTP 検証（シェル、ディープリンク、API GET/POST、CSRF 403→ヘッダ付与で通過、
    `/api/missing` 404、静的アセット）
  - 生成された JavaScript / PHP の lint

### 実装タスク

- [x] `src/Soyokaze/SpaGenerator.php` と `templates/soyokaze/spa/*.tpl`
- [x] `NewCommand --spa`（`--module` 併用、front-controller へ `'spa' => [...]` 埋め込み、不正 preset は exit 2）
- [x] `SoyokazeCommand spa` サブコマンドと設定スニペット出力（DB 不要、`--preset`/`--api-prefix`/`--mount-id`）
- [x] `example/spa/` デモアプリ + `tests/Functional/SpaDemoAppTest.php` 8 件
- [x] テスト: `tests/Unit/SpaGeneratorTest.php` 8 件（生成・lint・vite preset・スニペット・force/skip・不正オプション・new --spa E2E）
- [x] ドキュメント: `document/16-getting-started.md` / `11-soyokaze.md` / `15-roadmap.md` / `20-spa-plan.md` 更新
- [ ] オプション（Serializer 例）: 将来課題 — デモは固定配列 API（Serializer の併用例は M29 テスト参照）

### 受け入れ条件

1. `bin/oikaze new SpaApp --namespace=SpaApp --spa` で SPA 雛形付きアプリが生成され、
   `composer dump-autoload` 後に `/` とディープリンク `/items/1` がシェルを返し、API `/api/v1/health` が JSON を返す
2. `bin/oikaze soyokaze spa --out=app --namespace=App` で既存アプリへ SPA 雛形のみ追加でき、
   出力された設定スニペット適用後に動作する（DB 設定不要）
3. `--spa=vite` / `--preset=vite` で Vite 用設定ファイルと `manifestFormat: 'vite'` のスニペットが生成される
4. `example/spa/` の機能テストで、ディープリンク・クライアントルーティング用シェル・API・CSRF・404・静的アセットが実 HTTP で検証される
5. `--force` で上書き、未指定時は既存ファイルをスキップ。生成 PHP/JS は lint を通過する
6. テスト全緑・PHPStan level 8 エラーゼロ

### 実装メモ（M34）

- 新設: `src/Soyokaze/SpaGenerator.php`、`templates/soyokaze/spa/` 10 tpl（shell/app-js/page-{home,about,
  not-found}/health-controller/spa-css/spa-asset-class/package-json/vite-config）。
- `Spa` 基盤（M32）に `bundles` 設定を追加（vanilla 配信: アプリバンドルの JS/CSS をハッシュ URL で
  スクリプト/スタイルへ結合・runtime の後に emit）＋shellView へ ready-made `$bootTag` を公開。
  ランタイム（M33）は render() の文字列結果を `mount()` に自動適用し `route.wire` フックを呼ぶ。vanilla のページは `window.OikazeSpaPages` レジストリ方式（相対 import 不可のフラット配信に対応）。
- デモ `example/spa/`: REST `ItemsController`（固定配列 GET 一覧/詳細 + POST はデモ自身がセッションの
  CSRF トークンを検証 — `/api/` は CsrfMiddleware 免除パスのため boot の token↔`X-CSRF-Token` の
  フローを明示的に実演）+ HealthController + JSON ボディ解析。機能テスト 8 件
  （シェル/ディープリンク/カスタムシェル/アセット順・API 200/404/health・CSRF 403↔201・
  POST 透過性/`Accept` 判定）。
- `new --spa` は `front-controller.tpl` の `%SPA_CONFIG%` プレースホルダに設定を埋め込み
  （`%MODULES_CONFIG%` と併存）。`soyokaze spa` は i18n スニペットを出力。

---

## リスクと対応

| リスク | 対応 |
|---|---|
| SPA フォールバックが API 404 や静的 404 を飲み込む | API prefix / 拡張子 / HTTP メソッド / Accept の4条件で必ず除外し、テストで固定 |
| 起動データの XSS | `JSON_HEX_*` エンコード + 実行されない `application/json` スクリプトタグ。ユーザー属性は許可リスト |
| CSP との衝突 | 外部ランタイム + 非実行 JSON。`cspNonce` 対応。`eval` 不使用。devServer は本番と分離 |
| JS フレームワーク非依存の維持 | 標準ランタイムはルーター/通信/ローダに限定し、描画は `render(ctx)` に委譲。React/Vue 共存例を文書化 |
| Node 依存の増加 | `vanilla` プリセットは Node 不要。Vite は任意。JS テストは Node 不在時にスキップ |
| API 設計との不整合 | M29 の Serializer / REST 規約を利用。エラーは `ApiError` で統一し、既存の JSON エラー応答に合わせる |
| 既存 MVC アプリへの影響 | `'spa'` 未設定時は一切挙動を変えない。既存ルート・静的テンプレート優先をテストで保証 |

## 将来拡張（スコープ外メモ）

- SSR / ハイドレーション（サーバー側で初期 HTML を生成しクライアントで引き継ぐ）
- SPA 用の named route 生成（`UrlResolver` の createUrl 結果を boot に含める）/ 型付きルートヘルパ
- PWA（Service Worker / manifest.json 生成）
- 認証トークン（Bearer）によるクロスオリジン SPA モード

## 更新対象ドキュメント（実装時）

- 新規: `document/21-spa.md`（利用ガイド。本計画は設計・ロードマップとして維持）
- 既存: `document/03-routing.md` / `04-middleware-http.md` / `08-view-tailwind.md` /
  `11-soyokaze.md` / `15-roadmap.md` / `16-getting-started.md`
