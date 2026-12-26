# abstract class Oikaze\Db\Seeder

Base class for seeders (M40):

```php
Seeder
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->batchInsert(string $table, array $rows) : int` | — |
| `->call(array $classes) : void` | Runs other seeders in order (each in a transaction, like migrations) |
| `->insert(string $table, array $row) : int` | — |
| `->run() : void` | — |
| `->truncate(string $table) : void` | Empties the table before seeding (idempotent seeds) |
