# Oikaze\Web

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [AccessControl](./Web/AccessControl.md) | class | PSR-15 access control middleware (M20, Yii2 AccessControl style) |
| [AjaxValidation](./Web/AjaxValidation.md) | class | Yii2 `enableAjaxValidation` equivalent (M16) |
| [ApiVersion](./Web/ApiVersion.md) | class | API versioning helper (M29). Resolution order: 1. `Accept-Version: vN` header 2. structured `Accept` media range: `application/vnd.oikaze.vN+json` 3. `?version=vN` query parameter 4. $default |
| [ApiVersionMiddleware](./Web/ApiVersionMiddleware.md) | class | Resolves the API version (M29) and exposes it as the `apiVersion` request attribute; unsupported explicit versions yield 406 |
| [Application](./Web/Application.md) | class | Oikaze web application: config -> DI container -> middleware pipeline -> controller dispatch |
| [AssetsMiddleware](./Web/AssetsMiddleware.md) | class | Serves published asset files ({@see \Oikaze\Assets\AssetManager}) from the runtime directory for a given URL prefix |
| [BearerTokenMiddleware](./Web/BearerTokenMiddleware.md) | class | Bearer-token API authentication: `Authorization: Bearer {token}` is matched against `IdentityInterface::findIdentityByToken()`. Requires `bearerIdentityClass` (registered through the DI container) |
| [CallbackStream](./Web/CallbackStream.md) | class | A read-only PSR-7 stream fed by a generator (for SSE / streaming responses). Each string the generator yields becomes available via read() |
| [Captcha](./Web/Captcha.md) | class | GD-free CAPTCHA helper (M26). Renders an inline SVG with a distorted code and stores the expected answer in the session (or a per-process store when no session is available, e.g. CLI tests) |
| [ContentNegotiator](./Web/ContentNegotiator.md) | class | Accept header parsing (M29): |
| [Controller](./Web/Controller.md) | abstract class | Base controller. Actions are public `actionXxx()` methods |
| [Cookie](./Web/Cookie.md) | class | Cookie value object (M23) with Set-Cookie header serialization |
| [Cookies](./Web/Cookies.md) | class | Cookie response/request helpers on top of PSR-7 (M23) |
| [CorsMiddleware](./Web/CorsMiddleware.md) | class | CORS middleware (M29): allows origins/methods/headers, answers preflight `OPTIONS` requests (detected by the Access-Control-Request-Method header) |
| [CsrfMiddleware](./Web/CsrfMiddleware.md) | class | Double-submit CSRF protection backed by the session. GET requests receive the token via the `csrf_token` request attribute; unsafe methods must present it (body field or header) or get 403 |
| [DebugToolbar](./Web/DebugToolbar.md) | class | Debug footer toolbar (M42). Registerable only while debugging: |
| [ErrorHandler](./Web/ErrorHandler.md) | class | Converts uncaught exceptions into responses: HTML error pages (debug shows a trace) or RFC 9457 Problem Details for JSON clients |
| [GridEditTrait](./Web/GridEditTrait.md) | trait | GridView セル編集モーダル(M62)の保存処理 — `POST {route}/update` の本体。 |
| [Html](./Web/Html.md) | class | HTML generation helpers. All values taken from user input must pass through {@see Html::encode()}; raw output requires explicit care |
| [HttpCache](./Web/HttpCache.md) | class | HTTP caching helpers (M29): ETag / Last-Modified generation and 304 short-circuits driven by If-None-Match / If-Modified-Since |
| [MaintenanceModeMiddleware](./Web/MaintenanceModeMiddleware.md) | class | Maintenance mode (M44): when the down-file written by `bin/oikaze down` exists, every request is answered with 503 (Retry-After + message) |
| [MiddlewarePipeline](./Web/MiddlewarePipeline.md) | class | PSR-15 middleware pipeline |
| [RateLimiterMiddleware](./Web/RateLimiterMiddleware.md) | class | Fixed-window rate limiter (M29). Counters live in a M19 Cache; without one a per-process store is used (fine for tests, per-worker in production) |
| [Request](./Web/Request.md) | class | Convenient accessor wrapper around a PSR-7 ServerRequestInterface (M23) |
| [RequestFactory](./Web/RequestFactory.md) | class | Server request creation from PHP super-globals, on top of Nyholm PSR-7 |
| [RequestIdMiddleware](./Web/RequestIdMiddleware.md) | class | Assigns (or forwards) a X-Request-Id for correlation in logs |
| [RestController](./Web/RestController.md) | interface | Marker interface for controllers that implement REST semantics: |
| [SecurityHeadersMiddleware](./Web/SecurityHeadersMiddleware.md) | class | Adds security headers to every response (M29); existing headers are kept |
| [Serializer](./Web/Serializer.md) | class | Model → array serializer with REST-friendly controls (M29): |
| [SessionMiddleware](./Web/SessionMiddleware.md) | class | Starts the session and wires it (and `user`) as request attributes. Identity restore (incl. auto-login) happens here too |
| [TwoFactorMiddleware](./Web/TwoFactorMiddleware.md) | class | The second step of TOTP 2FA login (M30). Users whose identity carries a non-empty `two_factor_secret` must pass the code check once per session: |
| [UploadedFile](./Web/UploadedFile.md) | class | Uploaded file wrapper with validation/save helpers (M23) |
| [Url](./Web/Url.md) | class | URL generation helper (M21), Yii2 `Url::to()` style |
| [UrlResolver](./Web/UrlResolver.md) | class | Resolves a URL path into controller class / action / parameters and builds URLs from routes (M21: rules / suffix / createUrl / parseRequest) |
| [UrlRule](./Web/UrlRule.md) | class | Yii2-style URL rule (M21) |
| [View](./Web/View.md) | class | Renders PHP view files similar to Yii2's View: explicit parameters, layouts, registered meta/css/js/asset bundles |
