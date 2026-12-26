# class Oikaze\Soyokaze\OpenApiGenerator

Produces an OpenAPI 3.1 YAML description for a generated REST API

```php
OpenApiGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$apiPrefix: string` | URL prefix under which the API controller is mounted, e.g. "/api/v1" |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $apiPrefix = '/api/v1', ?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $modelClass) : string` | OpenAPI 3.1 yaml を生成する |
