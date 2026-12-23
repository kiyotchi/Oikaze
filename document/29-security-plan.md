# 29. セキュリティ強化計画（M72〜M79）

> **状態: 📝 計画(未着手)**。2026-12-24 承認。実装着手はユーザーの指示による。
> 各マイルストーン完了時にこの文書と `15-roadmap.md` の状態を更新すること。

## 目的

既存のセキュリティ実装(CSRF/CSP/CORS/RateLimiter/Captcha/RBAC/TOTP・2026-12-20 全体監査対応)に
**「暗号化・署名の基盤 → 認証・トークンの補完 → 監査・検知」** の層を追加し、
フレームワークとして安全な初期状態と実運用に耐えるセキュリティ機能を提供する。

- 基準状態: **v1.2.0(main @ 80645f6)、728 tests / 3382 assertions 全緑、PHPStan level 8 エラーゼロ**
- 品質基準: 各マイルストーン完了時に「全テスト緑 ＋ PHPStan level 8 エラーゼロ」を維持する
- 全ファイル `declare(strict_types=1);`
- 本計画は **脆弱性対応(監査フォローアップ)ではなく機能追加**。既知リスクは 2026-12-20 監査で全対応済み

## 既存実装との関係(重複を作らない)

| 既存 | 状態 | 本計画での扱い |
|---|---|---|
| 自動ログインクッキー(`User`: HMAC 署名・M4) | 実装済み | M77 で「新規デバイス判定」に利用。再実装しない |
| API トークン取得(`User` + `BearerTokenMiddleware`) | 実装済み(取得のみ) | M74 で発行・失効・期限・abilities を補う |
| `RateLimiterMiddleware`(汎用) | 実装済み | M75 はログイン特化のスロットリングを別コンポーネントで追加 |
| `TwoFactorMiddleware` / `Totp` | 実装済み | M79 はリカバリーコード・強制設定を追加 |
| `Notifier`(mail/database チャンネル) | 実装済み | M77 は送信先として利用 |
| PSR-14 `EventDispatcher` / `AuthEvent` | 実装済み | M75/M76/M77 のイベント通知に利用 |
| `SecurityHeadersMiddleware` | 実装済み | M78 で nonce・追加ヘッダへ拡張 |
| パスワードリセット / メール確認 | 実装済み | トークン実装は M73 の署名 URL に将来移行可能(必須としない) |

## スコープ(マイルストーン)

| ID | テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M72** | `Security` コンポーネント | `Oikaze\Security\Security`(encrypt/decrypt AES-256-GCM・hashData/validateData HMAC・pbkdf2/hkdf・passwordHash/passwordVerify Argon2id 対応・generateRandom*)+ `key:generate` コマンド + `APP_KEY` 管理 | — | L |
| **M73** | 署名付き URL | `Web\Url::signed()`(期限付き/無期限) + `ValidateSignatureMiddleware`(403) | M72 | M |
| **M74** | API トークン管理 | `PersonalAccessToken` AR + migration + 発行/失効/一覧サービス(sha256 保存・有効期限・abilities) + `BearerTokenMiddleware` 検証拡張 + `User::tokenCan()` | M72 | M |
| **M75** | ログインスロットリング・セキュリティイベント | `Auth\LoginThrottler`(ユーザー×IP・段階的ロック・自回復) + `AuthEvent` 拡張(LoginSuccess/Failure/Lockout/PasswordChange) + `auth:unlock` コマンド | — | M |
| **M76** | 監査ログ | `audit_logs` migration + `AuditLog` サービス + `AuditableBehavior`(差分記録) + 改ざん検知ハッシュチェーン(HMAC 連結) | M72 | M |
| **M77** | セキュリティ通知 | `SecurityNotifier`(新規デバイスログイン・パスワード/2FA/トークン変更通知)・デバイス署名クッキー(M72 hashData)経由の新規判定・Notifer/mail 連携・既定は設定で有効化 | M72・M75 | M |
| **M78** | CSP nonce・ヘッダ強化 | リクエスト毎 nonce 生成 + CSP `script-src 'nonce-…'` 自動付与 + `Helpers\Html::script()` nonce 対応 + `Permissions-Policy` 等の既定ヘッダ追加 | M72 | S |
| **M79** | 2FA・パスワード強化 | リカバリーコード(発行・一回限り有効) + ロール別 2FA 強制 + TOTP 検証スロットリング(M75 連携) + パスワード強度バリデータ + `PasswordCompromisedValidator`(HIBP k-anonymity・**既定無効**・オプション) | M75 | M |

**将来検討(本計画に含めない)**: WebAuthn/Passkeys、OAuth2/OIDC クライアント、
キュー/DB セッションのペイロード暗号化、`security.txt` エンドポイント。
必要になった時点で別プランを起こす。

## 推奨実装順序

```
M72 Security コンポーネント（全ての土台）
  ↓
M73 署名付きURL ─ M74 APIトークン（並行可）
  ↓
M75 ログインスロットリング・セキュリティイベント
  ↓
M76 監査ログ ─ M78 CSP nonce（並行可）
  ↓
M77 セキュリティ通知
  ↓
M79 2FA・パスワード強化
```

推奨着手順: **M72 → M73 → M74 → M75 → M76 → M77 → M78 → M79**。

## 実装方針(共通)

- キー管理: **`.env` の `APP_KEY`**(`base64:` 接頭辞 + 32 バイトランダム)を唯一のマスターキーとし、
 用途別キーは HKDF で派生する(暗号化/署名/トークン等で別サブキー)。キーのハードコード禁止。
- `APP_KEY` 未設定時の挙動: 開発環境は自動生成＋ログ警告、**本番(`YII_DEBUG` 相当が off)は例外**。
- 乱数はすべて `random_bytes` / `random_int`。`mt_rand`/`uniqid` をセキュリティ用途に使わない。
- アルゴリズム: 対称暗号は AES-256-GCM(openssl)、署名は HMAC-SHA256、
  KDF は HKDF-SHA256(導出)・PBKDF2-SHA256(必要時)。パスワードは PHP `password_hash`
  (`PASSWORD_ARGON2ID`、サーバー非対応時は bcrypt フォールバック)+`password_needs_rehash`
  によるログイン時の自動再ハッシュフック。
- トークン・確認コード類は **ハッシュ(SHA-256/HMAC)で DB 保存**し、平文は発行時に一回だけ返す。
- 期限付きデータ(署名 URL・トークン・ロック)は expired-at を比較検証し、削除は `Scheduler` や
  migrate に押し付けない(検証時に無効化。後始末コマンドは任意)。
- イベント(M75〜M77)は PSR-14 `EventDispatcher` で発火し、リスナーは既定でコアに登録しない
 (利用者が差し替え・無効化できる。M77 の通知は `SecurityNotifier` が自前で購読)。
- テスト: タイマー・外部 API(HIBP)は差し替え可能にして固定値で検証。FakeMailer/FakeQueue で通知を検証。
- コンフィグ既定は **安全側**(通知 off は M77、HIBP off は M79 を除き、有効系デフォルト)。
  後方互換: 既存アプリ例に影響する変更は example/ を更新して確認する。

## 各マイルストーンの詳細

### M72: `Security` コンポーネント

- 配置: `src/Security/Security.php`(名前空間 `Oikaze\Security`)。`Oikaze\Security\Security` を
 コンテナ設定 `Security` エイリアスで参照可能に。
- API(案):
  - `generateRandomString(int $length = 32): string` / `generateRandomInt(int $min, int $max): int`
  - `encrypt(string $data, ?string $key = null): string` / `decrypt(string $data, ?string $key = null): string`
    ( AES-256-GCM・IV 12 バイト・認証タグ同梱・`base64` で返す・改竄は例外)
  - `hashData(string $data, ?string $key = null): string` / `validateData(string $data, string $hash, ?string $key = null): string|false`
    ( HMAC-SHA256・Yii2 互換の呼び出し系)
  - `hkdf(string $ikm, string $info = '', int $length = 32): string` / `pbkdf2(...)`
  - `passwordHash(string $password): string` / `passwordVerify(string $password, string $hash): bool`
    ( `passwordNeedsRehash` 検出 → LoginSuccess イベントで再ハッシュするための `passwordNeedsRehash(string $hash): bool` も公開)
- `key:generate` コマンド(`src/Console`): `bin/oikaze key:generate` → `.env` への `APP_KEY` 追記 or 表示。
- 完了条件: 往復暗号・改竄検出・HMAC 検証・`key:generate` のテスト。既存 `User` の API トークンは
 `Security::hashData` 系に統合できるが、挙動変更は後続 M74 まで待つ。

### M73: 署名付き URL

- `Web\Url` に `signed(string $path, array $params = [], ?int $ttl = null): string`
 (署名パラメータ `_signature`、期限付きは `_expires`。署名は `Security::hashData` で
 クエリ文字列全体(署名除く)に対して作る)。相対/絶対 URL の両方に対応。
- `src/Web/ValidateSignatureMiddleware.php`: 現在リクエストの URL に対し署名検証
 (期限切れ/署名不一致/改竄 → 403)。ルートミドルウェアとして `ValidateSignature::class` で指定可能に。
- テンプレート: メール確認・退会・ダウンロードリンクの例を guide に示す(実装最小限)。
- 完了条件: 期限内 OK / 期限切れ 403 / 改竄 403 / 期限なし署名で有効、のテスト。

### M74: API トークン管理

- `src/Auth/PersonalAccessToken.php`(AR): `id / user_id / token_hash(sha256, unique) / name /
 abilities(json) / last_used_at / expires_at / created_at`。migration は `src/Db/Migrations` 慣例に従い付属。
- 発行: `PersonalAccessTokenService::issue($identity, string $name, array $abilities = [], ?\DateTimeImmutable $expiresAt = null): string`
 → 平文 `oik_pat_`(ランダム 40 文字)を一回だけ返し、DB は `hash('sha256', 平文)`。
- 検証: `BearerTokenMiddleware` を拡張し `Bearer oik_pat_...` を検証 → identity 引き当て +
 `last_used_at` 更新(同一トークンは一定間隔で間引き) + `abilities` をリクエスト属性に。
 旧形式(既存 `User` の API トークン)との両立も維持。
- ヘルパ: `User::tokenCan(string $ability): bool`・`User::accessToken()`。
- 失効/一覧: サービスの `revoke()/revokeAllFor()/listFor()`。CLI は `auth:token` サブコマンド群(任意)。
- 完了条件: 発行→Bearer 認証→期限切れ/失効で 401・abilities 判定・DB にハッシュのみ保存、のテスト。

### M75: ログインスロットリング・セキュリティイベント

- `src/Auth/LoginThrottler.php`: キー `ログインID|IP` で失敗回数をキャッシュ(PSR-16 既定 File キャッシュ)
 に記録。段階的ロック: 5 失敗→30 秒・以降指数的に延長(上限 1 時間)・成功で全リセット。
 `User::login()` の直前に統合(設定 `throttleLogin` 既定有効)。
- アカウントロック: しきい値設定を併設し、恒久ロックは `locked_until` カラム方式(任意・既定 off)。
 `auth:unlock <login>` コマンド。
- イベント: `src/Events` に `LoginSuccessEvent` / `LoginFailureEvent` / `LoginLockoutEvent` /
 `PasswordChangedEvent` を追加(`AuthEvent` 基底を流用)。
- 完了条件: 連続失敗→ロック→自回復→成功でリセット、イベント発火、のテスト。

### M76: 監査ログ

- `audit_logs` migration: `id / actor_id / actor_ip / user_agent / target_type / target_id /
 action(insert/update/delete/login等) / old_values(json/null) / new_values(json) / created_at`。
- `src/Audit/AuditLog.php`(サービス) + `src/Behaviors/AuditableBehavior.php`:
 Timestamp/Blameable と同系の Behavior。AR に付けるだけで保存前後の差分を JSON で記録。
- ハッシュチェーン: 各行 `prev_hash / hash`(hash = HMAC(prev_hash + 行データ)) で連結。
 `AuditLog::verifyChained(): bool` で改ざん検証(オプション・既定 on)。
- テーブル分割/別接続を設定可能(大量ログ対策)。照合は Query で十分(Soyokaze・GridView UI は範囲外)。
- 完了条件: update → old/new 差分記録、チェーン検証、のテスト。

### M77: セキュリティ通知

- `src/Security/SecurityNotifier.php`: M75 のイベントを購読し、通知対象を設定で選択:
  - 新規デバイスログイン(署名デバイスクッキー `oik_device` を M72 hashData で発行・初回ログイン=新規)
  - パスワード変更・2FA 変更・API トークン発行/失効
- 送信: `Notifier`(mail チャンネル・`FakeMailer` でテスト可能)。**既定は off**
 (利用者が有効化しない限り通知しない)。メールは多言語 `Support\Messages` 対応。
- 完了条件: 初回ログインで 1 通・2 回目で 0 通、パスワード変更で 1 通、のテスト。

### M78: CSP nonce・ヘッダ強化

- リクエスト毎の nonce 生成(`Security`) → リクエスト属性に保持 →
 `SecurityHeadersMiddleware` が CSP に `script-src 'self' 'nonce-<値>'` を追記(nonce モード設定時)。
- `Helpers\Html::script()`(および View の script 出力)が nonce を自動付与。
 nonce モードは**オプトイン**(既存アプリの CSP 設定を壊さない)。
- 追加ヘッダ(既有実装と重複しない分): `Permissions-Policy`・`Cross-Origin-Opener-Policy` /
 `Cross-Origin-Resource-Policy` 等を既定に追加(重複は出力しないように結合)。
- 完了条件: nonce 付与・CSP 生成・ヘッダ重複なし、のテスト。

### M79: 2FA・パスワード強化

- リカバリーコード: 8 個発行・`hash('sha256')` 保存・使用で消費(used_at)・再発行で全部無効化。
 2FA チャレンジ画面で TOTP 代替入力を受け付ける。
- ロール別 2FA 強制: 設定 `forceTwoFactorRoles: string[]`。該当ロールのユーザーが 2FA 未設定なら
 専用画面へ強制リダイレクト(TwoFactorMiddleware 拡張)。
- TOTP 検証も M75 LoginThrottler と同様に失敗スロットリング。
- `src/Validators/PasswordStrengthValidator.php`(長さ/文字種、既定 長さ 8 以上のみ) +
  `PasswordCompromisedValidator`(HIBP k-anonymity・**既定無効**・HTTP クライアント差し替え可)。
- 完了条件: リカバリーコードでの 2FA 代用と一回限り、強制ロールでの回避不可、バリデータ各種、のテスト。

## 完了時の手順(各 M 共通・品質ゲート)

1. 全テスト緑 + PHPStan level 8 エラーゼロ(`composer ci`)
2. 本計画書と `15-roadmap.md` の状態を「✅ 完了(日付・テスト数)」に更新
3. `guide/src/` の利用ガイドに章立て(セキュリティ章)、`CHANGELOG.md`/`UPGRADING.md` 更新
4. `doc/build-guide --strict`・`doc/class-list` 再ビルドし生成物もコミット
5. `src/Soyokaze/DocClassDescriptions.php` に新クラスの説明を追記
6. `feat/security-*` ブランチ → PR → ユーザーがマージ
