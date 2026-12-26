# class Oikaze\Spa\Spa

SPA server foundation (M32): renders the HTML shell (mount node, boot JSON, asset tags) for deep links like `/items/1`

```php
Spa
```

```php
namespace Oikaze\Spa;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$apiPrefixes: array` |  |
| `$assetsManager: ?Oikaze\Assets\AssetManager` |  |
| `$basePath: string` | URL prefix for client-side routing (empty = root-relative) |
| `$bundles: array` | Extra app asset bundles published through AssetManager (M34 vanilla delivery): their CSS appends to styles and JS to scripts (after any manifest scripts, so module order stays runtime → app) |
| `$cspNonce: ?string` |  |
| `$devEntry: string` |  |
| `$devServer: ?string` | e.g. 'http://localhost:5173' during development (Vite dev server) |
| `$ignoreExtensions: array` |  |
| `$ignorePaths: array` |  |
| `$logger: ?Psr\Log\LoggerInterface` |  |
| `$manifest: ?string` | build manifest JSON path; null = no app assets |
| `$manifestFormat: string` |  |
| `$mountId: string` |  |
| `$routes: array` |  |
| `$runtime: bool` | include the built-in runtime asset |
| `$shellView: ?string` |  |
| `$title: ?string` |  |
| `$userAttributes: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …, ?Oikaze\Assets\AssetManager $assetsManager = null)` | — |
| `->acceptsAsShell(Psr\Http\Message\ServerRequestInterface $request) : bool` | Whether a request may be answered with the shell (used by {@see SpaFallbackMiddleware}) |
| `Spa::acceptsHtml(Psr\Http\Message\ServerRequestInterface $request) : bool` | Requests with a wildcard or missing Accept header count as HTML-accepting |
| `->assets() : array` | Resolved asset URLs for the shell |
| `->boot(Psr\Http\Message\ServerRequestInterface $request, array $initialData = …) : array` | シェルに埋め込む起動データ(url/csrf/user/flash/initialData)を取得 |
| `->render(Psr\Http\Message\ServerRequestInterface $request, array $initialData = …) : Psr\Http\Message\ResponseInterface` | SPA シェル(マウント点+boot JSON+アセットタグ)をレンダリングする(M32) |
