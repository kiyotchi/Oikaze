# class Oikaze\Web\UrlRule

Yii2-style URL rule (M21)

```php
UrlRule
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$defaults: array` |  |
| `$pattern: string` |  |
| `$route: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $pattern, string $route, array $defaults = …)` | — |
| `->createUrl(string $route, array $params = …) : ?string` | Builds a URL path for a route/params pair, or null when this rule does not match the route (or a required token is missing) |
| `->parseRequest(string $path) : ?array` | Matches a URL path against this rule |
