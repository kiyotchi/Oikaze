# command Oikaze\Console\MigrateCommand

`db/migrate`: applies (or rolls back) migrations (M87): `--up=N` applies only N pending, `--down=N` rolls back N, `--history` prints applied/pending versions

```php
MigrateCommand extends Command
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
| `->run(array $args = …) : int` | マイグレーション適用/ロールバックを実行する |
