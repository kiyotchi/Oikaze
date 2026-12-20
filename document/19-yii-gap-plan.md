# 19. Yii2 ギャップ解消計画（Phase 2 / M18〜M31）

## 目的

Phase 1（M1〜M17）で MVC・ActiveRecord・Validation・Auth・CLI/Queue・Soyokaze（Gii 相当）・
i18n・Ajax バリデーション・静的テンプレートまで実装した。本計画は Yii2 とのギャップ分析で
洗い出した **優先度「高」「中」の全項目** を実装するためのマイルストーン計画である。

- Yii2 にはない Oikaze 独自機能の SPA 支援（Phase 3 / M32〜M34）は **document/20-spa-plan.md** を参照。

- 基準状態: M1〜M17 完了、**196 tests / 818 assertions 全緑、PHPStan level 8 エラーゼロ**
- 品質基準: 各マイルストーン完了時に「全テスト緑 ＋ PHPStan level 8 エラーゼロ」を維持する
- 方針: Yii2 の挙動・命名を踏襲しつつ、内部は PSR-11 DI コンテナ／PSR-7・15 を維持する。
  既定の既存挙動は後方互換を保つ（新しい機能はオプトインまたは既定値で現状維持）。
- 対象外（優先度「低」）: `Yii::$app` グローバル、Bootstrap/jQuery 系拡張、Asset converter、
  HttpClient、FileHelper、プロファイラ、テストフィクスチャ群、Gii 全テーマ再現。

## 対象スコープ（優先度：高・中）

| 区分 | 項目 | 対応マイルストーン |
|---|---|---|
| 高 | **Eager Loading / リレーション拡張（明示要望のため最優先）** | M18 |
| 高 | キャッシュ層（PSR-6 / PSR-16） | M19 |
| 高 | RBAC / 認可（`User::can()` 実装 ＋ AccessControl） | M20 |
| 高 | URL 生成・UrlRule（`createUrl` / `Url::to`） | M21 |
| 高 | Behaviors / PSR-14 EventDispatcher | M22 |
| 高 | Flash メッセージ・リクエスト/アップロード補助・Cookie | M23 |
| 高 | （上記 M18 に含む） | — |
| 中 | Widget / View 拡張（ActiveForm・DetailView・ListView 等） | M24 |
| 中 | Modules（モジュール分割・ルーティング） | M25 |
| 中 | 追加 Validators（url/ip/date/file 等）・条件付きルール | M26 |
| 中 | DB ドライバ・Schema・Migration 操作・AR 補助 | M27 |
| 中 | Logger 複数ターゲット・Console 補助・Queue ドライバ・Scheduler | M28 |
| 中 | REST 補助（Serializer・版管理）・RateLimiter・CORS・HTTP 補助 | M29 |
| 中 | 認証付帯機能（Mailer・パスワードリセット・メール確認・2FA） | M30 |
| 中 | i18n 高度化（Formatter・複数ソース・生成物の i18n 完了） | M31 |

## マイルストーン一覧と依存関係

| ID | テーマ | 主な成果物 | 依存 | 規模 |
|---|---|---|---|---|
| **M18** | Eager Loading / リレーション拡張 | `with()` / `joinWith()` / `hasOne` / `via` / `asArray` / `batch` / `each` / `indexBy`、CRUD の N+1 解消 | — | L |
| **M19** | キャッシュ層 | PSR-6/16、File/Array/Db Cache、`Cache` コンポーネント、Query キャッシュ | — | M |
| **M20** | RBAC / 認可 | `AuthManager`、`DbAuthManager`、`User::can()`、`AccessControl`、Soyokaze UI 保護 | M19（任意） | L |
| **M21** | URL 生成・UrlRule | `UrlManager`/`UrlRule`、`createUrl()`、`Url::to()`、suffix | — | M |
| **M22** | Behaviors / PSR-14 | `Behavior`、`Component::attachBehavior`、`__call` 委譲、`EventDispatcher`、AR Behaviors | — | M |
| **M23** | Flash・Request/Upload/Cookie | `Session::setFlash()` 等、`Request` ヘルパー、`UploadedFile`、`Cookie` | M22（イベント任意） | M |
| **M24** | Widget / View 拡張 | `Widget` 基底、`ActiveForm`、`DetailView`、`ListView`、`Breadcrumbs`、`LinkPager`、`Pjax`、`renderAjax`、フラグメントキャッシュ | M19, M22, M23 | L |
| **M25** | Modules | `Module` 基底、`modules` 設定、モジュールルーティング/レイアウト | M21 | M |
| **M25+** | Soyokaze モジュール雛形生成 | `ModuleGenerator`、`new --module`、`soyokaze module` | M25 | S |
| **M26** | 追加 Validators | url/ip/date/datetime/time/file/image/exist/filter/in/captcha、`when`、HTML5 属性 | M23 | M |
| **M27** | DB/Schema/Migration/AR 補助 | PostgreSQL Schema、Migration 操作拡充、migration ジェネレータ、AR 補助 | — | L |
| **M28** | Logger / Console / Queue / Scheduler | 複数ターゲット Logger、対話/進捗/テーブル、Queue ドライバ抽象化、Scheduler | M19（任意） | M |
| **M29** | REST / セキュリティ / HTTP | Serializer、RateLimiter、CORS、Content Negotiation、ETag、セキュリティヘッダ | M19, M22 | M |
| **M30** | 認証付帯機能 | Mailer、パスワードリセット、メール確認、TOTP 2FA | M23, M26 | L |
| **M31** | i18n 高度化 | `Formatter`（日付/数値/通貨）、メッセージソース拡張、生成物 i18n 完了 | M15, M24, M26 | M |

### 推奨実装順序

```
M18 Eager Loading（明示要望・最優先）
  ↓
M19 Cache ──┬─→ M20 RBAC
            ├─→ M24 Widget（+ M22, M23）
            └─→ M29 REST/Security（+ M22）
M21 URL 生成 ──→ M25 Modules
M22 Behaviors/PSR-14 ──→ M23 Flash/Request/Upload ──→ M26 Validators ──→ M30 Auth
M27 DB/Migration/AR（独立・並行可）
M28 Logger/Console/Queue（独立・並行可）
M31 i18n 高度化（M24/M26 完了後）
```

推奨着手順: **M18 → M19 → M21 → M22 → M20 → M23 → M24 → M25 → M25+ → M26 → M27 → M28 → M29 → M30 → M31**。
M27 / M28 は独立性が高く、並行着手も可能。

---

## M18: Eager Loading / リレーション拡張（最優先） — **✅ 完了（2026-12-17）**: 203 tests / 911 assertions、phpstan 0。

### 目的

`Message::find()->with('user')->all()` 相当の **Eager Loading（一括先読み）** により N+1 を解消する。
あわせて Yii2 ActiveRecord のリレーション・クエリ補助を揃える。

### スコープ / API

```php
// Eager Loading（文字列 / 配列 / クロージャ / ドット記法ネスト）
Message::find()->with('user')->all();                       // 2 クエリ（messages + users IN）
Message::find()->with(['user', 'comments'])->all();
Message::find()->with(['user' => fn (ActiveQuery $q) => $q->where(['status' => 1])])->all();
Message::find()->with('user.profile')->all();               // ネスト先読み

// JOIN + 先読み
Message::find()->joinWith('user', 'LEFT')->where(['users.status' => 1])->all();

// リレーション定義
protected function hasOne(string $class, array $link): ActiveQuery;   // 1:1
// via / viaTable（中間テーブル）
return $this->hasMany(Group::class, ['id' => 'group_id'])
    ->viaTable('user_group', ['user_id' => 'id']);

// 結果整形・反復
Message::find()->asArray()->all();          // 連想配列の配列
Message::find()->indexBy('id')->all();      // id => model（callable も可）
foreach (Message::find()->batch(100) as $rows) { /* 100 件ずつ */ }
foreach (Message::find()->each(100) as $model) { /* 1 件ずつ・メモリ一定 */ }
```

- `ActiveRecord` 側の追加 API: `setRelated(string $name, mixed $value)`、`getRelated(string $name, bool $refresh = false)`、
  `populateRelation(string $name, mixed $value)`、`isRelationPopulated(string $name)`、`unsetRelation()`。
  `__get()` は「属性 → 先読み済み `__related` → `get{Relation}()` 遅延ロード」の順で解決する。
- `ActiveQuery::with()` の内部形式: 正規化した `array<string, \Closure|null>` を保持。
  `all()` 後にリレーションごとに 1 クエリ（`WHERE 関連列 IN (親キー一覧)`）を実行して親へ分配する。
  `belongsTo`/`hasOne` は単一値、`hasMany` は配列として `__related` に設定する。
- ネスト（`user.profile`）: 親へ展開後、関連モデル群に対して子の `with()` を適用する。
- `via()`/`viaTable()`: 中間テーブルを経由する関連の取得（最初は `hasMany` 経由のみ、`viaTable` を必須）。
- `joinWith()`: 関連テーブルを `INNER JOIN` / `LEFT JOIN` で結合して絞り込み・並び替えに使う。
  選択列は主テーブル中心とし、取得後に対象リレーションを Eager Load する（Yii2 の結果と同等）。
- `batch()`/`each()` は `LIMIT/OFFSET` ではなく主キー条件のカーソル方式（キー昇順の `>` 比較）で
  途中変更に影響されにくくする。`indexBy()` は `Query` にも追加。

### 実装タスク

- [x] `ActiveRecord`: `__related` 優先の `__get`、`setRelated/getRelated/populateRelation/isRelationPopulated/unsetRelation`
- [x] `ActiveQuery::with()`（文字列・配列・クロージャ・ドット記法のネスト）
- [x] Eager Load 実行エンジン（`IN` 一括クエリ、belongsTo/hasOne 単一、hasMany 配列、親キー null/空の扱い）
- [x] `hasOne()`、`via()` / `viaTable()`（中間テーブル）
- [x] `joinWith()`（INNER/LEFT）、`asArray()`、`batch()` / `each()`、`indexBy()`（ActiveQuery / Query）
- [x] `Connection` にクエリ実行回数の計測フック（テスト用・`queryCount` リセット可）
- [x] CrudGenerator: FK relation 列を持つ一覧で `with([...])` を生成し GridView の N+1 を解消
- [x] テスト: `with` でクエリ数 2、ネスト先読み、クロージャ絞り込み、viaTable、joinWith の絞り込み、
      `asArray` / `indexBy` / `batch` / `each`、既存リレーション E2E 回帰、生成 CRUD のクエリ数
- [x] ドキュメント: `document/05-database.md` に Eager Loading / リレーション拡張を追記

### 受け入れ条件

1. `with('user')` で N 件取得時に実行クエリが 2 回（主クエリ＋IN クエリ）で、`$messages[$i]->user` が取得できる
2. ネスト `with('user.profile')` とクロージャ付き `with([...])` が動作する
3. `viaTable` で中間テーブル経由の関連が取得でき、`batch()` / `each()` が全件を順に返す
4. 生成 CRUD の FK 列一覧で N+1 が発生しない
5. 全テスト緑・PHPStan level 8 エラーゼロ

---

### 実装メモ

- `ActiveRecord`: `__get` が属性 → 先読み済み `__related` → 遅延 `getXxx()` の順で解決。
  `populateRelation()` / `setRelated()` / `getRelated()` / `isRelationPopulated()` / `unsetRelation()` /
  `unsetRelations()` / `getPopulatedRelations()`、関係解決用 `getRelationQuery()`（Yii2 形式 `getXxx(): ActiveQuery`）、
  `hasOne()` を追加。旧形式（モデルを直接返す getter）は遅延フォールバックで互換維持。
- `ActiveQuery`: `with()`（文字列・配列・クロージャ・ドット記法ネスト）、`joinWith()`（INNER/LEFT、via は Eager にフォールバック）、
  `asArray()`、`viaTable()`、`batch()` / `each()`（主キーカーソル）、`indexBy()`（`Query` 共通）。
  `all()` / `one()` は Eager Loading と asArray に対応。`ActiveQuery::one()` の戻り値は `ActiveRecord|array|null`。
- `src/Db/RelationLoader.php`: 直接リレーションは `IN` 1 クエリ、viaTable は中間テーブル 1 クエリ＋関連 1 クエリ。
  複合リンクは OR-of-ANDs、null の親キーはスキップ、ネストは先読みした関連モデルへ再帰適用。
- `Query`: `indexBy()`、`fetchRows()`。`Connection`: `recordQuery()` / `getQueryCount()` / `resetQueryCount()`（テスト用計測）。
- `ModelGenerator`: belongsTo の生成を Yii2 形式 `getXxx(): \Oikaze\Db\ActiveQuery { return $this->hasOne(...); }` に変更
  （旧生成コードはリンク条件が付かない既存不具合もあった）。
- `CrudGenerator`: FK relation 列がある一覧コントローラに `->with([...])` を生成（GridView の N+1 解消）。
- テスト: `tests/Unit/EagerLoadingTest.php`（7 件）— 2 クエリ検証、ネスト・クロージャ・hasMany、viaTable（遅延/viaOn/Eager）、
  joinWith（INNER/LEFT）、asArray/indexBy/batch/each、関係ヘルパー・旧 getter フォールバック、生成 CRUD のクエリ数。
  `RelationsGeneratorTest` の期待値を新生成形式へ更新。

## M19: キャッシュ層（PSR-6 / PSR-16） — **✅ 完了（2026-12-17）**: 219 tests / 1107 assertions、phpstan 0。

### 目的

設定・スキーマ・クエリ結果・ビュー断片をキャッシュする共通基盤を用意する。
CLAUDE.md の方針どおり PSR-6 を標準とし、PSR-16 の簡易アダプタを提供する。

### スコープ / API

- 依存追加: `psr/cache ^3`、`psr/simple-cache ^3`
- `src/Cache/`:
  - `CacheItemPoolInterface` 実装: `FileCache`（既定・ディレクトリ `runtime/cache`）、`ArrayCache`（テスト用）、
    `DbCache`（テーブル `cache_item`・必要に応じて）、`ApcuCache`（ext-apcu があれば）
  - `SimpleCacheAdapter implements \Psr\SimpleCache\CacheInterface`（PSR-6 プールのラッパ）
  - `Cache`: Yii2 ライクな薄いファサード/コンポーネント（`getOrSet(key, callable, ttl)`、`delete`、`flush`、
    ヒット/ミスカウンタ）。Application コンテナに `Cache::class` を登録（既定 FileCache）
  - `CacheItem` / キー検証（PSR-6 の予約文字 `{}()/\@:` ガード）
- クエリキャッシュ:
  - `Query::cache(int|string|null $duration)` / `ActiveQuery::cache()` を追加。
    SQL＋バインドパラメータからキャッシュキーを生成し、`all/one/scalar/column/count` をキャッシュ。
  - 書き込み系（`save/insert/update/delete`）は既定で自動無効化しない（Yii 同様、用途は読み取り専用クエリ）。
  - `Connection::getSchema()` のスキーマ取得結果も任意でキャッシュ可能に（`schemaCacheDuration`）
- `CacheFlushCommand` を `Cache::flush()` ベースに変更（未設定時は従来のファイル削除へフォールバック）
- フラグメント/ビューキャッシュ（`View::cache()`）は M24 で接続する。

### 実装タスク

- [x] `psr/cache` / `psr/simple-cache` 依存追加と `src/Cache/` 基盤
- [x] `ArrayCache` / `FileCache`（TTL・期限切れ削除・アトミック書き込み・壊れたエントリの扱い）
- [x] `SimpleCacheAdapter`（PSR-16、`getMultiple/setMultiple/deleteMultiple/has/clear` 含む）
- [x] `Cache` コンポーネント（`getOrSet`、`flush`、ヒット/ミス計測）と Application 既定登録
- [x] `Query::cache()` / `ActiveQuery::cache()`（キー生成、TTL、null の扱い）
- [x] `CacheFlushCommand` の統合、`DbCache`（任意・マイグレーション案内）と `ApcuCache`（任意）
- [x] テスト: PSR-6/16 契約テスト、TTL/期限切れ、FileCache 永続化、`getOrSet` の呼び出し回数、
      クエリキャッシュで DB 実行回数が減ること
- [x] ドキュメント: `document/01-core-and-di.md` または新節にキャッシュ設計を追記

### 受け入れ条件

1. PSR-6 の `getItem/save/deleteItem/clear/hasItem` と PSR-16 の基本操作がテストで通る
2. `$cache->getOrSet('key', fn () => 'v', 60)` が 2 回目にファクトリを呼ばない
3. `Query::cache(60)` を付けた読み取りクエリが 2 回目に DB を叩かず、TTL 経過後に再取得する
4. 既存の `cache/flush` コマンドとテストが後方互換で動く

---

### 実装メモ

- `composer.json` に `psr/cache ^3.0` / `psr/simple-cache ^3.0` を追加。
- `src/Cache/`:
  - `CacheItem`（PSR-6 アイテム。TTL は `expiresAfter` / `expiresAt`、テスト用クロック対応）、
    `CacheKey`（予約文字 `{}()/\@:` と空キーを拒否）、`InvalidArgumentException`（PSR-6/16 両例外を実装）。
  - `ArrayCache`（メモリ）、`FileCache`（既定。`{path}/{sha256(key)}.cache` に serialize 保存、TTL・
    アトミック書き込み（tmp + rename）・破損エントリ削除・`flush(): int`）、
    `DbCache`（任意。テーブル `cache_item(key_hash PK, value TEXT, expires INTEGER)`）、
    `ApcuCache`（任意。ext-apcu 必須、未導入時はコンストラクタで RuntimeException）。
  - `SimpleCacheAdapter`（PSR-16。get/set/delete/clear/getMultiple/setMultiple/deleteMultiple/has、TTL）、
    `Cache`（`pool()` / `simple()` / `getOrSet()` / `get/set/has/delete/flush` / `getHits()/getMisses()/resetCounters()`）。
- `Application`: 既定で `Cache::class` を `FileCache(dirname(viewPath) . '/runtime/cache')` で登録し、
  `$app->cache` で参照可能。明示登録された `Connection::class` があれば自動で `$connection->cache` へ接続する。
- `Connection`: `?\Oikaze\Cache\Cache $cache`、`getCache()`、`schemaCacheDuration` を追加。
- `Query::cache(int|string|null $duration = 60)`:
  - `null` / 負数 = 無効、`0` = 無期限、正の整数 = 秒、文字列 = 秒数字または strtotime 記述。
  - キーは `'query.{type}.' . sha256(SQL + serialize(params))`。`fetchRows()`（all）/ `one()` / `scalar()` /
    `column()` / `count()` をキャッシュ（`count()` は `cacheDuration` を引き継ぐ）。raw rows を保存し、
    ActiveRecord のモデル化はキャッシュ後に行う。
  - キャッシュ未設定時は `Oikaze\Base\InvalidConfigException`。`Query` の indexBy / asArray / Eager と併用可。
- `Schema::getTableSchema()`: `schemaCacheDuration > 0` かつ cache 設定時、`schema.<sha256(driver+dsn+table)>`
  キーで `TableSchema` を永続キャッシュ（接続をまたいで再利用、TTL 経過後に再取得）。
- `CacheFlushCommand`: `FileCache::flush()` を使用（ディレクトリ配下のファイル削除件数を返し、既存の出力・
  テストと後方互換）。
- テスト: `tests/Unit/CacheTest.php`（16 件）— PSR-6 基本契約（Array/File/Db）、TTL/クロック、
  FileCache 永続化・破損処理・flush、PSR-16 アダプタ、Cache ファサードの `getOrSet`/カウンタ、
  Query キャッシュ（all/one/scalar/column/count・TTL・0/null/負数・キー差異・未設定時例外）、
  ActiveQuery キャッシュ、スキーマキャッシュの接続間再利用、Application 登録・Connection 接続。
  APCu は未導入環境ではコンストラクタの RuntimeException を検証。

## M20: RBAC / 認可 — **✅ 完了（2026-12-19）**: 262 tests / 1372 assertions、phpstan 0。

### 目的

`User::can()` のスタブ（常に `true`）を実装し、ロール/パーミッションによる認可と
アクセス制御ミドルウェアを提供する。Soyokaze UI の保護（`UiAccess`）も `can()` と連動させる。

### スコープ / API

- `src/Auth/Rbac/`:
  - `AuthManager` インターフェース: `can(int|string $userId, string $permission, array $params = []): bool`、
    `addRole`, `addPermission`, `addChild`, `removeChild`, `assign`, `revoke`, `getRolesByUser`,
    `getPermissionsByUser`, `hasRole`, `hasPermission` 等
  - `DbAuthManager implements AuthManager`: テーブル
    - `auth_item`（`name` PK, `type` = `role|permission`, `description`, `created_at`, `updated_at`）
    - `auth_item_child`（`parent`, `child`）※ロール→パーミッションの階層対応（循環検出あり）
    - `auth_assignment`（`item_name`, `user_id`, `created_at`）
  - `InMemoryAuthManager` / `ArrayAuthManager`（テスト・小規模アプリ向け）
  - テーブル作成は `bin/oikaze rbac/init`（または `soyokaze auth` の一部）＋マイグレーション雛形で提供
- `User::can(string $permission, array $params = []): bool`:
  - AuthManager がコンテナに登録されている場合はログイン中ユーザーの ID で判定（ゲストは `guest` ロール対応可）
  - 未設定時は従来互換のため `true`（ドキュメントに明記）
  - 任意で `can` のルールコールバック（`params` を受け取る `rules`）を将来拡張または簡易対応
- `Oikaze\Web\AccessControl`（PSR-15 ミドルウェア）:
  - `rules`（`allow`/`deny`、`roles`/`permissions`、`actions`、`verbs`、`ips` 任意）、`only`/`except`、
    `denyCallback`、`loginUrl`（ゲストは 302 or 401/403 設定）
- Soyokaze UI: `UiAccess` に `User::can('soyokaze')` を追加（RBAC 未設定時は既存の env+debug 条件を維持）
- CLI: `rbac/init` / `rbac/add-role` / `rbac/add-permission` / `rbac/assign`（任意）

### 実装タスク

- [x] `AuthManager` インターフェースと `InMemoryAuthManager`、`DbAuthManager`（テーブル/キャッシュ対応）
- [x] ロール→パーミッション階層解決（`auth_item_child`、循環検出）と `assign/revoke`
- [x] `User::can()` の実装＋Application コンテナ配線（`authManager`）
- [x] `AccessControl` ミドルウェア（allow/deny、guest リダイレクト/403/401、`only`/`except`）
- [x] `UiAccess` と `User::can('soyokaze')` の統合
- [x] マイグレーション雛形／`rbac/init` コマンド（テーブル作成）
- [x] テスト: ロール/パーミッション付与と削除、階層、ゲスト、AccessControl の 403/302、
      Soyokaze UI の拒否、未設定時の後方互換
- [x] ドキュメント: `document/07-session-auth.md` に RBAC 節を追記

### 受け入れ条件

1. ユーザーにロールを割り当て、そのロールのパーミッションで `$user->can('post.edit')` が `true` になる
2. 未割り当てのパーミッションは `false`、`revoke` 後は `false`
3. `AccessControl` で許可されないリクエストが 403（未ログインは設定に従い 302/401）になる
4. RBAC を設定しない既存アプリは従来どおり動作する（`can()` が `true`）

---

### 実装メモ

- `src/Auth/Rbac/`:
  - `AuthManager` インターフェース（`addRole` / `addPermission` / `removeRole` / `removePermission` / `hasRole` /
    `hasPermission` / `addChild` / `removeChild` / `assign` / `revoke` / `getRolesByUser` / `getPermissionsByUser` / `can`）。
  - `InMemoryAuthManager`（テスト・小規模向け）、`RbacHelper`（BFS 到達探索・循環検出）。
  - `DbAuthManager`（`auth_item` / `auth_item_child` / `auth_assignment`）。`createTables(Connection)` で
    未作成テーブルを作成（冪等）。階層・循環検出・割当の重複防止・ゲスト（userId `'guest'` は `guest` ロールを自動適用）。
- `User`（`src/Auth/User.php`）:
  - `AuthManager` をコンストラクタ注入（`AuthManager::class` をコンテナに登録すれば自動注入、`getAuthManager()` で取得）。
  - `can()`: AuthManager 未設定時は従来互換で `true`。設定時はログイン中 ID（ゲストは `'guest'`）で判定。
  - `getRoles()` / `hasRole()` を追加（AuthManager 未設定時の `hasRole` は互換のため `true`）。
- `src/Web/AccessControl.php`（PSR-15 ミドルウェア）:
  - `rules` を配列順に評価し、最初に一致した `allow`（既定 true）で決定。ルール未一致は拒否。
  - 対応キー: `allow` / `actions`（`'*'` 可）/ `verbs` / `roles`（`'?'` ゲスト・`'@'` 認証済み）/ `permissions` /
    `ips`（完全一致・IPv4 CIDR・`'*'`）/ `matchCallback(request, action)`。
  - `only` / `except` で対象アクションを限定。アクションは request attribute `action` またはパスから推定
    （`/{controller}/{action}`、数字セグメントや省略時は `index`）。
  - 拒否時: `denyCallback(request)` が Response を返せばそれを返す → ゲストかつ `loginUrl` なら 302 →
    それ以外は `HttpException`（ゲストは `guestStatusCode` 既定 403、認証済みは 403）。
  - User コンポーネントは public プロパティ `$user` または request attribute `user`（SessionMiddleware が設定）から解決。
- `Soyokaze\UiAccess`: env + debug に加え、request attribute/property の User が存在し `can('soyokaze')` が false なら 403。
  RBAC 未設定時は `can()` が true のため既存の env + debug 条件のまま。
- `src/Console/RbacInitCommand.php`（`rbac/init`）: `DbAuthManager::createTables()` を実行し、作成/既存を
  i18n メッセージで表示。`bin/oikaze` に登録、ja/en カタログに `rbacInitialized` / `rbacAlreadyInitialized` を追加。
- 使い方: Application の components に `AuthManager::class => ['class' => DbAuthManager::class, 'connection' => $db]`
  を登録すると `User` に自動注入される（`DbAuthManager` のテーブルは `bin/oikaze rbac/init` で作成）。
- テスト: `tests/Unit/RbacAccessTest.php`（14 件）— InMemory/Db のロール・パーミッション・階層・循環検出・
  revoke/remove・ゲスト、User::can（未設定互換 / 認証済み / ゲスト / revoke 反映 / コンテナ注入）、
  AccessControl（roles / permissions / `?` `@` / ルール順・deny / verbs / only・except / ips CIDR / matchCallback /
  denyCallback / loginUrl 302 / guestStatusCode 401 / Application パイプライン）、UiAccess の RBAC 連動、`rbac/init` コマンド。

## M21: URL 生成・UrlRule — **✅ 完了（2026-12-19）**: 237 tests / 1201 assertions、phpstan 0。

### 目的

正規表現ベースの URL ルールと **逆引き URL 生成**（`createUrl` / `Url::to`）を実装し、
手書きのパス連結を不要にする。既存の `UrlResolver` 設定（`controllerNamespace` / `pathPrefixes` / `classMap`）は後方互換で維持する。

### スコープ / API

- `Oikaze\Web\UrlResolver`（互換維持）に以下を追加、または `UrlManager` として統合し `UrlResolver` をエイリアス化する:
  - 設定: `rules`（配列/`UrlRule`）、`enablePrettyUrl`（既定 true）、`suffix`（例 `.html`、既定 null）
  - `UrlRule`（Yii2 風パターン）:
    - 例: `'post/<id:\d+>' => 'post/view'`、`'articles/<slug>' => 'article/view'`、
      `'<controller:\w+>/<action:\w+>' => '<controller>/<action>'`
    - パターン内 `<name:regex>`、トークンの既定値、余剰パラメータのクエリ文字列化
    - ルール自身が `parseRequest(path): ?array{route, params}` と `createUrl(route, params): ?string` を持つ
  - `parseRequest(ServerRequestInterface|string $path, string $method = 'GET'): array{route, params}`
    （既存 `resolve()` の戻り値形式と互換の解決結果を返す）
  - `createUrl(string $route, array $params = [], bool $absolute = false): string`
    - ルール逆引き → 一致なしは規約パス `/controller/action`＋クエリ文字列でフォールバック
    - `suffix` の付与、`pathPrefixes`/`classMap` との整合
- `Oikaze\Web\Url` ヘルパー: `Url::to(string|array $routeOrUrl, array $params = [], bool $absolute = false): string`、
  `Url::toRoute()`（コントローラからは `Controller::createUrl()`）
- `Controller::redirectTo(string $route, array $params = [], int $status = 302)` を追加（`redirect()` は現状維持）
- `Application` に Url コンポーネント登録、`UrlResolver`/`UrlManager` をコンテナから解決可能に
- Soyokaze 生成 CRUD のリンクを可能な範囲で `Url::to` / `createUrl` に置換（テンプレート互換維持）

### 実装タスク

- [x] `UrlRule`（パース・逆引き、`<name:pattern>`、複数ルール優先順、リクエストメソッド条件は任意）
- [x] `UrlResolver` 拡張（`rules` / `enablePrettyUrl` / `suffix` / `parseRequest` / `createUrl`）と既存機能の維持
- [x] `Url` ヘルパー＋ `Controller::createUrl()` / `redirectTo()`
- [x] ルール適用後の controller/action/params 解決と REST ルーティングの共存
- [x] Soyokaze CRUD テンプレートのリンク生成更新（任意・段階的）※現行出力互換のため今回は未適用（`Url::to` は利用可能）
- [x] テスト: ルールのパース、既定値、制約不一致、suffix、逆引き、余剰パラメータ、既存 `UrlResolverTest` 回帰
- [x] ドキュメント: `document/03-routing.md` 更新

### 受け入れ条件

1. `'post/<id:\d+>' => 'post/view'` で `/post/42` が `post/view` + `id=42` に解決する
2. `createUrl('post/view', ['id' => 42])` が `/post/42` を返し、`/post/42` のパースと往復一致する
3. ルールに一致しないルートは従来の規約パス＋クエリ文字列で生成される
4. 既存の自動推測ルーティング・`pathPrefixes`・`classMap`・REST が後方互換で動く

---

### 実装メモ

- `src/Web/UrlRule.php`: `<name>` / `<name:regex>` トークン（route 側 `<name>` プレースホルダ、`defaults`、
  `rawurlencode`/`rawurldecode` 往復）、`parseRequest(path): ?array{route, params}`、`createUrl(route, params): ?string`
  （余剰パラメータはクエリ文字列、route 不一致/必須欠落は null）。ルールは配列（`pattern => route`・
  `['pattern'=>..., 'route'=>..., 'defaults'=>...]`）または `UrlRule` インスタンスを受理。
- `src/Web/UrlResolver.php` 拡張（既存 API 互換維持）:
  `rules` / `enablePrettyUrl` / `suffix` / `scriptName` / `baseUrl`、`resolveRequest(ServerRequestInterface)`、
  `parseRequest(ServerRequestInterface|string, method)`、`createUrl(route, params, absolute)`。
  - 解決順: `rules` 配列順 → 規約（`pathPrefixes` → `classMap` → 自動推測 → REST）。
    ルール一致時は `resolveRoute()` でコントローラ/アクションを検証（無ければ `NotFoundException`）。
  - ルールの名前付きパラメータは `Controller::runAction()` の名前引数バインディングでアクションへ渡す。
  - `suffix` は生成時はクエリ前のパス部分へ付与、パース時はパス末尾から除去。
  - `enablePrettyUrl=false` は `?r=route&params` 形式（`Application::dispatch` は `resolveRequest()` を使用）。
- `src/Web/Url.php`: `Url::to(string|array, params, absolute)` / `Url::toRoute()` / `setResolver()`。
  `Application` 起動時に `Url::setResolver($this->urlResolver)` を登録。絶対パス・外部 URL はそのまま返す。
- `Controller::createUrl()` / `redirectTo()` を追加。
- テスト: `tests/Unit/UrlRoutingTest.php`（18 件）— UrlRule のパース/逆引き/エンコード/既定値/複合制約、
  ルール優先順位・配列/インスタンスルール、createUrl フォールバック、suffix、enablePrettyUrl=false、
  parseRequest 規約フォールバック、pathPrefixes/classMap 共存、解決エラー、絶対 URL、
  Application のルールルート解決・名前付き引数・Url ヘルパー、Controller::createUrl/redirectTo。
- 既存 `UrlResolverTest` / REST / static template / CRUD 全テスト回帰なし。
- 任意タスク（Soyokaze 生成テンプレートのリンク置換）は現行出力（`/messages` 等）の互換を優先し今回は未適用。

## M22: Behaviors / PSR-14 EventDispatcher — **✅ 完了（2026-12-19）**: 248 tests / 1270 assertions、phpstan 0。

### 目的

Yii2 の Behavior 機構と、PSR-14 準拠のイベントディスパッチャを導入し、
共通処理（タイムスタンプ・スラッグ生成等）を再利用可能にする。

### スコープ / API

- `Oikaze\Base\Behavior`（抽象）: `$owner`、`events(): array`（イベント名 => メソッド名/コールバック）、
  `attach(Component $owner)`、`detach()`、`canGetProperty` / `canSetProperty` / `hasMethod` 任意
- `Component` 拡張:
  - `attachBehavior(string $name, Behavior|array|string $behavior): static`、
    `detachBehavior(string $name)`、`ensureBehaviors()`、`hasBehavior()`、`getBehavior()`
  - `__get` / `__set` / `__isset` で behavior のプロパティに委譲、`__call` で behavior のメソッドに委譲
  - `events()` で宣言したイベントハンドラを attach 時に自動登録
- ActiveRecord の Behaviors:
  - `behaviors(): array` フック（既定 `[]`）を `ActiveRecord` に追加し、コンストラクタで `ensureBehaviors()`
  - `TimestampBehavior`: `created_at` / `updated_at`（設定可・フォーマット `Y-m-d H:i:s`）を insert/update 時に自動設定
  - `SluggableBehavior`: 指定属性からスラッグ生成（一意性チェックは任意）
  - `BlameableBehavior`: `created_by` / `updated_by` にログインユーザー ID（任意）
- PSR-14:
  - `psr/event-dispatcher ^1` を依存追加
  - `Oikaze\Events\EventDispatcher implements \Psr\EventDispatcher\EventDispatcherInterface`
    - `listen(string $eventClass, callable $listener, int $priority = 0): void`
    - `dispatch(object $event): object`（優先度降順、`StoppableEventInterface` 対応）
  - `Events\Event` を `StoppableEventInterface` 実装へ拡張（`stopPropagation()` / `isPropagationStopped()`）
  - Application コンテナに `EventDispatcher::class` を登録。主なアプリイベント（例: `request`, `response`,
    `auth.login` / `auth.logout`, `exception`）を発火。
  - `Component::trigger()` は既存のローカルリスナーを維持し、必要に応じてグローバルディスパッチャへの橋渡しを検討

### 実装タスク

- [x] `Behavior` 基底と `Component` の attach/detach、`__get/__set/__call` 委譲
- [x] `ActiveRecord::behaviors()` フックとコンストラクタ統合
- [x] `TimestampBehavior` / `SluggableBehavior` / `BlameableBehavior`
- [x] `EventDispatcher`（PSR-14、優先度、停止可能イベント）＋容器登録
- [x] Application の主要イベント発火（request/response/auth/exception など）
- [x] テスト: Behavior のプロパティ/メソッド/イベント委譲、Timestamp/Sluggable の保存時動作、
      リスナー優先度・停止、`EventDispatcherInterface` 準拠
- [x] ドキュメント: `document/01-core-and-di.md` に Behavior と EventDispatcher を追記

### 受け入れ条件

1. `attachBehavior()` した Behavior のプロパティ・メソッド・イベントハンドラが動作する
2. `TimestampBehavior` を付けたモデルで `save()` 時に `created_at`/`updated_at` が自動設定される
3. PSR-14 ディスパッチャで複数リスナーが優先度順に呼ばれ、停止イベントで後続がスキップされる
4. 既存の `Component::on()` / `trigger()` とイベント系テストが後方互換で動く

---

### 実装メモ

- `composer.json` に `psr/event-dispatcher ^1.0` を明示追加。
- `src/Base/Behavior.php`: `$owner`、`events()`（イベント名 => メソッド名 | callable）、`attach()` / `detach()`、
  `canGetProperty()` / `canSetProperty()` / `hasMethod()`。Behavior は Component を継承。
- `src/Base/Component.php` 拡張:
  - `attachBehavior(name, Behavior|class-string|['class'=>..., ...])` / `detachBehavior` / `detachAllBehaviors` /
    `ensureBehaviors()` / `getBehavior` / `hasBehavior`、`behaviors()` フック（リスト形式はクラス名から名前を導出）。
  - `__get` / `__set` / `__isset`（`get`/`set` 経由）と `__call` で behavior のプロパティ・メソッドへ委譲。
  - 設定の `'as name' => [...]` / `'on event' => callable` に対応。`events()` のハンドラは attach 時登録・detach 時解除。
  - `trigger()` は `StoppableEventInterface` の停止を検知して途中終了。
  - `__call` 追加に伴い `Container::applyProperty` / `Behavior::hasMethod` のメソッド検出を `method_exists` 併用に修正
    （`is_callable` が `__call` で常に true になる問題）。
- `src/Behaviors/`: `TimestampBehavior`（created_at/updated_at、format、value 固定/DateTime/コールバック）、
  `SluggableBehavior`（slug 生成・iconv による ASCII 化、`ensureUnique` で -2/-3、手動 slug 尊重）、
  `BlameableBehavior`（created_by/updated_by、`value` 固定/コールバックまたは `Auth\User`）。
  `ActiveRecord::__construct()` で `ensureBehaviors()` を呼び、`behaviors()` 宣言を遅延適用。
- `src/Events/`:
  - `Event implements StoppableEventInterface`（`stopPropagation()` / `isPropagationStopped()`）。
  - `EventDispatcher implements EventDispatcherInterface`: `listen($eventClass, $listener, $priority = 0)`、
    親クラス・インターフェース一致、優先度降順＋登録順、停止イベントで打ち切り、`dispatch()` はイベントを返す。
  - アプリイベント: `RequestEvent`（`$request` 差し替え可）、`ResponseEvent`（`$response` 差し替え可）、
    `ExceptionEvent`（`$response` を設定すると ErrorHandler 出力を上書き）、`AuthEvent`（login/logout + identity + rememberMe）。
  - `Application`: `EventDispatcher::class` をコンテナ登録し `$app->events` で参照可能。`handle()` で
    request → (例外時 exception) → response の順に dispatch。
  - `Auth\User`: コンストラクタに `?EventDispatcher` を追加（コンテナから自動注入）。`login()` / `logout()` で `AuthEvent` を発火。
- テスト: `tests/Unit/BehaviorsEventsTest.php`（11 件）— Behavior のプロパティ/メソッド/イベント委譲、設定 array と `as`、
  遅延 `behaviors()`、detach、停止伝播、AR の Timestamp/Sluggable(一意)/Blameable、EventDispatcher の優先度/停止/
  親クラス一致、Application の request/response/exception イベント、Auth login/logout イベント。
- ドキュメント: `document/01-core-and-di.md` の Behavior / EventDispatcher 節を実装内容へ更新。

## M23: Flash メッセージ・リクエスト / アップロード補助・Cookie — **✅ 完了（2026-12-19）**: 271 tests / 1478 assertions、phpstan 0。

### 目的

画面遷移後の通知（Flash）、リクエスト値アクセス・ファイルアップロード・Cookie 操作の
Yii2 相当の補助 API を追加する。

### スコープ / API

- **Flash（Session 拡張）**:
  - `Session`（および `ArraySession` 等の共用部分）に
    `setFlash(string $key, mixed $value)`、`getFlash(string $key, mixed $default = null, bool $delete = false)`、
    `getAllFlashes(bool $delete = false)`、`hasFlash(string $key)`、`removeFlash(string $key)` を追加。
  - ライフサイクル: 次のリクエストでは読み取り可能、その次のリクエスト開始時に削除（Yii2 同様）。
  - `Controller::render()` のビュー変数に `flash`（全 Flash）を注入（Session がある場合）。
  - `Controller::redirectWithFlash(string $url, string $key, mixed $value, int $status = 302)` と
    `Controller::flash(string $key, mixed $value = null)` を追加。
- **Request ヘルパー**:
  - `Oikaze\Web\Request`（PSR-7 `ServerRequestInterface` をラップする静的/インスタンス補助）:
    `query(string $name, mixed $default = null)`、`post(...)`、`input(...)`（query+body）、
    `method()`、`isGet()` / `isPost()` / `isAjax()`、`header()`、`cookie()`、`url()`、`path()`、`body()`
  - Application/Controller から現在リクエストを取得しやすくする（`Controller` は既に `$request` 引数を受ける）
- **アップロード**:
  - `Oikaze\Web\UploadedFile`（PSR-7 `UploadedFileInterface` のラッパ）:
    `fromUploadedFile()`、`fromRequest($request, string $name)`、`getName()`、`getExtension()`、
    `getSize()`、`getMimeType()`、`saveAs(string $path)`、`validate([...])`（拡張子/MIME/サイズ）
  - `RequestFactory::fromGlobals()` のアップロードファイル対応確認（Nyholm `ServerRequestCreator` の `$_FILES` 取り込み）
- **Cookie**:
  - `Oikaze\Web\Cookie` 値オブジェクト（name/value/expires/path/domain/secure/httpOnly/sameSite）
  - `Oikaze\Web\Cookies` ヘルパー: `Cookies::set(ResponseInterface $response, Cookie $cookie): ResponseInterface`、
    `Cookies::get(ServerRequestInterface $request, string $name, mixed $default = null)`
  - `Response` は Nyholm PSR-7 を継続利用（`Set-Cookie` ヘッダ操作をヘルパーで提供）

### 実装タスク

- [x] Session Flash API とライフサイクル、Controller の `flash` 変数注入／`redirectWithFlash`
- [x] `Request` ヘルパー（クエリ・ボディ・ヘッダ・Cookie・Ajax 判定）
- [x] `UploadedFile` ラッパと検証補助（`RequestFactory::fromGlobals` のアップロード取り込み確認）
- [x] `Cookie` / `Cookies` ヘルパー
- [x] テスト: Flash の 2 リクエストライフサイクル、ビューへの `flash` 注入、Request ヘルパー、
      UploadedFile の保存/検証（PSR-7 UploadedFile のテスト用実装）、Cookie ヘッダ出力
- [x] ドキュメント: `document/04-middleware-http.md` / `07-session-auth.md` 更新

### 受け入れ条件

1. `redirectWithFlash()` 後のリクエストで Flash が取得でき、さらに次のリクエストでは消えている
2. コントローラのビューで `$flash['key']` が参照できる
3. `UploadedFile` で拡張子・サイズ検証と `saveAs()` が動作する
4. `Cookies::set()` で `Set-Cookie` ヘッダが付与され、`Cookies::get()` で読み取れる

---

### 実装メモ

- **Flash**: `src/Web/Session/FlashTrait.php` を新設し、`Session` / `ArraySession` に適用。`SessionStoreInterface` に
  `setFlash` / `getFlash($key, $default = null, $delete = false)` / `getAllFlashes($delete = false)` / `hasFlash` /
  `removeFlash` / `advanceFlashes` を追加。
  - バケットは `__flash_new`（現在のリクエストで設定）と `__flash_available`（前のリクエストで設定）。
  - `advanceFlashes()` をリクエスト開始時に 1 回呼ぶと `available` を破棄 → `new` を `available` へ移動。
    `SessionMiddleware` が `start()` 後に呼ぶ。同一リクエスト内でも `new` は読み取り可能。
  - `Controller::render()` が `$flash`（全 Flash）をビューとレイアウトへ注入（呼び出し側の `$params['flash']` が優先）。
  - `Controller::flash($key, $value = null)`（値ありで set / なしで get）と
    `Controller::redirectWithFlash($url, $key, $value, $status = 302)` を追加。セッションは
    `Session::class` / `SessionStoreInterface::class` のコンテナ定義から解決。
- **Request ヘルパー**: `src/Web/Request.php` — `Request::from($psr)` / `Request::current()`（Application が `handle()` 中に
  `setCurrent()` し `finally` で復元）/ `psr()` / `query(name, default)` / `post(name, default)` /
  `input(name, default)`（body → query の順）/ `method()` / `isGet()` / `isPost()` / `isAjax()`（AjaxValidation 検出を共用）/
  `header(name, default)` / `cookie(name, default)` / `path()` / `url()` / `body()`（seekable ストリームは rewind）。
- **UploadedFile**: `src/Web/UploadedFile.php` — `fromUploadedFile()` / `fromRequest($request, $name)`（配列は先頭要素）、
  `getUploadedFile()` / `getError()` / `getName()` / `getExtension()` / `getSize()` / `getMimeType()` /
  `saveAs(string $path)`（親ディレクトリ自動作成）/
  `validate(['extensions' => [...], 'mimeTypes' => ['image/*' 等], 'minSize' => int, 'maxSize' => int])`。
  `UPLOAD_ERR_OK` 以外は常に false。`RequestFactory::fromGlobals()` が `$_FILES` を取り込むこともテストで確認。
- **Cookie / Cookies**: `src/Web/Cookie.php`（name/value/expires int|DateTime|null/path/domain/secure/httpOnly/sameSite、
  `toHeaderValue()` で `Set-Cookie` 形式、`__toString()`）と `src/Web/Cookies.php`（`set` で `withAddedHeader('Set-Cookie')`、
  `setMany`、`get`、`expire`）。値は `rawurlencode` でシリアライズ。
- テスト: `tests/Unit/FlashRequestHelpersTest.php`（9 件）— Flash 2 リクエストライフサイクル・複数キー/delete/remove、
  Controller の redirectWithFlash/ビュー・レイアウトへの `$flash` 注入/flash getter-setter、
  SessionMiddleware による自動 aging、Request 全アクセサ・`Request::current()` の設定/復元、
  UploadedFile のメタデータ/拡張子・MIME（ワイルドカード）/サイズ検証/saveAs/fromRequest/fromGlobals、
  Cookie ヘッダ生成・Cookies::set/setMany/get/expire・不正名。

## M24: Widget / View 拡張 — **✅ 完了（2026-12-19）**: 281 tests / 1566 assertions、phpstan 0。

### 目的

Yii2 の Widget/ActiveForm/一覧・詳細表示系と、ビューのキャッシュ・Ajax 描画・イベントを揃える。

### スコープ / API

- `Oikaze\View\Widget` 抽象基底（`init()`, `run(): string`, `begin()/end()` 静的ヘルパー）
- **ActiveForm**（`Oikaze\View\ActiveForm`）:
  - `begin(string $action, array $options = []): ActiveForm` / `end(): string`
  - `field(ValidatesModel|object $model, string $attribute): ActiveField`
    - `label()`, `textInput()`, `passwordInput()`, `textarea()`, `dropDownList()`, `checkbox()`, `error()`, `hint()`
    - CSRF フィールド自動出力、`data-oikaze-form` 属性＋`FormAjax::script()` 連携（M16）
    - HTML5 属性（`required` / `maxlength` / `pattern` 等）をルールから付与（M26 と連携）
- **DetailView**（`Oikaze\View\DetailView`）: attributes 配列、ラベル（モデルの `attributeLabels`）、値フォーマッタ
- **ListView**（`Oikaze\View\ListView`）: items + Sort/Pagination 連携（GridView の簡易版・カード/リスト向け）
- **Breadcrumbs** / **Nav** / **LinkPager**（Pagination からリンク HTML 生成）/ **Pjax**（最小: `X-PJAX` リクエストでレイアウトなし描画）
- **View 拡張**:
  - `View::renderAjax(string $view, array $params = []): string`（レイアウトなし描画）
  - フラグメント/ブロックキャッシュ: `View::beginCache(string $key, int $duration = 60)` / `endCache()` または
    `View::cache(string $key, int $duration, callable $renderer)`（M19 キャッシュ基盤を使用）
  - ビューイベント: `beforeRender` / `afterRender`（M22 EventDispatcher と連携、任意）
  - テーマ: `View::$theme` のパスマッピング（`@app/views` の上書きディレクトリ指定、任意）
- Soyokaze 生成 CRUD ビューを `ActiveForm` / `LinkPager` 等へ移行（出力互換・`--i18n` と整合）。

### 実装タスク

- [x] `Widget` 基底と `begin/end`
- [x] `ActiveForm` / `ActiveField`（入力種別、ラベル、エラー、CSRF、`data-oikaze-form`、Ajax 連携）
- [x] `DetailView` / `ListView` / `Breadcrumbs` / `Nav` / `LinkPager` / `Pjax`
- [x] `View::renderAjax`、フラグメントキャッシュ（`beginCache/endCache`）、ビューイベント、テーマ（任意）
- [x] Soyokaze CRUD ビューの `ActiveForm` 移行（テンプレート更新＋生成テスト）
- [x] テスト: 各 Widget の HTML 出力・エスケープ・Ajax フォーム属性、フラグメントキャッシュのヒット、
      既存 GridView テスト回帰
- [x] ドキュメント: `document/08-view-tailwind.md` 更新

### 受け入れ条件

1. `ActiveForm::begin()` 〜 `field()->textInput()` 〜 `end()` で CSRF・エラー表示・`data-oikaze-form` 付きフォームが生成される
2. `DetailView` / `ListView` / `LinkPager` がモデル・Paginator から正しい HTML を出力する
3. フラグメントキャッシュにより 2 回目の描画でキャッシュが使われる
4. 生成 CRUD が新 Widget で動作し、既存の Ajax バリデーション・i18n テストが通る

---

### 実装メモ

- **Widget 基底** (`src/View/Widget.php`): `options` / `init()` / `run(): string` / `render()`、出力バッファで内容を包む
  `begin(array $options): static` / `end(): string`（`wrap()` で装飾）。
- **ActiveForm / ActiveField** (`src/View/ActiveForm.php`, `ActiveField.php`):
  - `ActiveForm::begin(string $action = '', array $options = []): self` が開きタグを echo してフォームを返す。
    `options`: `csrf`（hidden `_csrf` を出力）、`ajax`（既定 true → `data-oikaze-form` ＋ `FormAjax::script()`）、
    `method`（既定 post、GET 以外で CSRF 出力）、その他は HTML 属性（`class` 等）。
  - `ActiveForm::end(): string` が `</form>`（＋ajax 時 FormAjax script）を返す。スタック管理で入れ子/未開始を検出。
  - `$form->field($model, $attribute)` → `ActiveField`（`label()` / `hint()` / `textInput(['type'=>'email'])` /
    `passwordInput()` / `textarea()` / `dropDownList($items, ['prompt'=>...])` / `checkbox()`（hidden 0 + checkbox 1） /
    `error()`）をチェーン可能。echo / `__toString` で
    `<div><label for><input/select/textarea><p data-error="attribute">…</p><p hint></p></div>` を出力。
  - 値は `getAttributeValue()` またはプロパティ、ラベルは `getAttributeLabel()`（無ければ属性名）、
    エラーは `Html::firstError()`（data-error ノード）を使用。既定で Tailwind クラス付き。
- **表示系 Widget**:
  - `DetailView::widget(['model'=>..., 'attributes'=>[...], 'options'=>[...]])` — 属性名リスト /
    `['attribute'=>..., 'label'=>..., 'format'=>..., 'value'=>callable|mixed]` / `'attribute' => callable`、
    フォーマット `raw` / `html` / `boolean`（I18N crud.yes/no）/ `datetime` / callable、HTML エスケープ。
  - `ListView::widget(array $items, callable $itemView, ?Pagination, string $baseUrl, array $options)` — 空表示・
    任意 Pagination の LinkPager 連携。
  - `LinkPager::widget(Pagination, string $baseUrl, array $options)` — prev/next・ページ番号・active 表示
    （`Pagination::links()` を利用、1 ページ時は空文字）。
  - `Breadcrumbs::widget(array $links, array $options)` — `label => url|null` / `[label, url]` 形式、エスケープ。
  - `Nav::widget(array $items, array $options)` — リンク配列、`active`/`activeClass`/`aria-current`。
  - `Pjax::{isPjax($request), begin($id), end(), render($id, $content)}` — `X-PJAX` 判定と `data-pjax` コンテナ。
- **View 拡張** (`src/Web/View.php`):
  - `public ?Cache $cache`（Application が `$app->cache` を自動設定）、`public ?EventDispatcher $events`
    （Application が `$app->events` を自動設定）、`public array $theme`（元パス接頭辞 => テーマ接頭辞）。
  - `renderAjax(string $view, array $params = []): string`（レイアウトなし。`Controller::renderAjax()` も追加）。
  - `cache(string $key, int $duration, callable $renderer)` — Cache::getOrSet（key は sha256）、duration 0 = 無期限、
    負数/cache 未設定は直接実行。
  - `beginCache(string $key, int $duration = 60): bool` / `endCache(): void` — ヒット時は cached を echo して false
    （バッファ開始せず）、ミス時は ob_start して `endCache()` で保存＋echo。
  - ビューイベント: `ViewEvent`（`BEFORE` / `AFTER`、`file` / `params` / `output`）を EventDispatcher で dispatch
    （before で params 変更、after で output 変更が可能）。
  - `Controller::render()` は `$view` 変数をビューへ渡すように追加（レイアウトは従来どおり）。
- **Soyokaze CRUD ビュー**: `CrudGenerator` の create/edit ビューを `ActiveForm::begin()` 〜
  `$form->field($item, '...')->textInput()/textarea()/checkbox()` 〜 `ActiveForm::end()` に移行
  （`templates/soyokaze/crud/{create,edit}.tpl` も同期）。Ajax バリデーション属性・エラー表示・`--i18n` 出力を維持。
- `Html::select()` は空 value を `value=""` で出力するよう修正。
- テスト: `tests/Unit/WidgetViewTest.php`（10 件）— Widget begin/end、ActiveForm（CSRF・データ属性・エラー・
  各入力種別・dropdown/checkbox/textarea・ajax=false・end 未開始）、DetailView のフォーマット/エスケープ、
  ListView と LinkPager、Breadcrumbs/Nav/Pjax、View::renderAjax/Controller::renderAjax、フラグメントキャッシュ
  （ヒット時に再描画しない）、cache() ヘルパ、ViewEvent の params/output 変更、テーママッピング。
  既存 CRUD / Ajax バリデーション / i18n テスト全回帰なし。

## M25: Modules — **✅ 完了（2026-12-19）**: 297 tests / 1656 assertions、phpstan 0。

### 目的

Yii2 の Module によるアプリケーション分割を可能にする（管理画面・API モジュール等）。

### スコープ / API

- `Oikaze\Base\Module`:
  - `$id`、`$basePath`、`$controllerNamespace`、`$viewPath`、`$layout`、`$modules`（子モジュール）
  - `getModule(string $id)`、`hasModule()`、`createController(string $id)`、`getViewPath()`、`getLayout()`
  - Module 自身も Component（設定・イベント対応）
- `Application` をモジュールルートとして扱う（`modules` 設定キー受付）:
  ```php
  'modules' => [
      'admin' => ['class' => AdminModule::class, 'controllerNamespace' => 'App\\modules\\admin\\controllers'],
  ]
  ```
- ルーティング: `/admin/user/view/1` → module `admin` / controller `user` / action `view` / params `[1]`。
  ネストモジュール `/admin/shop/item/index` も対応。`UrlResolver`/`UrlManager`（M21）と統合し、
  モジュール内の `controllerNamespace`・`viewPath`・`layout` を適用。REST コントローラもモジュール内で動作。
- モジュール内の URL 生成（M21 の `createUrl` でモジュールルート対応）
- Soyokaze `new` にモジュール雛形生成（`--module=admin` 等）は M25 追加タスクとして切り出し（下記）

### 実装タスク

- [x] `Module` 基底クラスと Application の `modules` 設定・`getModule()`
- [x] モジュール解決（ネスト含む）と `UrlResolver`/`UrlManager` 統合
- [x] モジュールの controllerNamespace/viewPath/layout 適用、Controller 生成のコンテナ連携
- [x] REST/classMap のモジュール内共存
- [x] テスト: 単一/ネストモジュールのルーティング、レイアウト・ビュー解決、404、URL 生成
- [x] ドキュメント: `document/02-mvc.md` / `03-routing.md` 更新

### 受け入れ条件

1. `modules` 設定により `/admin/user/index` が `AdminModule` の `UserController::actionIndex()` に解決される
2. モジュールの `layout`・`viewPath` が適用され、親アプリの既定を上書きする
3. ネストモジュールと URL 生成（`createUrl('admin/user/index')`）が動作する

### 実装メモ

- **`Oikaze\Base\Module`** (`src/Base/Module.php`): Component 継承。
  `$id` / `$basePath` / `$controllerNamespace` / `$viewPath` / `$layout` / `$defaultController` / `$modules`、
  `init()` フック、`getModule()`（`admin/shop` のネスト表記対応）/ `hasModule()` / `getModules()` /
  `addModule()` / `createController()`（Inflector → コンテナ生成 → `Controller::$module` 設定）/ `getViewPath()`
  （明示 viewPath、なければ `{basePath}/views`）/ `getLayout()`（自身の layout、なければ親モジュールへ遡る）。
  `Module::instantiate()` が class 名 / 設定配列 / Module インスタンスを統一生成し、`init()` → 子モジュール再帰構築。
- **`Application`** (`src/Web/Application.php`): `modules` 設定キーを受理し、コンテナ確立後にトップレベルモジュールを生成。
  `getModule()` / `hasModule()` / `getModules()` / `createModuleController()` を追加。
  モジュールツリーを `UrlResolver::$modules`（`controllerNamespace` / `defaultController` / ネスト `modules`）へ変換して渡す。
  `dispatch()` は解決結果の `module` から Module を取得し `$controller->module` に設定。
- **`UrlResolver`** (`src/Web/UrlResolver.php`): `public array $modules` を追加し、`walkModules()` で先頭セグメントから
  モジュールパスを辿る（ネスト対応）。
  - `resolveConvention()`: モジュール一致時は残りから controller/action/positional params を解決。
    モジュールルートのみなら `defaultController`。`classMap` は `'admin/custom'` / `'custom'` 両対応。
    REST コントローラはモジュール内でも動詞解決（`resolveRest()` に `module` を引き回し）。
  - `resolveRoute()`: ルールの route 側（例 `admin/user/show`）もモジュール解決。classMap 併用可。
  - 解決結果に `'module' => ?string` を追加（モジュール外は `null`）。
  - `parseRequest()` の規約導出 route はモジュール prefix を含む（`admin/shop/item/show`）。
  - `createUrl()` は既存のルール逆引き＋規約パス出力でモジュール route に対応。
- **`Controller`** (`src/Web/Controller.php`): `public ?Module $module = null` を追加。
  `render()` / `renderAjax()` のビュー基底をモジュール `viewPath` に切り替え、layout は
  `Controller::$layout` → `Module::getLayout()` → `Application::$layout` の順。
  レイアウトファイルはモジュール（自身→親）の `viewPath/layouts/{layout}.php` を優先探索し、無ければアプリの `viewPath/layouts`。
- **テスト**: `tests/Unit/ModuleTest.php`（16 件 / 90 assertions）＋フィクスチャ `tests/Support/Modules/`
  （`AdminModule` / `ShopModule`、Admin/Shop コントローラ・ビュー・レイアウト）。
  モジュール登録・`init()`・親子関係、`/admin`（defaultController）、`/admin/user`、`/admin/user/show/5`、
  ネスト `/admin/shop/item` / `/admin/shop/item/show/9`、モジュールビュー＋layout 適用、親 layout 継承、
  子 own layout、Controller への Module 参照、ルール route＋名前付きパラメータ、`parseRequest` モジュール prefix、
  `createUrl`、モジュール内 REST（GET/POST/PUT/DELETE）、classMap 共存、404、`Module` API（`createController` 等）。
  既存テスト全回帰なし。

### M25+: Soyokaze モジュール雛形生成 — **✅ 完了（2026-12-19）**: 313 tests / 1776 assertions、phpstan 0。

#### 目的

M25 の `Module` を使うための管理画面・API 等のモジュール雛形を CLI から生成し、
`bin/oikaze new` 直後からモジュールルーティング・モジュールレイアウトを試せるようにする。

#### スコープ / API

- **`Oikaze\Soyokaze\ModuleGenerator`** (`src/Soyokaze/ModuleGenerator.php`):
  ```php
  final class ModuleGenerator
  {
      public function __construct(?TemplateLoader $loader = null);
      /**
       * @param array{namespace?: string, out?: string, layout?: string|null, force?: bool} $options
       * @return list<GeneratedFile>
       */
      public function generate(string $id, array $options = []): array;
  }
  ```
  - `$id`: `[a-z][a-z0-9-]*`、ネストは `admin/shop` 形式。不正 id は `InvalidConfigException`。
  - `namespace`: アプリ基底名前空間（既定 `App`）、`out`: アプリルート（既定 `app`）。
  - 生成物（葉モジュール）:
    - `modules/{idPath}/{Pascal}Module.php` — `Oikaze\Base\Module` 継承、
      `$controllerNamespace = '{ns}\modules\{idPathNs}\controllers'`、`$layout = 'main'`（`layout` オプションで変更・null 可）、`$defaultController = 'default'`
    - `modules/{idPath}/controllers/DefaultController.php` — `actionIndex()` が `$this->render('index')`
    - `modules/{idPath}/views/default/index.php` — モジュール歓迎ページ
    - `modules/{idPath}/views/layouts/main.php` — モジュールレイアウト（`$content` / `$this->title` 利用）
  - ネスト `admin/shop` の場合、葉は上記一式、存在しない祖先（`admin`）は `AdminModule` クラスのみ生成。
  - テンプレート: `templates/soyokaze/module/{module,default-controller,index,layout}.tpl`
    （`%NS%` / `%MODULE_CLASS%` / `%MODULE_ID%` / `%TITLE%` 等）。
  - Application 設定スニペット（`basePath` 指定で `viewPath` 既定解決を使う）を出力:
    ```php
    'modules' => [
        'admin' => [
            'class' => \App\modules\admin\AdminModule::class,
            'basePath' => __DIR__ . '/modules/admin',
        ],
    ],
    ```
- **`NewCommand`** (`src/Console/NewCommand.php`):
  - `--module=<id[,id...]>` オプション追加（複数可、`admin/shop` ネスト可）。
  - アプリ雛形と同時にモジュール雛形を生成し、生成した `front-controller` の `Application` 設定へ
    `modules` 配列を埋め込む（`front-controller.tpl` に `%MODULES_CONFIG%` プレースホルダ追加）。
  - モジュール id 不正は exit 2、既存ファイルは `--force` なしで skip（`GeneratorHub`/`NewCommand` の既存規約に合わせる）。
- **`SoyokazeCommand`** (`src/Console/SoyokazeCommand.php`):
  - `soyokaze module --id=admin [--out=app] [--namespace=App] [--layout=main] [--force]` を追加。
  - 既存アプリへモジュールのみ追加生成し、Application 設定スニペットを出力。
- **i18n**: `src/Support/Messages/{ja,en}.php` に usage・next steps・エラーメッセージを追加。

#### 実装タスク

- [x] `ModuleGenerator` と `templates/soyokaze/module/*.tpl`
- [x] `NewCommand --module` と `front-controller.tpl` の `modules` 設定埋め込み
- [x] `SoyokazeCommand module` サブコマンドと usage / i18n
- [x] テスト: `ModuleGenerator`・`new --module`・`soyokaze module`・ネスト・force/skip・lint・設定スニペット
- [x] ドキュメント: `document/03-routing.md` / `16-getting-started.md` / `document/15-roadmap.md` 更新

#### 受け入れ条件

1. `bin/oikaze new app --namespace=App --module=admin` でアプリ＋モジュール一式が生成され、
   生成された `index.php` の `modules` 設定により `/admin` が `DefaultController::actionIndex()` を
   モジュールレイアウト付きで表示できる
2. `bin/oikaze soyokaze module --id=admin --out=app --namespace=App` で既存アプリへモジュールのみ生成でき、
   出力された設定スニペットを `Application` に追加すれば動作する
3. `--module=admin/shop`（または `--id=admin/shop`）でネストモジュールを生成でき、
   `/admin/shop/default` が M25 のネスト解決で動作する
4. `--force` で上書き、未指定時は既存ファイルを上書きしない。生成 PHP はすべて `php -l` を通過する
5. テスト全緑・PHPStan level 8 エラーゼロ

#### 実装メモ

- **`Oikaze\Soyokaze\ModuleGenerator`** (`src/Soyokaze/ModuleGenerator.php`):
  `generate(string $id, array $options = []): list<GeneratedFile>`。
  - `id` は `[a-z][a-z0-9-]*` の `/` 区切りネスト対応。ハイフンは PSR-4 用に `_` へ正規化
    （例: `admin-console` → `modules/admin_console/AdminConsoleModule.php`、namespace `App\modules\admin_console`）。
  - 葉モジュールに `{Pascal}Module.php`、`controllers/DefaultController.php`、`views/default/index.php`、
    `views/layouts/{layout}.php`（既定 `main.php`、`layout: null` で `$layout = null`）を生成。
  - ネスト時は存在しない祖先の `{Pascal}Module.php` のみ生成（既存祖先は触らない）。
  - `configSnippet(string|array $ids, array $options = [], int $indent = 8): string` が
    `'modules' => [...]` スニペットを生成（複数 id は 1 つの `modules` 配列へ統合、ネストは `modules` を再帰出力）。
  - テンプレート: `templates/soyokaze/module/{module,default-controller,index,layout}.tpl`
    （`TemplateLoader` 経由でアプリ上書き可能）。
- **`NewCommand`** (`src/Console/NewCommand.php`):
  `--module=<id[,id...]>` を追加。深さ昇順でモジュールを生成して重複を除き（親の完全版を祖先スタブより優先）、
  `front-controller.tpl` の `%MODULES_CONFIG%` プレースホルダへ設定スニペットを埋め込む。
  不正 id は exit 2（ファイル書き込み前）、生成後は `/admin` などの案内を出力。
- **`SoyokazeCommand`** (`src/Console/SoyokazeCommand.php`):
  `module` サブコマンドを追加（`--id` / `--out` / `--namespace` / `--layout` / `--force`）。
  DB 接続は DB 系ジェネレータ（model/crud/api/form/auth）のみで取得するよう遅延化し、
  `module` / `view` / `controller` は DB 設定なしで動作。生成後に設定スニペットを出力。
- **i18n** (`src/Support/Messages/{ja,en}.php`): `soyokazeUsage` 更新、`soyokazeModuleConfig`、
  `newInvalidModule`、`newModuleReady` を追加。
- **テスト**: `tests/Unit/ModuleGeneratorTest.php` 12 件（単一生成・ファイル内容・lint、
  生成物を `Application` で実行して `/admin` のビュー＋レイアウト表示、カスタム/null layout、
  ネスト＋祖先スタブ、既存祖先の非再生成、ハイフン id、不正 id/layout、configSnippet 単一・ネスト・複数、
  `soyokaze module` の生成・ネスト/layout・skip/force・不正/欠落 id）、
  `tests/Unit/NewCommandTest.php` に 4 件追加（`new --module`、複数＋ネスト、ネストのみ、不正 id）。
  既存テスト全回帰なし。

---

## M26: 追加 Validators・条件付きルール — **✅ 完了（2026-12-20）**: 336 tests / 1849 assertions、phpstan 0。

### 目的

Yii2 の主要な組み込みバリデータを追加し、`when` 条件と HTML5 クライアント検証属性を整える。

### スコープ / API

追加バリデータ（`ValidatorFactory` の `BUILTIN` に登録、ja/en カタログも追加）:

| キー | クラス | 概要 |
|---|---|---|
| `url` | `UrlValidator` | scheme/defaultScheme、有効 URL（IDN は可能な範囲） |
| `ip` | `IpValidator` | IPv4/IPv6、CIDR 範囲、除外範囲 |
| `date` / `datetime` / `time` | `DateValidator` 等 | フォーマット検証（`Y-m-d` 等）、min/max |
| `file` | `FileValidator` | UploadedFile（M23）またはパス、拡張子/MIME/サイズ上下限 |
| `image` | `ImageValidator` | 画像の拡張子/MIME/寸法（`getimagesize`、GD 必須にしない） |
| `exist` | `ExistValidator` | 対象テーブル/属性に値が存在するか（ActiveRecord の `exists()` 利用） |
| `filter` | `FilterValidator` | `filter` コールバック/組み込みフィルタで値を変換 |
| `in` | `InValidator` | `range` の別名（Yii2 の `'in'` 記法対応） |
| `captcha` | `CaptchaValidator` | セッションの CAPTCHA コードと照合（SVG 生成の `Captcha` ヘルパーを同梱、GD 不要） |

- `when`: Validator 共通オプション `when => callable(ValidatesModel): bool`（false なら検証スキップ）。
- `Validator::clientAttributes()`: ルールから HTML5 属性（`required`, `maxlength`, `pattern` 等）を返し、
  `ActiveForm` / `Html` が利用。
- `exist` / `file` などは DB/UploadedFile と連携。i18n は `src/Support/Messages/{ja,en}.php` の `validator` カテゴリに追加。
- `AuthGenerator` 等の生成物で使う `captcha` は任意。

### 実装タスク

- [x] `UrlValidator` / `IpValidator` / `DateValidator` / `DatetimeValidator` / `TimeValidator`
- [x] `FileValidator` / `ImageValidator` / `ExistValidator` / `FilterValidator` / `InValidator` / `CaptchaValidator`（+ `Captcha` SVG ヘルパー）
- [x] `when` オプションと `ValidatorFactory` 登録、ja/en カタログ追加
- [x] `clientAttributes()` と ActiveForm 連携
- [x] テスト: 各バリデータの正常/異常・ja/en メッセージ、`when` のスキップ、clientAttributes 出力
- [x] ドキュメント: `document/06-validation.md` 更新

### 受け入れ条件

1. 追加した全バリデータが Yii2 風ルール記法で動作し、英語キー＋ja/en カタログでメッセージが返る
2. `when` が false を返すと検証されずエラーにならない
3. `exist` が DB の存在有無を判定し、`file`/`image` が UploadedFile を検証する

### 実装メモ

- 新設: `src/Validators/{UrlValidator,IpValidator,DateValidator,DatetimeValidator,TimeValidator,
  FileValidator,ImageValidator,ExistValidator,FilterValidator,InValidator,CaptchaValidator}.php`、
  `src/Web/Captcha.php`（インライン SVG・GD 不要・セッション保存、セッション未起動時はプロセス内ストア）。
- `Validator` 基底に共通オプション `when`（`(ValidatesModel, string): bool`、false でその属性をスキップ）と
  `clientAttributes()`（HTML5 属性: required/maxlength/maxlength/min/max/pattern/accept/step）を追加。
  `ValidatableTrait::clientAttributes($attribute)` がシナリオ・`unsafe`・`when` 付きルールを除外して合成し、
  `ActiveField` の textInput / passwordInput / textarea に自動適用（ビュー明示オプションが優先）。
- `FileValidator` / `ImageValidator` は `Oikaze\Web\UploadedFile`（単体・配列 `maxFiles`）とローカルパスの
  両方を検証。`ImageValidator` は `getimagesize()`（GD 不要）。`ExistValidator` は `UniqueValidator` と同形の
  `targetClass` / `targetAttribute` → `exists()`。
- `FilterValidator` の組み込みフィルタは trim / striptags / lowercase / uppercase（1 引数の PHP 関数名も直接使用）。
  変更系バリデータから `setAttribute` を呼べるよう **`FormModel::setAttribute` を protected → public に拡張**（AR は元来 public）。
- `Validator::stringify()` が配列値で Array-to-string 警告を出す不具合を修正（`'[array]'` を返す）。
- ja/en カタログ `validator` カテゴリに message キー 20 件追加。
- テスト: `tests/Unit/ValidatorExtensionsTest.php` 23 件（テスト内は `I18N::setLocale('en')` で英文メッセージを検証）。
  画像テストの PNG は crc32 + gzcompress で自前生成（外部依存なし）。

---

## M27: DB ドライバ・Schema・Migration 操作・AR 補助 — **✅ 完了（2026-12-20）**: 357 tests / 1937 assertions、phpstan 0。

### 目的

複数 DB 対応とマイグレーション操作・AR の一括操作 API を拡充する。

### スコープ / API

- **Schema / ドライバ**:
  - PostgreSQL Schema（`PgsqlSchema`）: テーブル一覧、カラム型/null/既定値/主キー/外部キー/インデックス
    （`information_schema` / `pg_catalog`）。`Connection::getSchema()` で `pgsql` を選択
  - MySQL Schema: FK・インデックス・コメント取得の実機検証と不足項目の補完（前回持ち越し）
  - 接続設定: タイムゾーン等の PDO 属性、`tablePrefix`（任意）
- **Migration 操作**（`SchemaBuilder` 拡張）:
  - `addForeignKey($name, $table, $columns, $refTable, $refColumns, $onDelete = null, $onUpdate = null)`
  - `dropForeignKey($name, $table)`
  - `renameColumn($table, $old, $new)` / `dropColumn($table, $column)` / `alterColumn($table, $column, Column)`
  - `renameTable($old, $new)` / `truncateTable($table)`
  - SQLite 制約への対応（テーブル再作成が必要な操作は対応可否を明記）
- **Migration ジェネレータ**: `soyokaze migration --name=...`（`migrations/M..._xxx.php` 雛形生成）
- **AR 補助**:
  - `ActiveRecord::updateAll(array $attributes, array|string $condition = '', array $params = [])`
  - `ActiveRecord::deleteAll(array|string $condition = '', array $params = [])`
  - `ActiveRecord::updateCounters(array $counters)` / `updateAllCounters()`
  - `$model->refresh()`（DB 再読込）
  - 楽観ロック: `optimisticLock` プロパティ（バージョン列）で `update` 時に条件付き UPDATE、失敗時例外
- **QueryBuilder**: `distinct()`、`Query::exists()` のサブクエリ条件強化、`batch()`/`each()` の Query 対応（M18 連携）
- 接続: read/write 分離（`masters`/`slaves` 設定）は任意・将来課題として設計メモのみでも可。

### 実装タスク

- [x] PostgreSQL Schema（メタデータ取得、型マッピング、SQL 生成テスト＋可能なら実機）
- [x] MySQL Schema の FK/インデックス取得補完と実機検証（環境が無い場合は SQL 生成テスト）
- [x] Migration 操作（add/dropForeignKey、rename/drop/alterColumn、rename/truncateTable）と SQLite 対応
- [x] `soyokaze migration` ジェネレータとテンプレート
- [x] AR 補助（updateAll/deleteAll/updateCounters/refresh/楽観ロック）、QueryBuilder distinct
- [x] テスト: 各 Schema のメタデータ、Migration 操作（SQLite 実機＋MySQL/PgSQL SQL 生成）、AR 補助・楽観ロック
- [x] ドキュメント: `document/05-database.md` 更新

### 受け入れ条件

1. PostgreSQL / MySQL / SQLite の Schema が共通インターフェースでテーブル・カラム・PK・FK を返す
2. Migration で外部キー追加/削除・カラム変更ができ、`soyokaze migration` が雛形を生成する
3. `updateAll` / `deleteAll` / `updateCounters` / `refresh` が動作し、楽観ロック競合時に更新が失敗する

### 実装メモ

- 新設: `src/Db/PgsqlSchema.php`（information_schema/pg_catalog: カラム・PK・FK・インデックス・
  serial 判定・型マップ。nextval で AutoIncrement 判定）、`src/Db/StaleObjectException.php`、
  `src/Soyokaze/MigrationGenerator.php`＋`templates/soyokaze/migration/migration.tpl`。
- `MySqlSchema` に FK（KEY_COLUMN_USAGE・複合キーは constraint 単位で束ねる）と二次インデックス
  （STATISTICS・PRIMARY 除外）を追加。両スキーマの取得 SQL は public static メソッドでテストから検証。
- `SchemaBuilder` に `addForeignKey` / `dropForeignKey` / `renameColumn` / `dropColumn` / `alterColumn` /
  `renameTable` / `truncateTable` を追加（SQL 生成は public `sql*` メソッド）。SQLite 版は
  renameColumn（3.25+）・dropColumn（3.35+）・renameTable・truncateTable(DELETE FROM) に対応し、
  alterColumn と FK 変更は `DbException` で明示拒否。`Migration` 基底にも同名の薄いラッパーを追加。
- `Connection`: `pgsql` ドライバ対応と `tablePrefix`（`{{%table}}` 記法）追加。
- `ActiveRecord`: `updateAll` / `updateAllCounters` / `deleteAll`（空条件=全件、Yii2 同様）・
  `updateCounters`（メモリ同期付き）・`refresh()`・`optimisticLock()`。楽観ロックは
  `UPDATE ... WHERE PK AND version=<現値>` で version+1、0 行なら `StaleObjectException`（メモリ側は旧値に復元）。
  該当しない通常モデルの挙動は不変（回帰 `testModelWithoutLockIsUnaffected`）。
- `Query::distinct()`（＋`QueryBuilder` の `SELECT DISTINCT`）、`buildUpdate`/`buildDelete` の
  条件型を `array|string|null` に拡大、`buildUpdateCounters` 追加。
- テスト: `SchemaOpsTest` 11 件（ドライバ選択・tablePrefix・SQL テンプレート・SQLite リアル操作・
  SQLite 非対応の拒否・distinct）、`ActiveRecordHelpersTest` 6 件（bulk/カウンタ/refresh/楽観ロック）。
  `MigrationGeneratorTest` 4 件（雛形・Migrator 適用/ロールバック・名前整形・CLI 発行）。
  Support 資産: `tests/migrations/M240115000006_create_inventories.php`＋`Inventory` モデル。

---

## M28: Logger / Console / Queue / Scheduler 拡充 — **✅ 完了（2026-12-20）**: 396 tests / 2083 assertions、phpstan 0（Redis テストは ext-redis 未導入のため skip）。

### 目的

運用向けのログ・CLI 体験・非同期処理基盤を強化する。

### スコープ / API

- **Logger**（`Oikaze\Log\`）:
  - 複数ターゲット対応: `Logger` が `targets` 配列を受ける（`FileTarget`, `StreamTarget`, `DbTarget` 任意）
  - レベルしきい値（`levels` / `except`）、日付・サイズによるローテーション（`maxFiles`, `rotateBy`）、
    PSR-3 コンテキストの `{placeholder}` 展開、カテゴリ/チャンネル（例: `app`, `sql`, `auth`）
  - Application の既定 Logger 設定を後方互換で維持
- **Console**:
  - `Command` ヘルパ: `ask()`, `confirm()`, `choice()`, `progress()`（バー表示）、`table()`（配列の表整形）、
    `info()/warn()/error()`（STDERR/STDOUT 使い分け）
  - `--help` のオプション説明メタデータ（`Command::options(): array` 等）を追加し、ヘッダに表示
- **Queue**:
  - `QueueDriverInterface` を抽出し、現行 DB キューを `DatabaseQueueDriver` 化。
  - `InMemoryQueueDriver`（テスト用）、`RedisQueueDriver`（ext-redis 必須・未導入時は案内）、
    `SqsQueueDriver` は将来課題（インターフェースのみ）
  - `Pusher` / `Worker` をドライバ経由に統一し、既存の `queue/*` コマンドとテストを維持
- **Scheduler（cron）**:
  - `Oikaze\Queue\Scheduler`（5 フィールド cron 式パーサ）＋ `schedule/run` コマンド
  - アプリ側でスケジュール定義（コールバック/ジョブ）を登録し、該当時刻のタスクを実行（ロックで多重実行防止）

### 実装タスク

- [x] Logger マルチターゲット・レベル・ローテーション・コンテキスト展開
- [x] Console 対話/進捗/テーブル/出力レベルヘルパと `--help` オプション説明
- [x] Queue ドライバインターフェース化 + DB ドライバ移行 + InMemory + Redis（任意）
- [x] `Scheduler` と `schedule/run`（cron 式・多重実行ロック）
- [x] テスト: Logger ターゲット/レベル/ローテーション、Console 補助出力、Queue 各ドライバ、
      Scheduler の時刻判定
- [x] ドキュメント: `document/09-cli-console.md` / `10-worker-queue.md` / `13-error-logging-security.md` 更新

### 受け入れ条件

1. Logger に複数ターゲットを設定でき、レベルでフィルタされ、ファイルがローテーションされる
2. Console コマンドで `confirm()` / 進捗バー / テーブル表示が使える
3. Queue がドライバ抽象化され、既存 `queue/*` コマンドが後方互換で動作する
4. `schedule/run` が cron 式に一致するタスクのみを実行する

### 実装メモ

- Logger（`src/Log/`）: `TargetInterface`＋ `FileTarget`（rotateBy size/date・`{date}`・maxSize/maxFiles）・
  `StreamTarget`（`StreamTarget::forStream()` でテスト注入可）・`DbTarget`（`log` テーブル・
  失敗時 error_log に縮退）。`Logger` は旧 `new Logger($path)` と Web Application 既定を後方互換維持。
  コンテキスト `category` キーをカテゴリ/チャンネルに使用、PSR-3 `{placeholder}` 展開＋消費キー除去。
- Console: `Command` に `ask` / `confirm` / `choice` / `progress()`（`Oikaze\Console\ProgressBar`）/
  `table()` ＋ `Command::formatTable()` ／ `info`（STDOUT）/ `warn`・`error`（STDERR）、
  `options()` メタデータ（`--help` ヘッダに一覧・`optionsHelp()`）。出力先入力は
  `stdout()/stderr()/readLine()` をテストで差し替え可能。非対話時は既定値にフォールバック。
- Queue: `QueueDriverInterface`（push/claim/complete/fail/retryFailed/prune）、`DatabaseQueueDriver`
  （M5 の SQL 集約）、`InMemoryQueueDriver`、`RedisQueueDriver`（ext-redis 必須・未導入環境は skip）。
  `Pusher`/`Worker` は第 1 引数にドライバまたは Connection（後方互換＝DatabaseQueueDriver 化）。
  既存 `queue/*` コマンド・QueueWorkerTest は無修正で通る。
- Scheduler: `Oikaze\Queue\CronExpression`（5 フィールド・`*`,`,`,`-`,ステップ・日/曜 OR 論理・入力検証）、
  `Oikaze\Queue\Scheduler`（`call()`/`job()`、`run(?DateTimeInterface)`、`schedule_lock` テーブル
  による多重実行防止＋1 時間での stale ロック自動解除）、`bin/oikaze schedule/run`（`--file=`）。
- テスト: `LoggerTargetsTest` 10 件・`ConsoleHelpersTest` 11 件・`QueueDriversTest` 7 件（1 skip）・
  `SchedulerTest` 11 件。Support 資産 `tests/Support/Jobs/SpyJob.php`。

---

## M29: REST / API 補助・セキュリティ / HTTP — **✅ 完了（2026-12-20）**: 411 tests / 2155 assertions、phpstan 0（Redis 1 件 skip）。

### 目的

API の表現力と HTTP/セキュリティ面の実運用機能を追加する。

### スコープ / API

- **REST / Serializer**:
  - `Oikaze\Web\Serializer`: `fields` / `excludeFields` / `expand`（関連の展開）/ `extraFields` を設定可能
  - `ApiGenerator` / `RestController` に統合（既存 `_meta`・OpenAPI を維持）
  - バージョニング: `pathPrefixes`（既存）に加え、`Accept-Version` ヘッダや設定によるバージョン切替を簡易対応
  - ページングヘッダ補助（`X-Total-Count` / `Link` 等、設定で ON）
- **RateLimiter ミドルウェア**（M19 Cache 利用）:
  - IP またはユーザー単位のスライディング/固定ウィンドウ制限、`X-RateLimit-*` ヘッダ、429 + `Retry-After`
  - ログイン試行制限への適用例
- **CORS ミドルウェア**: 許可オリジン/メソッド/ヘッダ/credentials、`OPTIONS` プリフライト応答
- **Content Negotiation**: `Accept` ヘッダ解析（JSON/HTML/text）、`Controller::negotiate()` / フォーマッタ
- **HTTP キャッシュ補助**: ETag/Last-Modified 生成、`If-None-Match` による 304 応答ヘルパー
- **セキュリティヘッダミドルウェア**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Content-Security-Policy`（設定可）
- `CsrfMiddleware` / `SessionMiddleware` との共存、既存 REST テストの後方互換

### 実装タスク

- [x] `Serializer`（fields/exclude/expand/extraFields）と REST/ApiGenerator 統合
- [x] API バージョニング補助・ページングヘッダ（設定 ON）
- [x] `RateLimiter` ミドルウェア（Cache 連携）
- [x] `CorsMiddleware` / セキュリティヘッダミドルウェア
- [x] Content Negotiation・ETag/304 ヘルパー
- [x] テスト: Serializer の展開/除外、RateLimiter の 429/ヘッダ、CORS プリフライト、ETag 304、
      既存 API/CSRF テスト回帰
- [x] ドキュメント: `document/04-middleware-http.md` / `11-soyokaze.md` / `13-error-logging-security.md` 更新

### 受け入れ条件

1. Serializer 設定でレスポンスのフィールドを制限し、関連を `expand` できる
2. RateLimiter が上限超過時に 429 と `Retry-After` を返し、ヘッダに残量を出す
3. CORS プリフライト（`OPTIONS`）が設定どおりのヘッダを返す
4. ETag 一致のリクエストで 304 が返る

### 実装メモ

- 新設: `src/Web/{Serializer,ApiVersion,ApiVersionMiddleware,RateLimiterMiddleware,CorsMiddleware,
  SecurityHeadersMiddleware,ContentNegotiator,HttpCache}.php`。
- `Serializer`: fields（fields が明示された場合同ホワイトリスト）/ exclude / expand（populated →
  __get → get{Relation}() の順、ActiveQuery を返す getter はスキップ）/ extra-fields。
  expand・extra は fields ホワイトリストの外で常に付与（exclude でのみ外せる）。
  `forRequest($request, ?string $baseResource)` が生成 REST の Resource クラス（ホワイトリスト）を
  基本変換に使う。既存 `_meta` / OpenAPI / 生成コードの既定応答は不変（回帰全緑）。
- `Controller` に `negotiate()`（ContentNegotiator）と `withPagingHeaders()`（X-Total-Count ＋
  RFC 8288 Link: first/prev/next/last）追加。api controller.tpl の index/view/create/update で
  Serializer 経由化、index でページングヘッダ。
- `RateLimiterMiddleware`: 固定ウィンドウ。M19 Cache 併用時はキャッシュキーを PSR キー規則に
  直す（`:`→`.` 等のサニタイズ）。Cache 未指定はプロセス内ストア。429 応答は RFC 9457 風 JSON。
- テスト: `RestSecurityTest` 15 件（Serializer 単体・ApiVersion 406/既定・RateLimiter 429/ヘッダ/
  except・CORS プリフライト 200/403・セキュリティヘッダ保持・Accept q 値・ETag 304・
  生成 API E2E で X-Total-Count/Link/`?fields=` 検証）。

---

## M30: 認証付帯機能（Mailer・パスワードリセット・メール確認・2FA） — **✅ 完了（2026-12-20）**: 421 tests / 2243 assertions、phpstan 0（Redis 1 件 skip）。

### 目的

実アプリで必要なアカウント管理フローを揃える。

### スコープ / API

- **Mailer**（`Oikaze\Mail\`）:
  - `MailerInterface::send(Message $message): bool`
  - `Message`（from/to/subject/textHtml/attachments の基本）
  - `LogMailer`（ログ/ファイル出力・テスト用・既定）、`PhpMailer`（`mail()`）、`SmtpMailer` は将来/任意
  - Application コンポーネント登録、i18n メールテンプレート（ja/en）
- **パスワードリセット**:
  - マイグレーション: `password_reset_token`（`user_id`, `token_hash`, `expires_at`, `used_at` 等）
  - サービス: `PasswordResetService`（トークン発行→メール送信、有効期限・単回使用・`confirm()` でパスワード更新）
  - コントローラ/ビュー: リクエストフォーム・リセットフォーム（`AuthController` 拡張または専用コントローラ）
  - `soyokaze auth` の生成物にリセット用足場を追加（`--with-password-reset` 等のオプション、任意）
- **メール確認**:
  - `email_verification_token`（または users の `email_verified_at` + token）マイグレーション
  - 登録時確認メール送信、確認 URL で検証、未確認ユーザーの扱い（`IdentityInterface` 拡張は任意・ミドルウェアで制御）
- **2FA（TOTP）**:
  - `Oikaze\Auth\Totp`（RFC 6238、base32 シークレット、±1 ウィンドウ、リカバリコード任意）
  - users の `two_factor_secret` カラム、ログイン後のコード検証ステップ（コントローラ/ミドルウェア）
- 認可・レート制限（M20/M29）と連携（リセット申請のスロットリングなど）

### 実装タスク

- [x] `MailerInterface` / `Message` / `LogMailer` / `PhpMailer` と Application 配線
- [x] パスワードリセットのマイグレーション・サービス・コントローラ・ビュー
- [x] メール確認のマイグレーション・送信・確認アクション
- [x] `Totp` 実装と 2FA ログイン検証ステップ
- [x] `AuthGenerator` / `bin/oikaze soyokaze auth` の生成物拡張（任意オプション）
- [x] テスト: トークン発行/期限切れ/再利用拒否/パスワード更新、確認メールフロー、TOTP の RFC 6238 テストベクタ
- [x] ドキュメント: `document/07-session-auth.md` 更新

### 受け入れ条件

1. パスワードリセット申請でメール（LogMailer で検証可）が送られ、有効なトークンのみで新パスワード設定できる
2. 期限切れ・使用済みトークンは拒否される
3. メール確認トークンで `email_verified_at` が設定される
4. TOTP コードが RFC 6238 のテストベクタと一致し、ログイン検証に使える

### 実装メモ

- Mail（`src/Mail/`）: `Message`（fluent builder、添付/headers）、`MailerInterface`、`LogMailer`
  （`sentMessages` で検査可・PSR-3 送信ログ）、`PhpMailer`（RFC 2047 件名エンコード）。
  `Web\Application` 既定で `MailerInterface` → LogMailer（`components` で上書き可、logger を自動注入）。
  ja/en `mail` カテゴリ（passwordReset/emailVerify の subject/body。
- `Auth\PasswordResetService`: トークンは sha256 ハッシュ保存・既定 1 時間・単回使用（used_at の
  アトミック Claim）・`confirm()` で password_hash 更新＋auth_key 再生成・`prune()`、identityClass 必須。
  未知メールには送信しない（null）。`Auth\EmailVerificationService`: `email_verification_token` テーブル、
  `users.email_verified_at` 自動付与（`ensureSchema()`）、`isVerified()` は列無し環境で true。
- `Auth\Totp`: RFC 4226 HOTP（`pack('J', counter)`、20 バイト SHA-1 シークレットで RFC 6238 テストベクタ
  検証済み）・base32 復号/符号化・`otpauthUri()`・±1 ウィンドウのタイミング安全比較・
  `verifyIdentity()`（two_factor_secret 属性）。`Web\TwoFactorMiddleware` は `Auth\User` ファサードの
  identity（または生 identity）の secret を確認し、未検証なら `verifyRoute` へ 302。
- `soyokaze auth` に `--with-password-reset/--with-email-verification/--with-two-factor` を追加
  （users 列・トークンテーブルをマイグレーションへ、actionRequestReset/actionReset/actionVerifyEmail/
  actionVerifyTwoFactor・request-reset/reset/verify-2fa ビュー、サービスヘルパ private メソッドを生成）。
  無指定時の出力は M6 から不変。
- テスト: `AuthFlowsTest` 10 件（Mailer 記録/リセット発行→メール→更新・期限切れ/再利用拒否・
  確認フロー・RFC 6238 ベクタ・ウィンドウ・2FA ミドルウェア 302/通過・生成スキャフォールドの lint）。
  Support 資産: `tests/Support/Models/VerificationUser.php`＋`M240115000007_create_verification_users.php`。

---

## M31: i18n 高度化・Formatter — **✅ 完了（2026-12-20）**: 436 tests / 2302 assertions、phpstan 0（Redis 1 件 skip）。**Phase 2 完了**。

### 目的

日付・数値・通貨などのロケール別フォーマットと、メッセージソース・生成物の i18n を完成させる。

### スコープ / API

- **Formatter**（`Oikaze\Base\Formatter`、Yii2 Formatter 相当）:
  - `asDate`, `asTime`, `asDatetime`, `asTimestamp`, `asNumber`, `asCurrency`, `asPercent`, `asBoolean`, `asSize`
  - locale は `I18N::locale()` を参照。`ext-intl` があれば `NumberFormatter`/`IntlDateFormatter` を利用し、
    無ければ簡易フォーマットへフォールバック（テストは両方の想定・環境依存を吸収）
  - フォーマット定義は設定可能（`dateFormat`, `datetimeFormat`, `numberFormat` 等）
- **I18N 拡張**:
  - メッセージソースの抽象化（Php 配列＋app 上書きは現状維持、追加でカテゴリ別カタログ・複数ソース検索）
  - 複数形対応（`I18N::plural(category, singular, plural, count)` または `t()` パラメータ `{n}` と複数形キー）
  - パラメータ数値のロケール整形、日付/数値プレースホルダの任意対応
- **生成物の i18n 完了**:
  - `FormGenerator` / `AuthGenerator` / `CrudGenerator`（既に `--i18n` 済みの部分含む）の残り UI 文言を
    `t('app', 'crud.*' / 'form.*' / 'auth.*')` 化し、ja/en カタログを追加
  - `--i18n` を `form` / `auth` など各ジェネレータへ展開（既定オフで後方互換）
- バリデーションメッセージ・CLI メッセージの既存カタログとの整合を確認。

### 実装タスク

- [x] `Formatter` 実装（date/time/number/currency/percent/boolean/size、intl 有無フォールバック）
- [x] I18N のメッセージソース抽象化・複数形・プレースホルダ拡張
- [x] 生成物（form/auth 等）の `--i18n` 展開とカタログ追加
- [x] テスト: ja/en での日付・数値・通貨・複数形、intl 未導入環境でのフォールバック、生成コードの i18n 出力
- [x] ドキュメント: `document/08-view-tailwind.md` など関連文書と `16-getting-started.md` 更新

### 受け入れ条件

1. `OIKAZE_LANG` の切替で日付・数値・通貨の表示形式が ja/en で変わる
2. 複数形メッセージが count に応じて正しく選択される
3. `--i18n` 付き生成物の日英切替が動作する

---

## リスクと対応

| リスク | 対応 |
|---|---|
| M18 の Eager Loading で関連のネスト/クロージャ/`viaTable` の複雑さが増す | まず `with('rel')` の 1 階層を完成させテストを固定 → ネスト・クロージャ・via を段階追加。既存の遅延ロードとの併用をテスト |
| M20 RBAC が大きくなりすぎる | フラット〜1 階層を必須、多階層はテーブル設計だけ先に用意し段階対応。`can()` 未設定時は後方互換で `true` |
| M21 で `UrlResolver` の既存挙動を壊す | 既存 `UrlResolverTest` を先に回帰基準として固定し、`rules` 未設定時は完全に現行コードパスを通す |
| M24 Widget 群の実装量が多い | `ActiveForm` と `LinkPager` を最優先し、`Pjax`・テーマは任意タスクに降格可能 |
| M27 の DB 実機検証（MySQL/PostgreSQL）環境がない | SQL 生成・メタデータ取得ロジックを SQLite とモックでテストし、実機は Docker 環境が用意できた時点で確認 |
| M30 のメール送信テストが外部依存になる | `MailerInterface` + `LogMailer` を既定にし、送信内容をファイル/メモリで検証 |
| i18n 追加文言のカタログ漏れ | 各マイルストーンで ja/en 両カタログを必須にする（テストで両 locale を確認） |

## 完了時の扱い

- 各マイルストーン完了ごとに `document/15-roadmap.md` へ実績（テスト数・PHPStan）を追記する。
- 各機能の詳細設計は既存の `document/01〜13` の該当ファイルを更新し、必要に応じて節を追加する。
- 全マイルストーン完了時点で再度 Yii2 とのギャップ分析を行い、優先度「低」の項目（HttpClient・プロファイラ等）の採否を判断する。
