# class Oikaze\Db\Column

A single column definition used by {@see \Oikaze\Db\Migration} helpers. Returned by e.g. `$this->primaryKey()`, `$this->string(128)`

```php
Column
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$after: ?string` |  |
| `$append: ?string` |  |
| `$comment: ?string` |  |
| `$default: mixed` |  |
| `$length: ?int` |  |
| `$notNull: bool` |  |
| `$precision: ?int` |  |
| `$scale: ?int` |  |
| `$type: string` |  |
| `$unique: bool` |  |
| `$unsigned: bool` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $type, ?int $length = null, ?int $precision = null, ?int $scale = null, bool $notNull = false, mixed $default = …, bool $unique = false, ?string $comment = null, bool $unsigned = false, ?string $append = null, ?string $after = null)` | — |
| `->after(string $column) : self` | MySQL placement hint for `ADD COLUMN ... AFTER <column>` (createTable keeps order) |
| `->append(string $raw) : self` | Appends raw SQL to the rendered definition (e.g. `COLLATE utf8mb4_bin`) |
| `->comment(?string $text) : self` | Column comment (`COMMENT '…'` on MySQL/MariaDB; `COMMENT ON COLUMN` on PostgreSQL) |
| `->defaultValue(mixed $value) : self` | — |
| `->hasComment() : bool` | — |
| `->isDefaultSet() : bool` | — |
| `->notNull() : self` | — |
| `->null() : self` | Explicitly nullable (documents intent; DDL is identical to the default) |
| `->unique() : self` | — |
| `->unsigned() : self` | `UNSIGNED` (MySQL/MariaDB only; silently ignored elsewhere) |
