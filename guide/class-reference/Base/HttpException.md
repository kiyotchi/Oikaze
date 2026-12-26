# class Oikaze\Base\HttpException

An exception carrying an HTTP status code, meant to be converted into a response

```php
HttpException extends Exception implements Stringable, Throwable
```

```php
namespace Oikaze\Base;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$statusCode: int` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(int $statusCode, string $message = '', ?Throwable $previous = null)` | — |
