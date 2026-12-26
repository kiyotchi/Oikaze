# class Oikaze\Validators\ImageValidator

File validator that also checks the image dimensions via `getimagesize()` (no GD required — plain PNG/JPEG/GIF/WebP headers are recognised):

```php
ImageValidator extends FileValidator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$maxHeight: ?int` |  |
| `$maxWidth: ?int` |  |
| `$minHeight: ?int` |  |
| `$minWidth: ?int` |  |
| `$notImage: string` |  |
| `$tooHigh: string` |  |
| `$tooNarrow: string` |  |
| `$tooShortHeight: string` |  |
| `$tooWide: string` |  |
