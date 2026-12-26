# class Oikaze\Validators\DateValidator

Format-based date/time validator (M26). The factory keys 'date', 'datetime' and 'time' map to the specialised subclasses (default 'type' differs)

```php
DateValidator extends Validator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$format: string` | PHP date format; empty = the per-type default ('Y-m-d' / 'Y-m-d H:i:s' / 'H:i') |
| `$max: ?string` |  |
| `$message: string` |  |
| `$min: ?string` |  |
| `$tooBig: string` |  |
| `$tooSmall: string` |  |
| `$type: string` |  |
