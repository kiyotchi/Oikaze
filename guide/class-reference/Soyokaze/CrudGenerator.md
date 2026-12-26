# class Oikaze\Soyokaze\CrudGenerator

Generates a CRUD controller + views for an existing ActiveRecord model: index (list), view, create (form/POST), delete (POST with bound id)

```php
CrudGenerator
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$controllerNamespace: string` |  |
| `$controllersDir: string` |  |
| `$dateFilter: bool` | false = --no-date-filter（GridView の date-range フィルタ／SearchModel の *_from/_to を出さない） |
| `$i18n: bool` | true = --i18n（生成ビューのラベル・ボタン類を t('app', 'crud.*') 経由にする） |
| `$viewsDir: string` |  |
| `$withGrid: bool` | false = --basic（v1 出力: 固定 50 件一覧） |
| `$withRelations: bool` | false = --no-relations（FK 列を通常カラムとして出力） |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $controllersDir = 'app/controllers', string $viewsDir = 'app/views', string $controllerNamespace = 'app\controllers', bool $withGrid = true, ?Oikaze\Soyokaze\TemplateLoader $loader = null, bool $withRelations = true, bool $dateFilter = true, bool $i18n = false)` | — |
| `->controllerNamespaceFor(array $dirs) : string` | M96: サブディレクトリ対応時のコントローラー namespace。 |
| `->controllersOutputPath(array $dirs) : string` | M96: コントローラーの出力パス(サブディレクトリ対応)。 dirs は kebab('admin')— ファイルパス・namespace セグメントは Pascal に揃える。 |
| `->generate(string $modelClass, ?string $controllerName = null) : array` | コントローラ+ビュー+SearchModel の CRUD を生成(M9 GridView) |
