# class Oikaze\Base\Formatter

Locale-aware formatter (M31) roughly matching Yii2's Formatter:

```php
Formatter
```

```php
namespace Oikaze\Base;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$currencyCode: ?string` | ISO 4217 code; null = per-locale default (ja → JPY, en → USD) |
| `$dateFormat: ?string` | explicit PHP date() format overrides; null = locale-aware defaults |
| `$datetimeFormat: ?string` |  |
| `$locale: ?string` |  |
| `$timeFormat: ?string` |  |
| `$useIntl: bool` | false forces the PHP fallback path (tests; ext-intl detection is automatic) |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | — |
| `->asBoolean(string|int|bool|null $value) : string` | true/false を はい/Yes などに整形する(M31) |
| `->asCurrency(string|int|float $value, ?string $currency = null) : string` | 通貨に整形する(既定通貨はロケール依存)(M31) |
| `->asDate(DateTimeInterface|string|int|null $value) : string` | ロケール対応の日付に整形する(M31) |
| `->asDatetime(DateTimeInterface|string|int|null $value) : string` | — |
| `->asNumber(string|int|float|bool|null $value, ?int $decimals = null) : string` | ロケール対応の数値に整形する(桁区切り)(M31) |
| `->asPercent(string|int|float|bool|null $value, ?int $decimals = null) : string` | パーセントに整形する(小数/引数付き)(M31) |
| `->asSize(string|int|float|null $value, int $decimals = 1, bool $decimal = false) : string` | バイト数を KB/MB 表記に整形する(M31) |
| `->asTime(DateTimeInterface|string|int|null $value) : string` | — |
| `->asTimestamp(DateTimeInterface|string|int|null $value) : string` | Formats a datetime as its unix timestamp (string) |
| `->intlLocale() : string` | I18N locale ('ja'/'en'/'de'...) mapped to an ICU locale id (ja_JP/en_US/...) |
| `->parseDateValue(mixed $value) : ?DateTimeImmutable` | — |
