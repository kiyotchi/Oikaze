# trait Oikaze\Auth\IdentityTrait

Makes an ActiveRecord usable as an identity (expects an auth_key column)

```php
IdentityTrait
```

```php
namespace Oikaze\Auth;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->getAuthKey() : ?string` | — |
| `->regenerateAuthKey() : void` | 自動ログイン鍵を再生成(パスワード変更後推奨) |
| `->validateAuthKey(string $authKey) : bool` | — |
