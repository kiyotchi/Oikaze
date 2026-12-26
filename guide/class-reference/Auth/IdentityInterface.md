# interface Oikaze\Auth\IdentityInterface

Web login identity (Yii2-compatible shape)

```php
IdentityInterface
```

```php
namespace Oikaze\Auth;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `IdentityInterface::findIdentity(string|int $id) : ?self` | — |
| `IdentityInterface::findIdentityByToken(string $token, ?string $type = null) : ?self` | API token lookup |
| `->getAuthKey() : ?string` | — |
| `->getId() : string|int` | — |
| `->validateAuthKey(string $authKey) : bool` | — |
