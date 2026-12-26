# class Oikaze\Web\Url

URL generation helper (M21), Yii2 `Url::to()` style

```php
Url
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Url::resolver() : Oikaze\Web\UrlResolver` | — |
| `Url::setResolver(?Oikaze\Web\UrlResolver $resolver) : void` | — |
| `Url::to(array|string $routeOrUrl, array $params = …, bool $absolute = false) : string` | 静的な URL 生成ヘルパ(アプリのリソルダを使用。Web\Url と Helpers\Url は同一契約) |
| `Url::toRoute(string $route, array $params = …, bool $absolute = false) : string` | ルート/パターンから URL を生成(Web\Url::toRoute 委譲・leading slash 付き)(M70) |
