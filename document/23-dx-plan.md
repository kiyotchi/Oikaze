# 23. DX / 実運用アセット計画(Phase 5)

Phase 1〜3(M1〜M34)完了後に追加する開発者体験・実運用機能のマイルストーン計画。
Phase 4(Composer 配布)は 2026-12-20 時点で保留(ステイ)のため、本 Phase を先行する。

## マイルストーン一覧

| ID | テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M40** | CLI DX(route/migrate/seed + make 系ジェネレータ) | `route/list`、`migrate:fresh`、`db/seed`、`soyokaze seed`、`soyokaze job`、`soyokaze middleware`、`soyokaze command` | — | M |
| **M41** | テスト支援(WebTestCase + Fake) | `Oikaze\Testing\TestCase`(`get/post/actingAs/assertDatabaseHas`)、`FakeMailer`、`FakeQueue` | — | M |
| **M42** | Debug Toolbar | debug 時レスポンスへのツールバー注入(SQL クエリ計測・route・メモリ・イベント) | M18 計測フック | M |
| **M43** | SoftDeletes trait | `deleted_at` スコープ、`restore()`/`forceDelete()`、CRUD 生成オプション | — | S |
| **M44** | メンテナンスモード | `oikaze down`/`up`、503 応答ミドルウェア | — | S |
| **M45** | Notifier(通知) | mail/database チャンネル、`NotificationInterface`、キュー送信 | M30, M28 | M |
| **M46** | FileStorage 抽象化 | `Storage::disk()`(local)、`storage/` 公式化、UploadedFile 保存先 | M23 | M |
| **M47** | UI タセット | Swagger UI 標準出荷(`/docs` が HTML も出力)、Soyokaze Web UI diff プレビュー | M6, M12, M29 | M |

- 推奨着手順: **M40 → M41 → M42 → M43 → M44 → M45 → M46 → M47**(M43/M44 はどの位置にも挿入可)。
- 品質基準: 各マイルストーン完了時に「全テスト緑 + PHPStan level 8 エラーゼロ」を維持。

---

## M40: CLI DX(route / migrate:fresh / seed / make 系ジェネレータ) — **✅ 完了（2026-12-20）**: 472 tests / 2504 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `oikaze route/list` — UrlResolver(controllers/pathPrefixes/rules)、静的テンプレート、SPA フォールバック設定を一覧表示(`--json` 可)。
- `oikaze migrate:fresh` — 全テーブル DROP(存在確認付き)→ `db/migrate` 再適用。
- `oikaze db/seed` + `soyokaze seed --name=...` — `seeds/DatabaseSeeder.php` 雛形(順次実行)。
- `soyokaze job --name=...` — `jobs/` に `JobInterface` 実装雛形。`--queue=` で既定キュー名。
- `soyokaze middleware --name=...` — PSR-15 雛形。`soyokaze command --name=...` — CLI コマンド雛形(+bin 登録手順出力)。
- テンプレートは `templates/soyokaze/{seed,job,middleware,command}/*.tpl`。

### 受け入れ条件

1. `route/list` に pathPrefixes/rules/コントローラ一覧が表示され、`--json` で機械可読
2. `migrate:fresh` が drop→migrate を再現し、`--confirm` なしでは拒否する
3. `soyokaze seed/job/middleware/command` が lint を通す雛形を生成し `--force`/skip が動く

### 実装メモ

- 新設: `src/Console/{RouteListCommand,MigrateFreshCommand,DbSeedCommand}.php`、`src/Db/Seeder.php`、
  `src/Soyokaze/MakeGenerator.php`、`templates/soyokaze/{seed,job,middleware,command}/*.tpl`(5 種)。
  `bin/oikaze` に `route/list` / `migrate:fresh` / `db/seed` を登録、`SoyokazeCommand` に make 系を統合。
- `Seeder::batchInsert` は空行配列を no-op(雛形の安全起動)。`db/seed` は seeds ディレクトリ内の
  全 *.php を require してから DatabaseSeeder(名前空間対応の自動検出)を実行。
- テストは `bin/oikaze` 実サブプロセス(OIKAZE_LANG=en)で動作確認(5 件)。
  Support 資産: `tests/Support/Controllers/`(SiteController/DocsController/api ItemsController)

---

## M41: テスト支援(WebTestCase + Fake) — **✅ 完了（2026-12-20）**: 477 tests / 2538 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `Oikaze\Testing\TestCase`: `get()/post()/put()/...`(RequestFactory 経由のレスポンス返却)、
  `assertSee()`/`assertSeeInOrder()`/`assertStatus()`、`assertDatabaseHas($table, array)`、`assertDatabaseMissing()`。
- `actingAs(IdentityInterface $identity)` — `Auth\User` へ session 注入。
- `FakeMailer` — `Mail\MailerInterface` 実装で送信記録(assert 用)。既存 `LogMailer::$sentMessages` を踏襲。
- `FakeQueue` — `QueueDriverInterface` の InMemoryQueueDriver をテスト用アダプタ化(`assertPushed`)。
- `swap(MailerInterface::class, $fake)` 的なコンテナ差し替えヘルパ。

### 受け入れ条件

1. `Test\TestCase` 継承テストで HTTP フローエンド→ DB/メール/キューのアサーションが動く
2. `actingAs` + RBAC 保護ページのテストが動く
3. Fake 差し替え後の実装復元が tearDown で安全

### 実装メモ

- 新設: `src/Testing/{TestCase,FakeMailer,FakeQueue}.php`。`runApp()` は既定で ArraySession を
  Session::class に登録(ユーザー config とマージ)。`actingAs` は `Auth\User::identityClass` を
  identity の自クラスに設定しつつ `swap(User::class, $user)` で SessionMiddleware の user 属性を確定する。
- **副次修正**: `Web\Application` 既定 `LogMailer` の `logger` 定義が文字列参照で解決不能だった問題を
  ネスト定義(`['class' => Logger::class]`)に修正。`InMemoryQueueDriver` を非 final 化
  (`FakeQueue` が拡張)。テスト `TestingTestCaseTest` 5 件(Echo/Profile/whoAmI/SendStuff 用
  Support コントローラ)。受け入れ条件 1〜3 を満たす。

---

## M42: Debug Toolbar — **✅ 完了（2026-12-20）**: 482 tests / 2556 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `Oikaze\Web\DebugToolbar`(debug=true 時のみ有効な HTML 注入ミドルウェア):
  SQL クエリ数/合計時間(Connection::getQueryCount 拡張: 時間計測)、現 route(controller::action)、
  ピークメモリ、イベント数、Session/Flash 概要、`OIKAZE_*` env 要約。
- 閉じたフッターバー(`<details>`/`<dialog>` 方式、Tailwind 依存なしの内蔵 CSS)、CSP nonce 対応。
- 既存 MVC/静的テンプレート応答のみ注入(API/JSON 応答は `X-Debug-*` ヘッダのみ)。

### 受け入れ条件

1. debug 時 HTML 応答にツールバーが注入され、非 debug・JSON 応答には出ない
2. SQL クエリ数が M18 の計測と一致し、route 名が表示される

### 実装メモ

- `Connection` に `getQueryTime()/resetQueryStats()`(prepare→execute の経過累計)を追加、
  `Command` の全 execute 経路で `recordQueryDone()` 呼び出し。
- `EventDispatcher` に `public int $dispatchCount` 追加。
- `Web\Application` ctor が debug のときツールバーを自動末尾追加(`$app->debugToolbar` 参照可)。
- テスト `DebugToolbarTest` 5 件(HTML 注入・非 debug 無効・JSON ヘッダ・SQL 数一致・直接 middleware)。

---

## M43: SoftDeletes trait — **✅ 完了（2026-12-20）**: 487 tests / 2589 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `Oikaze\Db\SoftDeletes`: `delete()` → `deleted_at` 設定(物理削除は `forceDelete()`)、
  デフォルトクエリに `deleted_at IS NULL` スコープ(`withTrashed()`/`onlyTrashed()`/`restore()`)。
- 対応マイグレーションに `deleted_at` 列を追加するヘルパ(`$this->softDeletes()` → Column)。
- `soyokaze crud`/`api` 生成オプション `--soft-deletes`(生成コードで restore まで対応)。

### 受け入れ条件

1. delete 後の find/findOne は null、`withTrashed()` で取得、`restore()` で復活
2. `--force` 相当の `forceDelete()` で物理削除

### 実装メモ

- 新設: `src/Db/SoftDeletes.php`(trait。`find()` オーバーライドで `ActiveQuery::$softDeleteColumn`
  を設定 → `one()/all()/count()` fetch 時に `deleted_at IS [NOT] NULL` を andWhere)。`delete()` は
  UPDATE タイムスタンプ(idempotent、beforeDelete/afterDelete イベント)、`restore()`、`forceDelete()`。
- `ActiveRecord::delete()` を `deleteInternal()` へ分解(物理 DELETE の共通経路)、`keyCondition()` public 化。
- `ActiveQuery` に `withTrashed()/onlyTrashed()`(`withTrashed=true` は onlyTrashed を解除)。
- **QueryBuilder 修正**: 論理条件(list 形式)のオペランドで生 SQL **文字列**を `(sql)` として結合
  (従来は文字列オペランドを operator とみなして捨てており、スコープ結合が無効になっていた)。
- テスト `SoftDeletesTest` 5 件＋ `M240115000008_create_soft_posts.php` + `SoftPost` モデル。

---

## M44: メンテナンスモード — **✅ 完了（2026-12-20）**: 492 tests / 2613 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `oikaze down [--message=...] [--retry=60]` / `oikaze up` — `runtime/down` JSON ファイル方式。
- `MaintenanceModeMiddleware`(PSR-15): 存在時に 503(HTML 用簡易ページ + API 用 Problem Details)、
  `Retry-After`、`X-Oikaze-Message`。`--secret` 指定時は `/` に cookie で通過(バイパス)。
- `Application` の `middlewares` 前段に自動追加(`'maintenance' => false` で無効化)。

### 受け入れ条件

1. `down` 中は全リクエストが 503 + Retry-After、`up` で即解除
2. 秘密 URL/cookie でバイパス可能

### 実装メモ

- 新設: `src/Web/MaintenanceModeMiddleware.php`(setDown/setUp/isDown/downPayload ライフサイクル API、
  HTML/Problem Details 応答、Cookie/秘密パス バイパス)、`src/Console/{MaintenanceCommand,
  MaintenanceUpCommand}.php`、bin 登録 `down`/`up`。`Application` はミドルウェア先頭へ自動追加。
- i18n: `error.status.503`(ja/en)、cli `maintenance*` 4 キー。
- テスト `MaintenanceModeTest` 5 件(ライフサイクル・503 応答・JSON Problem Details・シークレット
  パス+クッキー+誤クッキー・自動追加/無効化)＋bin/oikaze 実行確認。

---

## M45: Notifier(通知) — **✅ 完了（2026-12-20）**: 498 tests / 2637 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `Oikaze\Notification\{Notification,NotificationInterface}`: `toMail(User): Message`、`toDatabase(): array`、
  `via(): list<string>`(既定 `['mail']`)。
- `Notifier`: `send(mixed $notifiable, NotificationInterface $notification)` — mail は `Mail\MailerInterface`、
  database は `notification` テーブル(notifiable_type/id、type、data(JSON)、read_at)へ INSERT。
- `sendQueued` — Queue(M28)経由の遅延送信(ジョブ雛形同梱)。
- `readNotifications()`/`markRead()` ヘルパ。`soyokaze notification --name=...` 雛形(オプション)。

### 受け入れ条件

1. `via(['mail','database'])` でメール送信 + DB 行が作られる
2. `sendQueued` が FakeQueue(M41)で検証可能
3. 未読/既読の切替が動く

### 実装メモ

- 新設: `src/Notification/{NotificationInterface,Notification,Notifier,SendNotificationJob}.php`
  + Support 資産(`tests/Support/Notifications/{Welcome,BillingAlert}Notification.php`)。
- `SendNotificationJob::handle` はコンテナの Connection(空 dsn はスキップ)→ `AR::getDb()` フォールバック
  で接続解決。notifiable の解決は IdentityInterface 実装 AR の `findIdentity` に限定。
- テスト `NotifierTest` 6 件(mail 経由/FakeMail、mail+database、database 単独、
  sendQueued→FakeQueue で assertPushed + ジョブ実行で再送、未読/既読、types フィルタ)。

---

## M46: FileStorage 抽象化 — **✅ 完了（2026-12-20）**: 498 tests / 2637 assertions、phpstan 0（Redis 1 件 skip）。

### スコープ

- `Oikaze\Storage\Storage`(PSR 風ファサード): `disk('local')` → `LocalFilesystemAdapter`。
- API: `put/get/exists/missing/delete/copy/move/visibility`、URL 生成(`storage/` 公開パス)。
- `StorageMiddleware`(M23 AssetsMiddleware の `storage/` 版)で公開配信。
- `UploadedFile::storeAs($path, $disk)` / `store($path)` が Storage を使うよう拡張(後方互換)。
- アダプタは将来の S3 等に備えた interface のみ(実装は local のみ; クラウドは将来課題)。

### 受け入れ条件

1. `storage/` に保存→公開 URL で HTTP 取得が可能
2. UploadedFile::storeAs 経由の保存が動く
3. アダプタ interface の上で local 実装が動き、将来差し替え可能

### 実装メモ

- Storage ルートは既定 `<app>/storage`(`Storage::defaultRoot()` = CWD、Web アプリでは
  `Storage::configure(['local' => <app>/storage])` を index.php で明示推奨)。`storage/public/*` のみ
  `StorageMiddleware` で公開(それ以外は物理パスのみ)。
- アダプタは `StorageAdapterInterface` の上に local のみ同梱(S3/cloud は将来課題—`setDisk()` で差し替え)。
- テスト `StorageTest` 6 件(put/get/delete 巡回・URL マッピング+middleware 200/404/traversal・
  カスタム disk・未知 disk・`storeAs`/`store`・失敗アップロード拒否)。

---

## M47: UI タセット(Swagger UI + Soyokaze diff) — **✅ 完了（2026-12-20）**: 509 tests / 2701 assertions、phpstan 0（Redis 1 件 skip）。**Phase 5 完了**。

### スコープ

- `/docs` が `Accept: text/html` のとき Swagger UI HTML(CDN 参照、openapi.yaml URL 埋め込み)を、
  デフォルトは引き続き YAML を返す(後方互換)。ApiGenerator/DocsController テンプレ更新。
- Soyokaze Web UI(M12 GeneratorHub)に **diff プレビュー**: dry-run 時に既存ファイルとの unified diff
  (`--force` 上書き時の削除行/追加行)を表示、適用前に確認できる。M6 持ち越し「diff 表示」の完了。

### 受け入れ条件

1. `/docs` の HTML応答で Swagger UI が読み込まれ、YAMN は従来どおり
2. soyokaze dry-run で diff が見え、既存ファイルの SKIP/上書き判断が事前に分かる

### 実装メモ

- `templates/soyokaze/api/docs.tpl` — `Accept: text/html` のみ Swagger UI(既定/JSON は YAML のまま)。
- 新設 `src/Soyokaze/FileDiff.php`(LCS unified diff、行丸め 160 文字)、`UiController::actionPreview`
  が各エントリに `hunks` を付与、`templates/soyokaze/ui/preview.tpl` で色付き diff 表示。
- テスト `SwaggerAndDiffTest` 5 件(生成 DocsController で HTML Swagger UI/YAML 既定/JSON、
  FileDiff の status/hunks/挿入削除、UiPreview の hunks 供給)。

---

## リスクと対応

| リスク | 対応 |
|---|---|
| DebugToolbar が全応答を巻き込む | HTML 応答のみ・API はヘッダ・`debug=false` で完全に無効 |
| Fake が実装詳細に依存 | MailerInterface / QueueDriverInterface(M28)の public API のみ使用 |
| Notifier の DB チャンネルが AR 依存 | notifiable は id+type のみ保存(AR 固定にしない) |
| Storage の公開配信がパストラバーサルの温床 | AssetsMiddleware 実績の realpath 検証を再利用 |
| diff 表示のエンコーディング破損 | mb_* 系 + HTML encode で出力 |

## 実装タスク(全マイルストーン横断)

- [ ] M40〜M47 それぞれ: 実装、テスト、ドキュメント(06/08/09/11 系)、ロードマップ更新
- [ ] 完了時は `document/15-roadmap.md` の状態を「✅ 完了(日付・テスト数)」へ更新
