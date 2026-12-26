# class Oikaze\Helpers\VarDumper

VarDumper (M65), Yii2 `yii\helpers\VarDumper` style: readable dump / evaluable export

```php
VarDumper extends BaseVarDumper
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `VarDumper::dump($var, int $depth = 10, bool $highlight = false) : string` | 値を可読文字列に整形(var_export 系)(M65) |
| `VarDumper::export($var) : string` | eval 可能な値表現を返す(M65) |
