# class Oikaze\Db\Migrator

Applies migration classes from a directory, keeping versions in a history table. Migrations run in ascending file-name order; each one is executed inside a transaction

```php
Migrator
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$historyTable: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $path, string $historyTable = 'migration')` | — |
| `->__debugInfo() : array` | — |
| `->discoverMigrations() : array` | Scans the migration directory |
| `->down(int $steps = 1) : array` | 指定件数を新しい順にロールバックする |
| `->downTo(string $target = '') : array` | Rolls back applied migrations newer than the given version, newest first (leaves the target version applied). Given `''`, rolls back all |
| `->getAppliedVersions() : array` | — |
| `->isApplied(string $version) : bool` | — |
| `->up(int $limit = 0) : array` | 未適用のマイグレーションを順に適用する |
| `->upTo(string $target) : array` | Applies pending migrations in ascending order, up to and including the given version |
