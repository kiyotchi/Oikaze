# class Oikaze\Helpers\Url

Url (M70), Yii2 `yii\helpers\Url` style: URL generation utilities

```php
Url extends BaseUrl
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Url::base() : string` | 現在リクエストの scheme://host を返す(空文字の可能性あり)(M70) |
| `Url::current(array $params = …, bool $absolute = false) : string` | 現在リクエスト URL を生成(クエリマージ・null で削除・absolute 可)(M70) |
| `Url::home(array $params = …, bool $absolute = false) : string` | トップ(/)の URL を生成(M70) |
| `Url::isRelative(string $url) : bool` | 相対 URL か判定(スキーム・// なし)(M70) |
| `Url::to(array|string $routeOrUrl, array $params = …, bool $absolute = false) : string` | 静的な URL 生成ヘルパ(アプリのリソルダを使用。Web\Url と Helpers\Url は同一契約) |
| `Url::toRoute(string $route, array $params = …, bool $absolute = false) : string` | ルート/パターンから URL を生成(Web\Url::toRoute 委譲・leading slash 付き)(M70) |
