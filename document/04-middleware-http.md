# 04. HTTP層・ミドルウェア（Laravel 風 × PSR-15）

## 目的
PSR-7/15 ベースの Request/Response パイプラインを実装し、
Laravel 風の middleware 機能を提供する。

## Request / Response 派生クラス
```php
namespace Oikaze\Web;

class Request extends \Nyholm\Psr7\ServerRequest {
    // ヘルパー
    public function get(string $key, mixed $default = null): mixed;   // GET
    public function post(string $key, mixed $default = null): mixed;  // POST
    public function ip(): ?string;
    public function isAjax(): bool;
    public function isSecure(): bool;
    public function csrfToken(): string;   // 13-security 参照
}
class Response extends \Nyholm\Psr7\Response {
    public function redirect(string $url, int $status = 302): static;
    public function json(mixed $data): static;
    public function content(mixed $s): static; // html
}
```

## ミドルウェアパイプライン
```php
namespace Oikaze\Web;

class MiddlewarePipeline {
    public function pipe(object|callable $middleware): static;  // PSR-15 / Laravel風クロージャ / クラス
    public function handle(ServerRequestInterface $req): ResponseInterface;
}
```

## Laravel 風の簡便さ（独自基底クラス）
```php
namespace Oikaze\Web;

abstract class Middleware implements MiddlewareInterface {
    // Laravel風: 順次 pipe() 時に handle() メソッドを検出
    final public function process(ServerRequestInterface $request, RequestHandlerInterface $next): ResponseInterface {
        $this->setNextHandler($next);
        return $this->handle($request);  // 中で $this->next($request) を呼ぶ
    }
    abstract public function handle(ServerRequestInterface $request): ResponseInterface;
    protected function next(ServerRequestInterface $request): ResponseInterface;
}
```

## 3 通りの記法を許す
```php
'components' => ['middlewares' => [
    AuthMiddleware::class,                            // PSR-15クラス（handle()あり）
    fn($req, $next) => $next->handle($req),
    'CorsMiddleware' => ['origins' => ['*']],         // 設定付きクラス定義
]]
```

## アプリ／アクションの二段構成
- **アプリ全体**: `WebApplication` 起動直後にグローバルパイプライン構築（`Application::middlewares`）。
- **コントローラ単位**: `Controller::behaviors()` の `'as xxx' => middleware定義`（ Yii2 構文を middleware に転用）。
  ルーターがコントローラ解決 → behaviors のミドルウェアを「アクション実行ハンドラ」の外側に包む → ディスパッチ。
- 順序: 定義順に実行（外側ほど前）。

## 内蔵ミドルウェア（初回から）
- `CsrfMiddleware`, `SessionMiddleware`, `CorsMiddleware`, `HttpBasicAuth`（API確認用）, `TrailingSlash`, `XFrameOptions`

## HTTP / REST 補助ミドルウェア（M29）

Application `middlewares` 設定に組み込める PSR-15 ミドルウェアを追加:

```php
'middlewares' => [
    ['class' => Oikaze\Web\SecurityHeadersMiddleware::class,      // nosniff / X-Frame-Options / Referrer-Policy
     'headers' => ['Content-Security-Policy' => "default-src 'self'"]],
    ['class' => Oikaze\Web\CorsMiddleware::class,                 // プリフライト(OPTIONS)+実際の応答にヘッダ付与
     'allowedOrigins' => ['https://spa.example.com'], 'allowCredentials' => true, 'maxAge' => 86400],
    ['class' => Oikaze\Web\RateLimiterMiddleware::class,           // 固定ウィンドウ。M19 Cache 済なら共有
     'limit' => 100, 'windowSeconds' => 60, 'bucket' => 'api', 'identity' => 'ip'],
    ['class' => Oikaze\Web\ApiVersionMiddleware::class,            // Accept-Version / vnd.*+json / ?version= → apiVersion 属性
     'supported' => ['v1', 'v2']],
]
```

- **RateLimiter**: 超過時は RFC 9457 風 JSON の 429 ＋ `Retry-After`、常時
  `X-RateLimit-Limit/Remaining/Reset`。`identity` は `ip`（REMOTE_ADDR）または `user`
  （`user_id`/`identity_id` 属性 → IP）。`except` でパス除外。Cache 未設定時はプロセス内ストア。
- **CORS**: `allowedOrigins`（`*` 可）・`allowedMethods` / `allowedHeaders` / `exposedHeaders` /
  `allowCredentials` / `maxAge`、`except` 除外。許可されないプリフライトは 403。
- **セキュリティヘッダ**: 既定 3 ヘッダ（nosniff・DENY・strict-origin-when-cross-origin）。
  `headers` 設定で上書き・追加（既存ヘッダは上書きしない。null で無効化）。

## REST 補助クラス（M29）

- `Oikaze\Web\Serializer` — `fields`（ホワイトリスト）/ `exclude` / `expand`（関連展開）/ `extra-fields`
  （`getXxx()` 値）。`Serializer::forRequest($request, ?string $baseResource)` はクエリパラメータ
  `?fields=…&exclude=…&expand=…&extra-fields=…` を読む（baseResource を渡すとその静的
  `toArray()` が基本変換を担い、生成 REST のホワイトリスト資産を活かせる）。expand は fields 外で常に付く。
- `Oikaze\Web\ApiVersion` / `ApiVersionMiddleware` — `Accept-Version` ヘッダ →
  `application/vnd.<vendor>.vN+json` → `?version=` の優先順。未サポート明示時は 406。
  バージョンは `apiVersion` リクエスト属性として参照可能。
- `Oikaze\Web\ContentNegotiator` — `Accept` の q 値順解析。`Controller::negotiate(['json','html'])`
  ヘルパ付き（`ContentNegotiator::typeOf()` でフォーマット→メディアタイプ）。
- `Oikaze\Web\HttpCache` — `etag($data)` 生成、`withValidators()`（ETag/Last-Modified）、
  `notModified()`/`shortCircuit()`（If-None-Match は W/ 接頭辞・リスト対応、If-Modified-Since）→ 304。
- `Controller::withPagingHeaders($response, $request, $page, $perPage, $total)` — `X-Total-Count` と
  RFC 8288 `Link`（first/prev/next/last、既存クエリを保持して page/per-page を書き換え）。

## SPA フォールバック（M32）

`Oikaze\Spa\SpaFallbackMiddleware`（PSR-15）は未解決の GET(HTML) リクエストを SPA シェルで
応答する。Web Application は `'spa' => [...]` 設定時に `Oikaze\Spa\Spa` を `$app->spa` として
登録し、このミドルウェアをパイプライン末尾へ自動追加（`'spa' => false` で無効）:

```php
config: [
    'spa' => [
        'mountId' => 'oikaze-app',
        'title' => 'My App',
        'manifest' => __DIR__ . '/public/build/manifest.json',  // or 'devServer' => 'http://localhost:5173'
        'ignorePaths' => ['/soyokaze'],
    ],
],
```

シェルへ吸われないリクエスト（404 を維持）:
- `GET`/`HEAD` 以外（POST /items など）
- `apiPrefixes`（既定 `/api`）・`ignorePaths` で始まるパス
- `ignoreExtensions`（js/css/png/…）の拡張子パス（assets 404 の維持）
- `Accept` が HTML を許容しない（application/json のみ）。`*/*` や無指定は HTML 許容扱い

既存の MVC ルート・静的テンプレート（M17）の応答が正常ならそちらが優先される。ダウンストリームが
`NotFoundException` を投げたときだけ `Spa::render()` のシェル（200 / no-cache）を返す。

## 実装タスク
- [ ] Request/Response 派生クラス
- [ ] MiddlewarePipeline（3記法対応、PSR-15 との相互運用）
- [ ] Laravel 風基底 Middleware
- [ ] Controller::behaviors からアクション単位 pipeline 構築
- [ ] 内蔵ミドルウェア 5種

## 受け入れ条件
- グローバル → コントローラ → アクションの3層パイプラインが設定順どおりに通る
- `fn($req, $next)` 形式がそのまま動く

## Request / UploadedFile / Cookie 補助（M23 実装済み）

- `Oikaze\Web\Request` — PSR-7 `ServerRequestInterface` のアクセサラッパ:
  `Request::from($psr)` / `Request::current()`（`Application::handle()` の実行中のみ有効。終了時に元へ復元）、
  `query(name, default)` / `post(name, default)` / `input(name, default)`（body → query の順）/
  `method()` / `isGet()` / `isPost()` / `isAjax()`（`X-Requested-With` と `_ajax=1`）/
  `header(name, default)` / `cookie(name, default)` / `path()` / `url()` / `body()`（seekable は rewind）
- `Oikaze\Web\UploadedFile` — PSR-7 `UploadedFileInterface` のラッパ:
  `fromUploadedFile($file)` / `fromRequest($request, $name)`（配列は先頭要素）/
  `getName()` / `getExtension()` / `getSize()` / `getMimeType()` / `getError()` / `saveAs($path)` /
  `validate(['extensions' => [...], 'mimeTypes' => ['image/*'], 'minSize' => ..., 'maxSize' => ...])`
- `Oikaze\Web\Cookie` — `name` / `value` / `expires`（int|DateTime|null）/ `path` / `domain` / `secure` / `httpOnly` /
  `sameSite`、`toHeaderValue()` で Set-Cookie 文字列化（値は rawurlencode）
- `Oikaze\Web\Cookies` — `Cookies::set(ResponseInterface, Cookie)`（`withAddedHeader('Set-Cookie', ...)`）、
  `setMany(...)`、`get(ServerRequestInterface, $name, $default)`、`expire($name)`（期限切れ Cookie）
- `RequestFactory::fromGlobals()` は Nyholm `ServerRequestCreator` 経由で `$_FILES` をアップロードファイルとして取り込む

## Debug Toolbar(M42 実装済み)

`debug=true` のとき Web\Application が自動で `Oikaze\Web\DebugToolbar` をミドルウェア末尾に
追加(`'debug' => false` なら何もしない):

- HTML 応答(text/html)には `<details>` ベースのフッターツールバー(Oikaze debug — 経過 ms / SQL クエリ数+時間)
  を `</body>` 直前(なければ末尾)へ注入。フレームワーク CSS 非依存・CSP `cspNonce` 対応。
- それ以外(JSON/API)は `X-Debug-Route` / `X-Debug-Sql` / `X-Debug-Memory` / `X-Debug-Events` /
  `X-Debug-Elapsed-Ms` 等のヘッダのみ。
- パネル: 現 route(controller::action。resolve 不能なら unresolved)、SQL 回数/合計時間
  (`Connection::getQueryCount()/getQueryTime()` — M42 で elapsed 計測を追加)、ピークメモリ、
  発火イベント数(`EventDispatcher::$dispatchCount`)、セッションフラッシュ、`OIKAZE_*` env。

## Storage 公開ミドルウェア(M46 実装済み)

`Oikaze\Storage\StorageMiddleware` — `/storage/*` → `storage/public/*` を配信
(traversal ガード・404 応答・拡張子別 MIME)。`middlewares` に登録して使用:

```php
'middlewares' => [new Oikaze\Storage\StorageMiddleware(__DIR__ . '/storage')],
Storage::configure(['local' => __DIR__ . '/storage']);  // index.php で一度
```

- 私的ファイル(`storage/app` 等の `public/` 以外)は物理パスからのみアクセス可能。
- `UploadedFile::storeAs('public/avatars/u.jpg')` → `Storage::url(...)` は `/storage/avatars/u.jpg`。
