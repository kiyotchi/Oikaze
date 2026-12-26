# command Oikaze\Console\MigrateFreshCommand

`migrate:fresh`: drops every table (except the migration history) and re-applies all migrations — the clean-database workflow

```php
MigrateFreshCommand extends Command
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
| `->run(array $args = …) : int` | 全テーブル削除+再適用(confirm 必須)(M40) |
