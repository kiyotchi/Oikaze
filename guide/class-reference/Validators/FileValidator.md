# class Oikaze\Validators\FileValidator

Validates an attribute holding an {@see UploadedFile}, a list of them, or a local file path (string):

```php
FileValidator extends Validator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$extensions: array` |  |
| `$maxFiles: int` | when the value is an array of uploads: maximum number of files |
| `$maxSize: ?int` | maximum file size in bytes (inclusive) |
| `$message: string` |  |
| `$mimeTypes: array` |  |
| `$minSize: ?int` | minimum file size in bytes (inclusive) |
| `$tooBig: string` |  |
| `$tooMany: string` |  |
| `$tooSmall: string` |  |
| `$wrongExtension: string` |  |
| `$wrongMimeType: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->clientAttributes() : array` | — |
