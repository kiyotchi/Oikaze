# class Oikaze\Web\ContentNegotiator

Accept header parsing (M29):

```php
ContentNegotiator
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `ContentNegotiator::pick(Psr\Http\Message\ServerRequestInterface $request, array $supported, ?string $default = null, bool $useDefaultWhenMissing = true) : ?string` | Accept ヘッダに基づき対応フォーマット(json/html/text)を選択(M29) |
| `ContentNegotiator::typeOf(string $format) : string` | media type for a format (helper when building responses) |
