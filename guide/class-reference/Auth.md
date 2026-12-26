# Oikaze\Auth

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [EmailVerificationService](./Auth/EmailVerificationService.md) | class | Email verification flow (M30): send a confirmation link, the verified column is stamped when the token is confirmed: |
| [IdentityInterface](./Auth/IdentityInterface.md) | interface | Web login identity (Yii2-compatible shape) |
| [IdentityTrait](./Auth/IdentityTrait.md) | trait | Makes an ActiveRecord usable as an identity (expects an auth_key column) |
| [PasswordResetService](./Auth/PasswordResetService.md) | class | Password reset flow (M30): request → single-use expiring token by mail → confirm. Tokens are stored hashed (sha256) in the `password_reset_token` table; the plain token only lives in the reset URL |
| [Totp](./Auth/Totp.md) | class | RFC 6238 TOTP (M30). Base32 secrets, ±$window step tolerance (default ±1), SHA-1, 30-second steps — the authenticator-app standard |
| [User](./Auth/User.md) | class | Web user component: login / logout / identity restore incl. auto-login via a signed cookie. `identityClass` points to a class implementing {@see IdentityInterface} (typically an ActiveRecord using {@see IdentityTrait}) |
