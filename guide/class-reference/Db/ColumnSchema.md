# class Oikaze\Db\ColumnSchema

Introspected column metadata

```php
ColumnSchema
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$comment: ?string` |  |
| `$dbType: string` |  |
| `$defaultValue: mixed` |  |
| `$enumValues: ?array` |  |
| `$isAutoIncrement: bool` |  |
| `$isNullable: bool` |  |
| `$isPrimaryKey: bool` |  |
| `$isUnsigned: bool` |  |
| `$name: string` |  |
| `$phpType: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name, string $dbType, string $phpType = 'string', bool $isPrimaryKey = false, bool $isNullable = true, mixed $defaultValue = null, bool $isAutoIncrement = false, bool $isUnsigned = false, ?array $enumValues = null, ?string $comment = null)` | — |
| `->isPrimaryKey() : bool` | — |
