# class Oikaze\Soyokaze\ModelGenerator

Generates an ActiveRecord model class from a database table, including rules() derived from the schema

```php
ModelGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const SENSITIVE_COLUMNS` | Columns generated code must never expose as safe/visible output |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$baseClass: string` |  |
| `$i18n: bool` |  |
| `$labelsFromComments: bool` |  |
| `$modelNamespace: string` |  |
| `$outputDir: string` |  |
| `$withRelations: bool` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $modelNamespace = 'app\models', string $outputDir = 'app/models', ?Oikaze\Soyokaze\TemplateLoader $loader = null, bool $i18n = false, string $baseClass = 'Oikaze\Db\ActiveRecord', bool $labelsFromComments = true, bool $withRelations = true)` | — |
| `ModelGenerator::className(string $table) : string` | — |
| `->generate(string $table, ?string $classOverride = null) : Oikaze\Soyokaze\GeneratedFile` | テーブル定義から AR クラスを生成(rules/labels/関連 含む)(M6) |
| `->labelsCode(Oikaze\Db\TableSchema $schema) : string` | Builds attributeLabels() source. Public so the label policy (comments / i18n) can be unit-tested without a MySQL schema |
| `ModelGenerator::resolveClassName(string $table, ?string $classOverride) : string` | M93: クラス名の解決。classOverride は短い PHP 識別子のみ (namespace はモデル生成の model-namespace に従う)。 |
| `->timestampsCode(Oikaze\Db\TableSchema $schema) : string` | Fills defaults (e.g. when a model requires created_at at save time) |
