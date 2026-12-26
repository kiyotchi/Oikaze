# Oikaze\Web

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| AccessControl | class | PSR-15 access control middleware (M20, Yii2 AccessControl style) |
| AjaxValidation | class | Yii2 `enableAjaxValidation` equivalent (M16) |
| ApiVersion | class | API versioning helper (M29). Resolution order: 1. `Accept-Version: vN` header 2. structured `Accept` media range: `application/vnd.oikaze.vN+json` 3. `?version=vN` query parameter 4. $default |
| ApiVersionMiddleware | class | Resolves the API version (M29) and exposes it as the `apiVersion` request attribute; unsupported explicit versions yield 406 |
| Application | class | Oikaze web application: config -> DI container -> middleware pipeline -> controller dispatch |
| AssetsMiddleware | class | Serves published asset files ({@see \Oikaze\Assets\AssetManager}) from the runtime directory for a given URL prefix |
| BearerTokenMiddleware | class | Bearer-token API authentication: `Authorization: Bearer {token}` is matched against `IdentityInterface::findIdentityByToken()`. Requires `bearerIdentityClass` (registered through the DI container) |
| CallbackStream | class | A read-only PSR-7 stream fed by a generator (for SSE / streaming responses). Each string the generator yields becomes available via read() |
| Captcha | class | GD-free CAPTCHA helper (M26). Renders an inline SVG with a distorted code and stores the expected answer in the session (or a per-process store when no session is available, e.g. CLI tests) |
| ContentNegotiator | class | Accept header parsing (M29): |
| Controller | abstract class | Base controller. Actions are public `actionXxx()` methods |
| Cookie | class | Cookie value object (M23) with Set-Cookie header serialization |
| Cookies | class | Cookie response/request helpers on top of PSR-7 (M23) |
| CorsMiddleware | class | CORS middleware (M29): allows origins/methods/headers, answers preflight `OPTIONS` requests (detected by the Access-Control-Request-Method header) |
| CsrfMiddleware | class | Double-submit CSRF protection backed by the session. GET requests receive the token via the `csrf_token` request attribute; unsafe methods must present it (body field or header) or get 403 |
| DebugToolbar | class | Debug footer toolbar (M42). Registerable only while debugging: |
| ErrorHandler | class | Converts uncaught exceptions into responses: HTML error pages (debug shows a trace) or RFC 9457 Problem Details for JSON clients |
| GridEditTrait | trait | GridView セル編集モーダル(M62)の保存処理 — `POST {route}/update` の本体。 |
| Html | class | HTML generation helpers. All values taken from user input must pass through {@see Html::encode()}; raw output requires explicit care |
| HttpCache | class | HTTP caching helpers (M29): ETag / Last-Modified generation and 304 short-circuits driven by If-None-Match / If-Modified-Since |
| MaintenanceModeMiddleware | class | Maintenance mode (M44): when the down-file written by `bin/oikaze down` exists, every request is answered with 503 (Retry-After + message) |
| MiddlewarePipeline | class | PSR-15 middleware pipeline |
| RateLimiterMiddleware | class | Fixed-window rate limiter (M29). Counters live in a M19 Cache; without one a per-process store is used (fine for tests, per-worker in production) |
| Request | class | Convenient accessor wrapper around a PSR-7 ServerRequestInterface (M23) |
| RequestFactory | class | Server request creation from PHP super-globals, on top of Nyholm PSR-7 |
| RequestIdMiddleware | class | Assigns (or forwards) a X-Request-Id for correlation in logs |
| RestController | interface | Marker interface for controllers that implement REST semantics: |
| SecurityHeadersMiddleware | class | Adds security headers to every response (M29); existing headers are kept |
| Serializer | class | Model → array serializer with REST-friendly controls (M29): |
| SessionMiddleware | class | Starts the session and wires it (and `user`) as request attributes. Identity restore (incl. auto-login) happens here too |
| TwoFactorMiddleware | class | The second step of TOTP 2FA login (M30). Users whose identity carries a non-empty `two_factor_secret` must pass the code check once per session: |
| UploadedFile | class | Uploaded file wrapper with validation/save helpers (M23) |
| Url | class | URL generation helper (M21), Yii2 `Url::to()` style |
| UrlResolver | class | Resolves a URL path into controller class / action / parameters and builds URLs from routes (M21: rules / suffix / createUrl / parseRequest) |
| UrlRule | class | Yii2-style URL rule (M21) |
| View | class | Renders PHP view files similar to Yii2's View: explicit parameters, layouts, registered meta/css/js/asset bundles |
