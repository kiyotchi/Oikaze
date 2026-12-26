# class Oikaze\Helpers\StringHelper

StringHelper (M65), Yii2 `yii\helpers\StringHelper` style: multi-byte aware string utilities

```php
StringHelper extends BaseStringHelper
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `StringHelper::basename(string $path, string $suffix = '') : string` | マルチバイト対応の basename(D\ も処理)(M65) |
| `StringHelper::byteLength(string $string) : int` | Returns the number of bytes in the given string |
| `StringHelper::byteSubstring(string $string, int $start, ?int $length = null) : string` | Returns the portion of the given string counted in bytes |
| `StringHelper::contains(string $string, string $search) : bool` | Checks whether the string contains `$search` (case-sensitive) |
| `StringHelper::countWords(string $string) : int` | 空白区切りの語数を数える(M65) |
| `StringHelper::endsWith(string $string, string $search) : bool` | Checks whether the string ends with `$search` (case-sensitive) |
| `StringHelper::floatToString(float $number) : string` | Returns a string representation of a float value |
| `StringHelper::htmlDecode(string $value) : string` | Decodes HTML entities back to characters |
| `StringHelper::htmlEncode(string $value) : string` | Safely encodes special characters of the string to HTML entities |
| `StringHelper::ordinalize(int $number) : string` | 序数文字列に変換(1 -> 1st)(M65) |
| `StringHelper::split(string $string, array $separators = …, bool $trim = true, bool $skipEmpty = true) : array` | 複数セパレータで分割(trim/空行スキップ可)(M65) |
| `StringHelper::startsWith(string $string, string $search) : bool` | 前方一致判定(endsWith/contains も同系)(M65) |
| `StringHelper::truncate(string $string, int $length, string $suffix = '…', string $encoding = 'UTF-8') : string` | 文字数(マルチバイト)で切り詰めて省略記号を付ける(M65) |
| `StringHelper::truncateWords(string $string, int $count, string $suffix = '…') : string` | 語数で切り詰める(M65) |
| `StringHelper::uuid() : string` | RFC 4122 v4 UUID を生成(M65) |
