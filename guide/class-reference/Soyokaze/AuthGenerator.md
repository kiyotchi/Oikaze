# class Oikaze\Soyokaze\AuthGenerator

Auth scaffolding: users/session migration, identity model, AuthController (login/logout) and the login view

```php
AuthGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$i18n: bool` |  |
| `$modelNamespace: string` |  |
| `$outDir: string` |  |
| `$withEmailVerification: bool` |  |
| `$withPasswordReset: bool` |  |
| `$withTwoFactor: bool` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $outDir = 'app', string $modelNamespace = 'App\models', ?Oikaze\Soyokaze\TemplateLoader $loader = null, bool $withPasswordReset = false, bool $withEmailVerification = false, bool $withTwoFactor = false, bool $i18n = false)` | — |
| `->generate() : array` | auth 関一式(migration/User/AuthController/login)を生成(M6) |
| `->generateAndReport() : void` | Writes all files (skipping existing ones) and prints a summary |
