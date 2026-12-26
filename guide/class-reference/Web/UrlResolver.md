# class Oikaze\Web\UrlResolver

Resolves a URL path into controller class / action / parameters and builds URLs from routes (M21: rules / suffix / createUrl / parseRequest)

```php
UrlResolver
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$baseUrl: string` |  |
| `$classMap: array` |  |
| `$controllerNamespace: string` |  |
| `$defaultController: string` |  |
| `$enablePrettyUrl: bool` |  |
| `$modules: array` | Module map (populated by Application from configured Module instances): [id => ['controllerNamespace' => string, 'defaultController' => string, 'modules' => [...]]] |
| `$pathPrefixes: array` |  |
| `$rules: array` |  |
| `$scriptName: string` |  |
| `$suffix: ?string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $controllerNamespace = 'app\controllers', string $defaultController = 'site', array $pathPrefixes = …, array $classMap = …, array $rules = …, bool $enablePrettyUrl = true, ?string $suffix = null, string $scriptName = '/index.php', string $baseUrl = '', array $modules = …)` | config arrays `['pattern'=>..., 'route'=>..., 'defaults'=>[...]]`, or UrlRule instances |
| `->createUrl(string $route, array $params = …, bool $absolute = false) : string` | 名前付きルート/パスから URL 文字列を生成する(M21) |
| `->parseRequest(Psr\Http\Message\ServerRequestInterface|string $pathOrRequest, string $method = 'GET') : array` | Parses a path or PSR-7 request into a route + named params |
| `->resolve(string $path, ?string $method = null) : array` | Resolves a path using rules first, then the convention |
| `->resolveRequest(Psr\Http\Message\ServerRequestInterface $request) : array` | リクエストをコントローラ/アクションに解決する(ルール→prefix→推測) |
