# class Oikaze\Validators\CaptchaValidator

Validates the attribute against the CAPTCHA code rendered by {@see \Oikaze\Web\Captcha::svg()}:

```php
CaptchaValidator extends Validator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$caseSensitive: bool` |  |
| `$key: string` | session key shared with Captcha::svg() (default when rendering without arguments) |
| `$message: string` |  |
