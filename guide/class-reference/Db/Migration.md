# abstract class Oikaze\Db\Migration

Base class for migrations. Subclasses implement up()/down()

```php
Migration extends Component
```

```php
namespace Oikaze\Db;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection)` | — |
| `->addColumn(string $table, string $column, Oikaze\Db\Column $definition) : void` | M90: 単一列追加 Yii2 `addColumn` 相当。`$definition->after()` は MySQL で反映。 |
| `->addColumns(string $table, array $columns) : void` | 既存テーブルに列を追加する |
| `->addForeignKey(string $name, string $table, array $columns, string $refTable, array $refColumns, ?string $onDelete = null, ?string $onUpdate = null) : void` | 外部キー制約を追加(M27) |
| `->alterColumn(string $table, string $column, Oikaze\Db\Column $columnDefinition) : void` | — |
| `->batchInsert(string $table, array $rows) : int` | 複数行を一括 INSERT する |
| `->bigInteger() : Oikaze\Db\Column` | — |
| `->bigPrimaryKey() : Oikaze\Db\Column` | — |
| `->binary() : Oikaze\Db\Column` | — |
| `->boolean() : Oikaze\Db\Column` | — |
| `->char(?int $length = null) : Oikaze\Db\Column` | — |
| `->createIndex(string $name, string $table, array $columns, bool $unique = false) : void` | インデックスを生成する(unique 可) |
| `->createTable(string $table, array $columns) : void` | テーブルを作成(Column 定義の配列を渡す) |
| `->date() : Oikaze\Db\Column` | — |
| `->dateTime() : Oikaze\Db\Column` | — |
| `->decimal(?int $precision = null, ?int $scale = null) : Oikaze\Db\Column` | — |
| `->double() : Oikaze\Db\Column` | — |
| `->down() : void` | — |
| `->dropColumn(string $table, string $column) : void` | 列を削除(全 3 ドライバ対応)(M27) |
| `->dropForeignKey(string $name, string $table) : void` | 外部キー制約を削除(M27) |
| `->dropIndex(string $name, string $table) : void` | M90: Yii2 `dropIndex` 相当(driver 差分は {@see SchemaBuilder::dropIndex} が吸収)。 |
| `->dropTable(string $table) : void` | テーブルを削除する(IF EXISTS) |
| `->execute(string $sql, array $params = …) : int` | — |
| `->float() : Oikaze\Db\Column` | — |
| `->insert(string $table, array $row) : int` | — |
| `->int() : Oikaze\Db\Column` | M90: `integer()` のエイリアス(`int()` と書きたくなるケース向け)。 |
| `->integer() : Oikaze\Db\Column` | — |
| `->integerPrimaryKey() : Oikaze\Db\Column` | — |
| `->json() : Oikaze\Db\Column` | — |
| `->money(?int $precision = null, ?int $scale = null) : Oikaze\Db\Column` | — |
| `->primaryKey() : Oikaze\Db\Column` | — |
| `->renameColumn(string $table, string $old, string $new) : void` | 列名を変更(全 3 ドライバ対応)(M27) |
| `->renameTable(string $old, string $new) : void` | テーブル名を変更する(M27) |
| `->smallInteger() : Oikaze\Db\Column` | — |
| `->softDeletes() : Oikaze\Db\Column` | nullable な deleted_at 列定義を返す(M43) |
| `->string(?int $length = null) : Oikaze\Db\Column` | — |
| `->stringPrimaryKey() : Oikaze\Db\Column` | — |
| `->text() : Oikaze\Db\Column` | — |
| `->time() : Oikaze\Db\Column` | — |
| `->timestamp() : Oikaze\Db\Column` | — |
| `->truncateTable(string $table) : void` | 全行を削除(SQLite は DELETE FROM)(M27) |
| `->up() : void` | — |
