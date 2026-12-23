# ルーティングとコントローラ

## URL → コントローラ自動推測
```php
// /profile → App\controllers\ProfileController::actionIndex()
// /user/dashboard → App\controllers\UserController::actionDashboard()
```
pretty URL 解析は `UrlResolver` が行う(URL ルール → pathPrefixes → 推測順)。

## pathPrefixes(REST API の分離)
```php
Oikaze\Web\UrlResolver::class => [
    'pathPrefixes' => ['/api/v1' => 'App\\controllers\\api'],
],
```
`/api/v1/items/2` → `App\controllers\api\ItemsController`(`Oikaze\Web\RestController` を実装すると
GET index/view・POST create・PUT update・DELETE delete の REST 動詞ルーティング)。

## URL ルール
`rules => ['GET /docs' => 'site/docs', 'POST /<id:\d+>' => ['route' => 'items/create']]`。
URL 生成: `$this->createUrl('items/view', ['id' => 1])` / `Oikaze\Web\Url::to(...)`。
ビュー・ウィジェット向けの薄いファサードは `Oikaze\Helpers\Url`(M70):

```php
use Oikaze\Helpers\Url;

Url::to('items/view', ['id' => 1]);       // Web\Url::to 委譲(同一契約)
Url::current(['page' => 2]);              // 現在 URL + クエリマージ(null で削除)
Url::base();                              // scheme://host(リクエスト無しは '')
Url::home();                              // /
Url::isRelative('//cdn');                  // false
```


## コントローラの基本
```php
final class ItemsController extends Controller implements RestController
{
    public function actionIndex(?ServerRequestInterface $r = null): ResponseInterface
    { return $this->asJson((array) ($r?->getQueryParams() ?? [])); }
}
```
- `asJson()` / `asText()` / `redirect()` / `redirectTo()` / `negotiate()`(M29)/
  `withPagingHeaders()`(M29)/ view レンダリングは `render($view, $params)`

## SPA フォールバック
`'spa' => [...]` 設定で、未解決 GET(HTML)が SPA シェルに答える(詳細は [SPA](14-spa.md))。

## 関連
クラス: `UrlResolver` / `UrlRule` / `Url`(Helpers)/ `Controller` / REST 表現は [DB 章](04-database-and-active-record.md) の Serializer。ヘルパー全一覧は [ヘルパー章](18-helpers.md)。
