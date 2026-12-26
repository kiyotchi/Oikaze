# class Oikaze\Validators\IpValidator

```php
IpValidator extends Validator
```

```php
namespace Oikaze\Validators;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$IPv4: bool` |  |
| `$IPv6: bool` |  |
| `$message: string` |  |
| `$network: bool` | allows network addresses ("192.168.0.0/24") as the value itself |
| `$notRanges: array` |  |
| `$ranges: array` | Allowed ranges (CIDR like '10.0.0.0/8', '2000::/16' or plain IPs). Empty = everything (except $notRanges) is allowed |
