# 07. セッション・認証（DBセッション構造）

## 目的
- DB 保存セッション（SessionHandler 内蔵）
- クッキーベースのログイン（Identity/User コンポーネント）
- API 用トークン認証（JWT の代替としてシンプルな DB トークン）

## DBセッション
```php
namespace Oikaze\Web\Session;

class DbSession extends \Oikaze\Web\Session\Session implements \SessionHandlerInterface {
    public string $table = '{{%session}}';
    public \PDO $db;
}
```
テーブル:
```sql
CREATE TABLE session (
  id VARCHAR(128) PRIMARY KEY, -- 長すぎるとDB制約次第のため短縮版
  expire INTEGER NOT NULL,
  user_id INTEGER NULL,
  data BLOB
);
```
- `gc` はリクエスト確率 or worker(10-worker-queue.md) の日次ジョブ。
- テーブル定義はマイグレーションとして生成（Soyokaze と共有）。
- メモリセッション（テスト用）/ ファイルセッションも用意し、インターフェース切替。

## IdentityInterface
```php
namespace Oikaze\Auth;

interface IdentityInterface {
    public static function findIdentity(string $id): ?static;
    public static function findIdentityByToken(string $token, ?string $type = null): ?static;
    public function getId(): string;
    public function getAuthKey(): string;   // クッキー固定情報
}
```
- ActiveRecord で `IdentityTrait` を用意し、User モデルに付けるだけで認証可能にする。
- `getAuthKey()` は `auth_key` カラム前提（Soyokaze の認証生成で自動作成）。

## User コンポーネント
```php
namespace Oikaze\Auth;

class User extends \Oikaze\Base\Component {
    public string $identityClass;      // app\User::class
    public int $loginDuration = 1209600; // 2週間
    public function login(IdentityInterface $identity, int $duration = 0): bool;
    public function logout(): void;
    public function getIdentity(): ?IdentityInterface;  // セッション/クッキー復元
    public function can(string $permission, array $params = []): bool;
    public function getDbSession(): ?array;             // 現在のセッション行
}
```
- `@` アクセス制御: routesごとに `AuthFilter` middleware（`rules()` で `allow/deny/actions` 記法は二期、まずは middleware 指定）。

## RBAC / 認可（M20 実装済み）

### マネージャ

- `Oikaze\Auth\Rbac\AuthManager` インターフェース: `addRole` / `addPermission` / `removeRole` / `removePermission` /
  `hasRole` / `hasPermission` / `addChild` / `removeChild` / `assign` / `revoke` / `getRolesByUser` /
  `getPermissionsByUser` / `can($userId, $permission, $params = [])`
- `InMemoryAuthManager`: テスト・小規模向け（プロセス内配列）
- `DbAuthManager`: テーブル `auth_item`（name PK, type=role|permission, description, created_at, updated_at）、
  `auth_item_child`（parent, child）、`auth_assignment`（item_name, user_id, created_at）
  - テーブル作成: `DbAuthManager::createTables($connection)` または `bin/oikaze rbac/init`（冪等）
  - 階層は role → role / role → permission など任意段。`addChild()` は循環を検出して `InvalidConfigException`
  - ゲスト判定は userId `'guest'`。`guest` ロールが存在すれば自動的に適用される
- Application の components に登録すると `Auth\User` に自動注入される:

```php
'components' => [
    \Oikaze\Auth\Rbac\AuthManager::class => [
        'class' => \Oikaze\Auth\Rbac\DbAuthManager::class,
        'connection' => $db,
    ],
],
```

### User::can()

- `AuthManager` 未設定時: `can()` は従来互換のため常に `true`（`hasRole()` も同様）
- 設定時: `can('post.edit')` はログイン中ユーザー ID（ゲストは `'guest'`）の到達可能なパーミッションで判定
- `getRoles()`（継承ロール込み）、`hasRole($role)`、`getAuthManager()` を追加

### AccessControl ミドルウェア（PSR-15）

```php
'middlewares' => [
    SessionMiddleware::class, // request attribute "user" を設定
    ['class' => \Oikaze\Web\AccessControl::class, 'rules' => [
        ['allow' => true,  'actions' => ['index', 'view'], 'roles' => ['?', '@']],
        ['allow' => true,  'actions' => ['edit'], 'permissions' => ['post.edit']],
        ['allow' => false, 'actions' => ['delete'], 'roles' => ['?']],
        ['allow' => true,  'roles' => ['admin']],
    ], 'loginUrl' => '/site/login'],
],
```

- ルールは配列順。最初に一致したルールの `allow`（既定 true）で決定し、未一致は拒否
- ルールキー: `allow` / `actions`（`'*'` 可）/ `verbs` / `roles`（`'?'` ゲスト・`'@'` 認証済み）/
  `permissions` / `ips`（完全一致・IPv4 CIDR・`'*'`）/ `matchCallback(request, action)`
- `only` / `except` でチェック対象アクションを限定。アクションは request attribute `action` か
  パス `/{controller}/{action}` から推定（省略・数字は `index`）
- 拒否時の挙動: `denyCallback(request)` が Response を返せば採用 → ゲストかつ `loginUrl` 指定なら 302 →
  それ以外は `HttpException`（ゲストは `guestStatusCode` 既定 403、認証済みは 403）
- `User` は public プロパティ `user` または request attribute `user` から解決

### Soyokaze UI の保護

- `UiAccess` は従来の二重条件（`OIKAZE_ENABLE_UI=true` かつ `OIKAZE_DEBUG=true`）に加え、
  ユーザーが存在し `User::can('soyokaze')` が false なら 403 を返す
- RBAC 未設定時は `can()` が true のため、既存の env + debug 条件のみで動作する（後方互換）

## API トークン認証
- `findIdentityByToken()` 実装を使い、`Authorization: Bearer xxx` or `X-Token` ヘッダで。
- トークンはランダム 64 文字・ハッシュ保存・有効期限カラム付き。Soyokaze が生成。

## 認証付帯機能（M30）

### Mailer（`Oikaze\Mail\`）

```php
// Message: fluent builder (from/to/cc/bcc/subject/text/html/attachments/headers)
$mailer = new \Oikaze\Mail\LogMailer($logger);   // 既定。送信内容をログへ（テスト検証可: $mailer->sentMessages）
$mailer->send((new Message('user@example.com'))->from('no-reply@app.test')->subject('Hi')->text('...'));
$mailer = new \Oikaze\Mail\PhpMailer();          // PHP mail()（件名は RFC 2047 エンコード）
```

Application は既定で `MailerInterface` を LogMailer として登録（`components` で上書き可:
`'\Oikaze\Mail\MailerInterface::class' => ['class' => PhpMailer::class]`）。
メール本文テンプレートは ja/en カタログの `mail` カテゴリ（`passwordReset.{subject,body}`、`emailVerify.{subject,body}`）。

### パスワードリセット（`Oikaze\Auth\PasswordResetService`）

```php
$service = new PasswordResetService($connection, $mailer, User::class);
$token = $service->request($email, fn (string $t) => '/auth/reset?token=' . $t); // トークンをメール送信
$service->confirm($token, $newPassword);   // 有効期限(既定1時間)・単回使用（used_at Claim）・auth_key 再生成
$service->prune(7);                        // 古いトークンの清掃（Scheduler 向け）
```

トークンは sha256 ハッシュで `password_reset_token` テーブルに保存（平文はメールの URL にだけ存在）。
テーブルは `ensureTable()` で自動作成、`soyokaze auth --with-password-reset` のマイグレーションにも含まれる。
未知のメールアドレスにはメールを送らず null を返す（アカウント存在の非開示）。

### メール確認（`Oikaze\Auth\EmailVerificationService`）

```php
$service->request($user, fn (string $t) => '/auth/verify-email?token=' . $t);  // 確認メール
$service->confirm($token);   // → users.email_verified_at を設定
$service->isVerified($user); // 列が無い環境では常に true（ゲート不要）
$service->ensureSchema($user); // users.email_verified_at 列の追加・トークンテーブル作成
```

### 2FA（RFC 6238 TOTP）

```php
$totp = new \Oikaze\Auth\Totp();               // SHA-1 / 30秒 / 6桁 ±1 ウィンドウ
$secret = $totp->generateSecret();                // base32 (160bit)
Totp::otpauthUri('My App', $email, $secret);      // QR 用 enrollment URI
$totp->verify($secret, $code);                    // RFC 6238 テストベクタで検証済み
$totp->verifyIdentity($identity, $code);          // two_factor_secret 属性の検証
```

ログイン後の検証ステップは `Oikaze\Web\TwoFactorMiddleware`（`two_factor_secret` を持つユーザーのみ。
セッション `__2fa_verified` に通過記録。`TwoFactorMiddleware::markVerified($session, $id)` で設定）。
`verifyRoute` は設定変更可。

### `soyokaze auth` のオプション（M30）

`bin/oikaze soyokaze auth --with-password-reset --with-email-verification --with-two-factor`
— 対応する users マイグレーション列・トークンテーブル、`actionRequestReset` / `actionReset` /
`actionVerifyEmail` / `actionVerifyTwoFactor` アクション、`request-reset` / `reset` / `verify-2fa`
ビューを生成する（無指定時は従来どおり login/logout のみ）。

## 実装タスク
- [ ] SessionHandler 抽象 + DbSession + FileSession + ArraySession(テスト)
- [ ] IdentityInterface + IdentityTrait
- [ ] User コンポーネント（login/logout/autoLogin/getIdentity）
- [ ] session/auth_key マイグレーション雛形
- [ ] API トークン認証
- [ ] 簡易RBAC（3テーブル、N=1階層）

## 受け入れ条件
- ログイン → 再訪時クッキーで自動ログインまでが動く
- DBセッションが実際の DB 行と同期している（テスト）

## Flash メッセージ（M23 実装済み）

- `SessionStoreInterface` に `setFlash(string $key, mixed $value)` / `getFlash(string $key, mixed $default = null, bool $delete = false)` /
  `getAllFlashes(bool $delete = false)` / `hasFlash` / `removeFlash` / `advanceFlashes()` を追加
  （`FlashTrait` を `Session` / `ArraySession` が使用）
- ライフサイクル: リクエスト N で `setFlash` → 同じリクエストでも読み取り可 → リクエスト N+1 開始時に
  `SessionMiddleware` が `advanceFlashes()` を呼び利用可能に → リクエスト N+2 で消滅
- コントローラ:
  - `$this->flash('notice', 'Saved!')`（設定）／`$this->flash('notice')`（取得）
  - `$this->redirectWithFlash('/next', 'notice', 'Saved!')` — Flash を設定して 302 リダイレクト
  - `render()` は `$flash`（全 Flash の配列）をビューとレイアウトの変数へ注入する
    （テンプレートで `$flash['notice'] ?? null` を参照）

## Notifier / 通知(M45 実装済み)

`Oikaze\Notification\{NotificationInterface, Notification, Notifier, SendNotificationJob}`:

```php
$notifier = new Notifier($connection, $mailer, $queueDriver);   // LogMailer 既定
$notifier->send($user, new WelcomeNotification());              // via() のチャンネルへ送信
$notifier->sendQueued($user, $n, queue: 'mails');               // SendNotificationJob でキュー投入(M28)

class WelcomeNotification extends \Oikaze\Notification\Notification
{
    public function via(): array { return ['mail', 'database']; }
    public function toMail(object $n): \Oikaze\Mail\Message { return self::buildMail($n, 'Welcome', '...'); }
    /** @return array<string, mixed> */
    public function toDatabase(object $n): array { return ['title' => 'Welcome']; }
}
```

- チャンネル: 'mail' → `MailerInterface`(notifiable の `email` を `Notification::recipient()` で解決)、
  'database' → `notification` テーブル(notifiable_type/id、type、data JSON、read_at、created_at。`ensureSchema()` で自動作成)。未知チャンネルは警告ログでスキップ。
- 読み戻し: `$notifier->notifications($user, types: [...], read: true|false|null)`、
  `markRead($user, $id)`、`markAllRead($user)`。
- Queue: `SendNotificationJob` — notifiable は type+id ペア(直列化モデル非依存)。ワーカーは
  コンテナ/`AR::getDb()` から接続を解決し `Notifier::send` を再実行。`FakeQueue`(M41)で検証可。
