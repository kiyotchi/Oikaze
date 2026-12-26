# class Oikaze\Helpers\Json

Json (M64), Yii2 `yii\helpers\Json` style: HTML-safe JSON encode/decode

```php
Json extends BaseJson
```

```php
namespace Oikaze\Helpers;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const DEFAULT_OPTIONS` | Default encode options: HTML-safe escapes for `< > ' " &` |
## メソッド

| メソッド | 概要 |
|---|---|

| `Json::decode(string $json, bool $asArray = true, bool $throwOnError = false)` | JSON をデコード(無効時 null/例外)(M64) |
| `Json::encode($value, int $options = 15) : string` | HTML セーフな JSON エンコード(HTML 特殊文字を 16 進エスケープ)(M64) |
| `Json::errorToString(int $error) : string` | Converts a JSON error constant into a human-readable message |
