# class Oikaze\Queue\CronExpression

Five-field cron expression matcher (M28): minute hour day-of-month month day-of-week (0 = Sunday), with stars, lists (`,`), ranges (`-`) and steps (star slash n)

```php
CronExpression
```

```php
namespace Oikaze\Queue;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `CronExpression::from(string $expression) : self` | — |
| `->matches(DateTimeInterface $at) : bool` | 5 フィールド cron が指定時刻に一致するか(M28) |
