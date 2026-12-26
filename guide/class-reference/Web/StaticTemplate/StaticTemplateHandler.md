# class Oikaze\Web\StaticTemplate\StaticTemplateHandler

Executes a "static template" — a plain PHP file under `public/` — as a fallback when no controller route matched (M17)

```php
StaticTemplateHandler
```

```php
namespace Oikaze\Web\StaticTemplate;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $publicPath, ?Oikaze\Db\Connection $connection = null, ?Closure $connectionResolver = null)` | — |
| `->handle(Psr\Http\Message\ServerRequestInterface $request) : ?Psr\Http\Message\ResponseInterface` | `public/*.php` に対する GET を静的テンプレートとして実行する(M17) |
