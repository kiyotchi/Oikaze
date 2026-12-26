# class Oikaze\Soyokaze\ApiGenerator

Generates a REST API stack for an existing ActiveRecord model: controller (JSON + REST verbs), output resource whitelist, and OpenAPI 3.1 spec + docs endpoint

```php
ApiGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$allFields: bool` | expose security-sensitive columns in the generated FIELDS whitelist |
| `$apiPrefix: string` |  |
| `$controllerNamespace: string` |  |
| `$controllersDir: string` |  |
| `$documentDir: string` |  |
| `$noAuth: bool` | emit the generated API WITHOUT the fail-closed auth guard (--no-auth) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $controllersDir = 'app/controllers/api', string $documentDir = 'app/docs', string $controllerNamespace = 'app\controllers\api', string $apiPrefix = '/api/v1', bool $allFields = false, bool $noAuth = false, ?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $modelClass) : array` | REST コントローラ+Resource+OpenAPI3.1 docs を生成(M6) |
