# class Oikaze\Soyokaze\GeneratorHub

Soyokaze UI 用のジェネレータ実行ハブ。

```php
GeneratorHub
```

```php
namespace Oikaze\Soyokaze;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$config: ?array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, ?Oikaze\Soyokaze\TemplateLoader $loader = null, ?array $config = null)` | — |
| `->apply(array $files, array $selectedPaths = …, bool $force = false) : int` | 選択した生成物を書き込む(M12) |
| `->dryRun(string $generator, array $args = …) : array` | ファイルを書き込まず生成物の一覧を取得(M12 UI 用) |
| `->tables() : array` | — |
