# class Oikaze\Helpers\BaseJson

Base class for Json (M64), Yii2 `BaseJson` style

```php
BaseJson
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

| `BaseJson::decode(string $json, bool $asArray = true, bool $throwOnError = false)` | Decodes a JSON string into a PHP value |
| `BaseJson::encode($value, int $options = 15) : string` | Encodes a value into a JSON string, HTML-safe by default |
| `BaseJson::errorToString(int $error) : string` | Converts a JSON error constant into a human-readable message |
