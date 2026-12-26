# abstract class Oikaze\Web\Controller

Base controller. Actions are public `actionXxx()` methods

```php
Controller
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$breadcrumbs: array` | M101: layout へ引き渡すパンくず(Yii2 相当)。キー=ラベル・値=URL(null=現在地)。 |
| `$id: string` |  |
| `$layout: ?string` |  |
| `$module: ?Oikaze\Base\Module` | owning module when routed through a Module (M25); null for application controllers |
| `$viewEngine: ?string` | Default template engine for this controller: 'php' \| 'blade'. null follows Application::$viewEngine; render()/renderAjax() may override per call (M52) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $id, Oikaze\Web\Application $app)` | — |
| `->asJson(mixed $data, int $status = 200) : Psr\Http\Message\ResponseInterface` | 配列/オブジェクトを Content-Type: application/json のレスポンスにして返す |
| `->asText(string $text, string $contentType = 'text/plain; charset=UTF-8') : Psr\Http\Message\ResponseInterface` | プレーンテキスト(または指定 Content-Type)のレスポンスを返す |
| `->createUrl(string $route, array $params = …, bool $absolute = false) : string` | リソルダ設定に基づくルート URL を生成する |
| `->flash(string $key, mixed $value = null) : mixed` | Gets or sets a flash message (M23). With a non-null $value it stores the flash and returns it; otherwise returns the flash value |
| `->negotiate(array $supported = …, ?string $default = null) : string` | Accept ヘッダに基づき json/html などのフォーマットを決める(M29) |
| `->redirect(string $url, int $status = 302) : Psr\Http\Message\ResponseInterface` | Location ヘッダ付きのリダイレクトレスポンスを返す |
| `->redirectTo(string $route, array $params = …, int $status = 302) : Psr\Http\Message\ResponseInterface` | 内部ルート名から URL を生成してリダイレクトする |
| `->redirectWithFlash(string $url, string $key, mixed $value, int $status = 302) : Psr\Http\Message\ResponseInterface` | Sets a flash message and returns a redirect response (M23) |
| `->render(string $view, array $params = …, ?string $engine = null) : string` | ビューファイルをレイアウト付きで描画して HTML を返す |
| `->renderAjax(string $view, array $params = …, ?string $engine = null) : string` | Renders a controller view without the layout (M24, for Ajax/PJAX responses) |
| `->renderBlade(string $view, array $params = …) : string` | Renders with the blade engine regardless of controller/app defaults (M52 sugar for render($view, $params, 'blade')) |
| `->runAction(string $id, array $params = …, ?Psr\Http\Message\ServerRequestInterface $request = null) : Psr\Http\Message\ResponseInterface` | Runs an action by binding parameters from: explicit $params (positional), body params (POST), query params |
| `->validateAjax(Psr\Http\Message\ServerRequestInterface $request, Oikaze\Validators\ValidatesModel $model, ?array $attributes = null) : ?Psr\Http\Message\ResponseInterface` | Ajax validation early branch (M16, Yii2 `enableAjaxValidation`): returns a 200 JSON response when the request is an Ajax validation request, otherwise null (caller keeps the normal POST flow) |
| `->withPagingHeaders(Psr\Http\Message\ResponseInterface $response, Psr\Http\Message\ServerRequestInterface $request, int $page, int $perPage, int $total) : Psr\Http\Message\ResponseInterface` | X-Total-Count と Link(ページ送り)ヘッダをレスポンスに付与する(M29) |
