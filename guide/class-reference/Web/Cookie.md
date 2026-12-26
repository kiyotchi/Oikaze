# class Oikaze\Web\Cookie

Cookie value object (M23) with Set-Cookie header serialization

```php
Cookie implements Stringable
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$domain: string` |  |
| `$expires: DateTimeInterface|int|null` |  |
| `$httpOnly: bool` |  |
| `$name: string` |  |
| `$path: string` |  |
| `$sameSite: string` |  |
| `$secure: bool` |  |
| `$value: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name, string $value = '', DateTimeInterface|int|null $expires = null, string $path = '/', string $domain = '', bool $secure = false, bool $httpOnly = true, string $sameSite = 'Lax')` | — |
| `->__toString() : string` | — |
| `->toHeaderValue() : string` | — |
