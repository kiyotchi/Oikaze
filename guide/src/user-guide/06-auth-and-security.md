# 認証とセキュリティ

## セッションとユーザー
```php
// middlewares に順番どおり
[SessionMiddleware::class, CsrfMiddleware::class]
$user = $request->getAttribute('user');
if ($user->isGuest()) { ... }
$user->login($identity, rememberMe: true);
$user->logout();
```
identity は `IdentityInterface`(`findIdentity`/`getAuthKey`)。DB セッション/自動ログインクッキーは既定動作。

## RBAC(M20)
```php
if ($user->can('manage-posts')) { ... }
bin/oikaze rbac/init
```
`AuthManager`(InMemory/DB)。`AccessControl` middleware で保護:
```php
new AccessControl(fn (ServerRequestInterface $r) => $r->getAttribute('user')->can('admin'))
```

## CSRF
`CsrfMiddleware` — トークンは `csrf_token` 属性から、フォームは `Html::csrfField($token)`、SPA は X-CSRF-Token。
`except` でパス例外。

## 2FA(TOTP)
```php
protected function optimisticLock(): ?string { return 'version'; }  // 楽観ロックも参照

// ログイン後の検証ステップ:
['class' => \Oikaze\Web\TwoFactorMiddleware::class, 'verifyRoute' => '/auth/verify-2fa']
\Oikaze\Auth\Totp::otpauthUri('My App', $email, $secret);
```

## メンテナンス(M44)
```bash
bin/oikaze down --message="Deploying..." --secret=my-secret-2026 && bin/oikaze up
```
自動で先頭に `MaintenanceModeMiddleware`(`'maintenance' => false` で無効)。

## 関連
SecurityHeaders(CSP)/RateLimiter/Cors → [HTTP](02-routing-and-controllers.md) の M29 項。
