# command Oikaze\Console\MigrateCreateCommand

`migrate/create`: generates a migration skeleton in the migrations directory (M87). Same template/rules as `soyokaze migration`: `migrations/M<12-digit-version>_<name>.php`, class name == file name

```php
MigrateCreateCommand extends Command
```

```php
namespace Oikaze\Console;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->describe() : string` | — |
| `->name() : string` | — |
| `->options() : array` | — |
| `->run(array $args = …) : int` | — |
