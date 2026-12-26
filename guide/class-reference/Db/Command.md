# class Oikaze\Db\Command

Executes raw SQL statements with bound parameters

```php
Command
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->bindValue(string $name, mixed $value) : self` | Binds a value; the PDO type is inferred from PHP type |
| `->bindValues(array $values) : self` | — |
| `->execute() : int` | Executes the statement and returns the number of affected rows |
| `->getRawSql() : string` | — |
| `->queryAll() : array` | — |
| `->queryColumn(int $columnIndex = 0) : array` | Fetches a single column as a list |
| `->queryOne() : ?array` | — |
| `->queryScalar() : mixed` | Fetches the first column of the first row (COUNT(*) and friends) |
| `->setSql(string $sql) : self` | — |
