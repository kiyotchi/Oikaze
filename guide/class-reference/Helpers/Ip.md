# class Oikaze\Helpers\Ip

Ip (M67), Yii2 `yii\helpers\Ip` style: IPv4/IPv6 CIDR and range utilities

```php
Ip
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Ip::expandIPv6(string $ip) : ?string` | IPv6 を完全展開(8 グループ)(M67) |
| `Ip::getUserIP(array $server = …) : ?string` | $_SERVER から有効なクライアント IP を取得(M67) |
| `Ip::inRange(?string $ip, array|string|null $range) : bool` | IP が CIDR/ワイルドカード/単一IP(配列可)に含まれるか判定(M67) |
| `Ip::toLong(string $ip) : ?int` | IPv4 を符号なし long に変換(IPv6 は null)(M67) |
