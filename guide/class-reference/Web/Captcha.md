# class Oikaze\Web\Captcha

GD-free CAPTCHA helper (M26). Renders an inline SVG with a distorted code and stores the expected answer in the session (or a per-process store when no session is available, e.g. CLI tests)

```php
Captcha
```

```php
namespace Oikaze\Web;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const SESSION_PREFIX` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `Captcha::code(string $key = 'default') : ?string` | Current expected code (null when none was generated for the key) |
| `Captcha::svg(string $key = 'default', int $length = 5, int $width = 150, int $height = 50) : string` | Generates a new code, stores it and returns the inline SVG |
| `Captcha::verify(string $input, string $key = 'default', bool $caseSensitive = false) : bool` | Verifies the input against the stored code; the code is consumed on success (single use, like Yii2's testLimit = 1) |
