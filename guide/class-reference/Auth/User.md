# class Oikaze\Auth\User

Web user component: login / logout / identity restore incl. auto-login via a signed cookie. `identityClass` points to a class implementing {@see IdentityInterface} (typically an ActiveRecord using {@see IdentityTrait})

```php
User
```

```php
namespace Oikaze\Auth;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const SESSION_KEY` |  |
## プロパティ

| プロパティ | 概要 |
|---|---|

| `$authManager: ?Oikaze\Auth\Rbac\AuthManager` |  |
| `$autoLoginDuration: int` |  |
| `$clearCookie: ?Closure` |  |
| `$cookieName: string` |  |
| `$cookieSecret: string` |  |
| `$cookieSecure: ?bool` | identity Cookie の secure フラグを強制指定する(null = リクエストが HTTPS なら自動付与)。監査修正: 注入経路の Cookie に secure が付かなかった |
| `$events: ?Oikaze\Events\EventDispatcher` |  |
| `$identityClass: string` |  |
| `$setCookie: ?Closure` | Cookie helpers, injectable for tests. Signatures: setCookie(string $name, string $value, array $options): void clearCookie(string $name): void |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(?Oikaze\Web\Session\SessionStoreInterface $session = null, string $identityClass = '', ?Oikaze\Events\EventDispatcher $events = null, ?Oikaze\Auth\Rbac\AuthManager $authManager = null)` | — |
| `->can(string $permission, array $params = …) : bool` | RBAC の権限チェック(未設定時は常に true) |
| `->getAuthManager() : ?Oikaze\Auth\Rbac\AuthManager` | — |
| `->getId() : string|int|null` | — |
| `->getIdentity() : ?Oikaze\Auth\IdentityInterface` | ログイン中の identity(なければ null)を取得 |
| `->getRoles() : array` | Role names granted to the current user (includes inherited roles) |
| `->hasRole(string $role) : bool` | ユーザーが指定ロールを持つか判定する(M20) |
| `->identityByToken(string $token, ?string $type = null) : ?Oikaze\Auth\IdentityInterface` | API token authentication: delegates to findIdentityByToken |
| `->isGuest() : bool` | 未ログインかどうか |
| `->login(Oikaze\Auth\IdentityInterface $identity, bool $rememberMe = false) : bool` | identity をセッションに紐付け(rememberMe でクッキー) |
| `->logout() : void` | セッションと自動ログインクッキーを破棄する |
| `->setSession(Oikaze\Web\Session\SessionStoreInterface $session) : void` | For session-per-request wiring by {@see \Oikaze\Web\SessionMiddleware} |
