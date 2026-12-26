# class Oikaze\Events\AuthEvent

Authentication event (M22): action is 'login' or 'logout'

```php
AuthEvent
```

```php
namespace Oikaze\Events;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const LOGIN` |  |
| `const LOGOUT` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$action: string` |  |
| `$identity: ?Oikaze\Auth\IdentityInterface` |  |
| `$rememberMe: bool` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $action, ?Oikaze\Auth\IdentityInterface $identity = null, bool $rememberMe = false)` | — |
