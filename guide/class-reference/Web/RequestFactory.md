# class Oikaze\Web\RequestFactory

Server request creation from PHP super-globals, on top of Nyholm PSR-7

```php
RequestFactory
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `RequestFactory::create(string $method, string $path, array $headers = …, array $queryParams = …, array $bodyParams = …, string $body = '') : Psr\Http\Message\ServerRequestInterface` | リクエストを作る(メソッド/URI/ヘッダ/クエリ/body)…テストで使用 |
| `RequestFactory::fromGlobals() : Psr\Http\Message\ServerRequestInterface` | PHP スーバーグローバルから PSR-7 リクエストを生成する |
