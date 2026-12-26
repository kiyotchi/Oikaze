# class Oikaze\Soyokaze\MigrationGenerator

`soyokaze migration`: generates a migration skeleton at `migrations/M<12-digit-version>_<name>.php` (M27). Edit the up()/down() bodies; the file can be renamed only before it has been applied

```php
MigrationGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$migrationsDir: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $migrationsDir = 'migrations', ?Oikaze\Soyokaze\TemplateLoader $loader = null)` | — |
| `->generate(string $name) : Oikaze\Soyokaze\GeneratedFile` | マイグレーション雛形を生成(M27) |
