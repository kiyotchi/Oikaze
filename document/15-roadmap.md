# 15. ロードマップ（実装順序）

## マイルストーン

### M1: 走る最小コア（目安: 最初の動作確認まで）
- composer 設計、namespace `Oikaze\` 初期セット
- 01-core-and-di.md: Component, Container, Logger(最小)
- 02/03: Controller + UrlManager（自動推測、シンプル1種のみ）
- 04: MiddlewarePipeline（PSR-15のみ、クラス記法）+ Request/Response 派生
- 09: `serve` コマンドのみ（router.php)
- **完了条件**: `/site/index` で "Hello" が出るテストが緑
- **✅ 完了（2026-12-15）**: 32 tests / 55 assertions OK。実装は `src/Base`, `src/Di`,
  `src/Web`（Application/Controller/UrlResolver/MiddlewarePipeline/View）, `src/Console`（serve）。
  運用上の補足: ローカル実行 PHP は `/opt/homebrew/opt/php@8.4/bin/php`（既定が 8.1 のため）。
  未完の持ち越し: PSR-14 EventDispatcher 統合、Cache、UrlRule 正規表現エンジン、
  Laravel風 `handle()` 基底 Middleware、`on/as` 構文の middleware 接続 → M2 以降。

### M2: データ層（動的なものが作れる段階）
- 05: Connection + QueryBuilder + Query + MySQL Schema
- 05: ActiveRecord コア（find/save/delete/relations）
- 09: `db/migrate` コマンド連携
- 06: Validator 内蔵一式 + FormModel
- **完了条件**: ユーザー登録→検索が SQLite と MySQL 両方でテストされてる
- **✅ 完了（2026-12-15）**: 46 tests / 104 assertions。
  `src/Db`（Connection/Command/Query/QueryBuilder/Schema/SqliteSchema/MySqlSchema/
  SchemaBuilder/Migration/Migrator/ActiveRecord/ActiveQuery）、`src/Base/ValidatableTrait` +
  FormModel、`src/Validators/*`（required/string/integer/number/boolean/email/match/
  range/default/trim/compare/unique/each/safe/inline）、`bin/oikaze migrate`。
  SQLite は実機テスト。**MySQL は SQL 生成のみテスト**（サーバ未環境のため、接続部分は未検証）。
  持ち越し: MySQL での実行確認（Docker 立ち上げ後）、PostgreSQL Schema、read/write 分離、
  インデックス/FK 情報の MySQL 完全取得（Soyokaze 前に必要）、each バリデータの trim/default 対応。

### M3: View と画面（見た目が出る段階）
- 08: View + Html + AssetBundle + Tailwind CLI 統合
- 13: ErrorHandler（本番404含む）
- **完了条件**: Tailwind スタイルのレイアウトで CRUD 画面が見える
- **✅ 完了（2026-12-15）**: 60 tests / 166 assertions。
  `src/View`（layouts/register 系/head()）、`src/Web/Html`、`src/Assets`
  （AssetBundle/AssetManager＝Tailwind CLI ビルド＋コンテンツハッシュ発行＋依存順解決）、
  `src/Web/AssetsMiddleware`（/assets/* 配信）、`src/Web/ErrorHandler`
  （本番簡易ページ/debug トレース画面/RFC 9457 Problem Details）、`RequestIdMiddleware`。
  Controller::runAction に POST バインド追加、render に layout 適用。
  例アプリ: `example/views/layouts/main.php` + messages CRUD（作成/一覧/削除/バリデーション表示）。
  運用補足: Tailwind 用に `npm install tailwindcss @tailwindcss/cli`（例アプリ内、--no-save）。
  未完の持ち越し: block/fragment cache・Widget（09 の残部）、CSRF/CSP（M4）、
  405 Method Not Allowed の判定。

### M4: セッション・認証
- 07: SessionHandler（DB/File/Array）+ IdentityInterface + User
- 13: CsrfMiddleware, request id
- **完了条件**: ログイン→再訪で自動ログイン
- **✅ 完了（2026-12-15）**: 73 tests / 210 assertions。
  `src/Web/Session`（SessionStoreInterface / PHP Session / ArraySession / DbSession / FileSession）、
  `src/Auth`（IdentityInterface / IdentityTrait(auth_key) / User: ログイン・ログアウト・
  HMAC 署名付き自動ログインクッキー・API トークン取得）、`src/Web/SessionMiddleware`、
  `CsrfMiddleware`（二重送信・403・/api/ 免除）、`Html::csrfField()`、レイアウトに `$user` 注入。
  Container 改善: 名前付き引数による構築（既定値スキップで位置ズレしない）、ネスト定義対応、
  未登録型は default/null フォールバック。AR の `__get` は属性が getter に優先（getId 再帰修正）。
  実機確認: ログイン → DB セッション行作成 → セッション全消去後も署名クッキーで自動ログイン
  （セッション行復元）→ 改竄クッキーは拒否 → CSRF なし POST は 403。
  持ち越し: 簡易RBACの can() 実本体（Soyokaze と統合時に）、パスワード忘れ再設定フロー、
  セッション GC の定期実行（worker と連携）。

### M5: CLI と Worker
- 09: 残りのコマンド（serve以外）
- 10: Queue + Worker + queue/listen, queue/retry
- **完了条件**: SIGTERM graceful shutdown のテストが通る
- **✅ 完了（2026-12-15）**: 84 tests / 259 assertions。
  `src/Console/Command`（オプション解析・`--config`→Connection・`-h/--help`・exit code 規約
  0/1/2）、コマンド一式: serve / db/create / db/drop / db+migrate / asset/build / cache/flush /
  user/create / queue/listen・run・retry・prune。
  `src/Queue`: JobInterface（serialize）、Pusher、Worker（claim→run→done/retry/failed、
  指数バックオフ、pcntl_timeout、SIGTERM/SIGHUP=graceful・SIGINT=即終了、
  スライス usleep ＋ pcntl_signal_dispatch でアイドル中も即応）。
  SIGTERM graceful shutdown を テスト内 fork ＋実シグナルで検証（0.6s 以内で exit 0）。
  例アプリ: `Example\jobs\WelcomeJob` → `bin/oikaze queue/run` で実行確認済み。
  持ち越し: キューの複数ワーカーの同時実行テスト、Redis/SQS ドライバ、cron スケジューラ。

### M6: Soyokaze
- 11: Model / CRUD / REST API / Auth ジェネレータ
- **完了条件**: テーブル選択→CRUD生成→動作確認 が 1 CLI/1 UI で完結
- **✅ 完了（2026-12-15）**: 88 tests / 294 assertions。
  `src/Soyokaze`: ModelGenerator（スキーマ→rules()/labels）、CrudGenerator（一覧/詳細/作成/削除
  のコントローラ＋Tailwind ビュー）、ApiGenerator（REST verbs コントローラ／Resource
  ホワイトリスト／ページング _meta／OpenAPI 3.1 yaml＋`/docs` エンドポイント）、
  AuthGenerator（users/session マイグレーション、IdentityTrait 対応 User、AuthController、
  login ビュー）。`bin/oikaze soyokaze model|crud|api|auth`（--force で上書き、SKIP 表示）。
  基盤: UrlResolver に pathPrefixes（例: `/api/v1` → api 名前空間）と **REST 動詞ルーティング**
  （`RestController` インターフェース、405/404）、RequestFactory に JSON ボディ解析、
  Controller::asText/Html::firstError、Inflector 複数形ユーティリティ。
  生成コード実動作をテスト化（生成→require→CRUD/API/Put/Delete/405/404/OpenAPI 検証）。
  例アプリ: `soyokaze api --model=Example\models\Message` 生成 →
  POST/GET(ページング)/PUT/DELETE/docs/405/422 全部実機動作。
  持ち越し: Web UI（Soyokaze コントローラ＋プレビュー差分）、既存ファイルとの diff 表示、
  テンプレートのカスタマイズ機構、each+trim/default バリデータ対応。

### M7: AI 連携
- 12: AiComponent, AgentResolver, ChatWidget, AI API エンドポイント
- **完了条件**: chat エンドポイントがストリーミング回答する
- **✅ 完了（2026-12-15）**: 102 tests / 318 assertions。NeuronAI は `neuron-core/neuron-ai` ^4.1
  （M12 文書の名前 `neuron-ai/neuron-ai` は現行 packagist では提供されず同名実害なし）。
  `src/Ai`: ChatMessage / AiDriver（complete + stream Generator）/ EchoDriver（API キー不要
  のデモ・テスト用）/ **NeuronDriver**（NeuronAI 4.x Agent + Anthropic/OpenAI プロバイダ、
  TextChunk を adapting）/ **AiComponent**（driver: echo|neuron|AiDriver 実装 or Neuron Agent、
  systemPrompt・履歴・dbTool）/ **DbQueryTool**（SELECT 限定・keyword 検出・テーブル
  ホワイトリスト・context()=JSON 返却）/ **AiController**（POST /ai/chat → SSE:
  `data: {"delta":...}` + `data: [DONE]`）/ **ChatWidget**（Tailwind、fetch リーダで
  SSE 解析、X-CSRF-Token 送出）。
  基盤: `Web/BearerTokenMiddleware`（Authorization: Bearer → findIdentityByToken → 401）、
  `Web/CallbackStream`（Generator を PSR-7 Stream に、読み捨て不可）、ResponseEmitter を
  逐次 flush 化、URLResolver にclassMap、CsrfMiddleware 既定免除に /ai/。
  実機確認: 例 `/ai/chat` が SSE ストリーミング（echo ドライバ）／`/site/chat` に
  ChatWidget 描画／422 ガード。実 LLM は `OIKAZE_AI_DRIVER=neuron OIKAZE_AI_KEY=...` で切替
  （キー未設定テストのため本番応答は未実測 → 持ち越し）。
  持ち越し: 実 LLM ストリーミングの実機検証、DBQueryTool→NeuronAI Tool アダプタ、
  チャット履歴の永続化、usage/token 計測。

### M8: 仕上げ — **✅ 完了（2026-12-15）**: 102 tests / 318 assertions。
  PHPStan **level 8 エラーゼロ**（phpstan.neon・`composer analyse`）。
  `.github/workflows/ci.yml`（PHP 8.2〜8.5 matrix で phpunit + phpstan）。
  `.editorconfig`、`composer ci`（test + analyse）。
  OpenAPI 3.1 docs／RFC 9457 Problem Details の実機最終確認済み
  （type/title/status/instance + request_id、debug 時 detail/exception/trace）。
  ドキュメント: `README.md`（新設）・`document/16-getting-started.md`（開発者手引き、
  Yii2 対応表付き）。設計当初のパッケージ名 `neuron-ai/neuron-ai` を
  `neuron-core/neuron-ai` に訂正（CLAUDE.md・12-ai-neuron.md）。
  ローカル実行: composer スクリプト内部は `@php` プレフィックス付き（composer を起動した
  PHP バイナリで実行される）。既定 php が 8.1 の環境では
  `php8.4 /opt/homebrew/bin/composer ci` のように composer に 8.2+ バイナリを明示すること
  （CI は setup-php で解決済み）。

### M8.5（post-M8 調整）— **✅ 完了（2026-12-15）**: .env ベース設定への移行。
  `Oikaze\Support\Env` を新設（phpdotenv 相当のサブセット内蔵: export/クォート/エスケープ/
  ${VAR}展開/#コメント/#不変優先＝実環境が勝つ）。`Web\Application` 既定で CWD `.env` を
  ロード（'envPath' で制御）、`Console\Application`・`bin/oikaze` も CWD `.env` をロード。
  `connectionFromArgs` は OIKAZE_DB_DSN/USER/PASS → 旧 config/console.php フォールバック。
  例アプリは `example/.env` + index.php の明示ロードに移行し **config/ フォルダ廃止**。
  テスト 114/344（EnvTest 10件・サブプロセス CLI 設定テスト 2件・--config dsn 検証 追加）。実機: .env のみで migrate/Web/API/debug モード切替（OIKAZE_DEBUG）を確認、config/ フォルダ廃止。

### M8.6（post-M8 調整）— **✅ 完了（2026-12-15）**: `bin/oikaze new` スケルトン生成。
  `new [path=App] [--namespace=App] [--force]` で本番型構成（`public/index.php` ラッパ・
  `router.php`（静的=public/）・フロントコントローラ（.env ロード＋Session/CSRF 有効・
  DB セッションはコメントで案内）・.env・SiteController+Tailwind ビュー・AppAsset
  （Tailwind 入口）の 12 ファイル）を生成し、**最寄りの composer.json へ PSR-4 を自動追記**。
  既存検知で --force を要求、テンプレートは `@generated` ヘッダ付き。
  テスト 116/365（NewCommandTest: ファイル生成・lint・冪等/--force）。実機: `new App` →
  `php -S` 起動で Hello ページ＋`/site/info` JSON 確認、リポジトリ内検証後クリーンアップ。
  `document/16-getting-started.md` に節「0. 雛形生成」を追加。

### M9: GridView 付き CRUD — **✅ 完了（2026-12-17）**: 125 tests / 397 assertions、phpstan 0。
  ランタイム: `Oikaze\Data\Sort`（multi-sort・ホワイトリスト・toggle リンク）、
  `Oikaze\Data\Pagination`（clamp・links）、`Oikaze\Data\ModelSearchFilter`
  （like / = / 日付 from-to、SearchModel に適用）、`Oikaze\View\GridView`
  （ソートヘッダ ▲▼・フィルタ行 5 種・actions 列（POST 削除+CSRF）・ページャ）。
  CRUD v2: SearchModel（モデル隣に生成・継承ベース）+ index（GridView）+ edit ビュー。
  `--basic` で v1 出力。生成モデルから `final` を外した（SearchModel 継承のため）。
  `View::renderFile` を finally 化（parse-error でバッファ漏れしない）。
  `RequestFactory::create` が URI クエリ文字列を解釈するよう修正。
  E2E: 25 件 → ページ分割 / 検索 author 部分一致 / sort 反転リンク / edit 反映を検証。
  残り課題: FK プルダウン（現在 number input）・date ピッカー UI。
- 設計書: **document/17-crud-gridview.md**（SearchModel + 検索/ソート/ページング/edit、
  ランタイム部品 `Oikaze\Data\Sort`・`Oikaze\Data\Pagination`・`Oikaze\View\GridView`）。

### M10〜M13: Gii パリティ — document/18-gii-parity-plan.md
  **✅ M10〜M13 全て完了**
- **M10** リレーション生成 — **✅ 完了（2026-12-17）**: 128 tests / 413 assertions、phpstan 0。
  `Oikaze\Soyokaze\Relations`（FK→モデル解決・belongsTo/hasMany メソッド名・labelAttribute・
  親 route 解決。autoload スキャンは generator namespace に限定）。ModelGenerator:
  belongsTo（FK 列→ `?Related`）/ hasMany（子 FK → ActiveQuery）を生成、**手書き同名
  メソッドはフォールバック名（getUserByXxx）に**（@generated ヘッダ付き既存は同名再生成）、
  未解決 FK は `// relation skipped` コメント。GridView: FK 列を
  `relation / relationLabel / filter:select / filterItems: \Related::dropdown()` に、
  詳細ビューの FK 行を親 label へのリンクに。AR に `dropdown()` / `labelAttribute()` 追加。
  SchemaBuilder: 生 SQL column type（REFERENCES xxx）を strtoupper しない修正。
  残り課題: MySQL schema の FK 取得（hasMany 生成は sqlite 実測済み）・eager loading（N+1）。
- **M11** テンプレート上書き機構 — **✅ 完了（2026-12-17）**: 134 tests / 422 assertions、phpstan 0。
  `Oikaze\Soyokaze\TemplateLoader`（`has/path/render`、解決順: app `templates/` → framework
  `templates/soyokaze/...`）。全生成器の heredoc を `templates/soyokaze/` 配下の .tpl に物理展開
  （model 1・crud 8・api 4・auth 4・new 9、計 26 ファイル）、生成器はすべて loader 経由に切替。
  CLI `--templates=` で指定可。api/resource の `toArray()` 型は `\Oikaze\Db\ActiveRecord` に変更
  （FQ 二重解決バグ修正）。
  受け入れ検証: app `templates/soyokaze/crud/index.tpl` の文言を書き換えて生成 →
  出力ビューに反映されることを実機確認（M11 受け入れ条件 1）。app 側 api-controller.tpl 等
  の上書きも同様。リポジトリ `templates/` は framework 既定（app 上書きはアプリ側ディレクトリ
  `App/templates/` に配置する形）。
- **M13** 単体ジェネレータ — **✅ 完了（2026-12-17）**: 138 tests / 443 assertions、phpstan 0。
  `soyokaze form`（FormModel + view、モデル rules/labels の流用）、
  `soyokaze view --controller=site --action=dashboard`（既存ビュー SKIP）、
  `soyokaze controller --name=admin-dashboard --actions=index,stats`（対応 view も生成）。
  テンプレートは M11 の loader 経由でカスタマイズ可能（form view も tpl に配置）。
  受け入れ検証: フォルム作成→保存→エラー表示 / 既存アクション用空白 view /
  コントローラ+view ペアが 404 なしで動作（機能テスト・php -l 一式）
  残り課題: auth・new の完全 loader 化（auth 4 tpl 配置済み/後続）
- **M12** Soyokaze Web UI — **✅ 完了（2026-12-17）**: `GeneratorHub`（tables/dryRun/apply・選択適用）、`UiController`（/soyokaze）、`UiAccess`（二重条件で 403）。SoyokazeUiTest 5 件追加。
- **M14** 生成オプション拡張（`--i18n` / `--base-class=` / `--labels-from-comments=false` /
  `--no-relations` / `--no-date-filter`、軽量 `t()` / `I18N`） — **✅ 完了（2026-12-17）**:
  154 tests / 493 assertions、phpstan 0。`src/Base/I18N.php` + `src/Base/functions.php`
  （`autoload.files`）、ModelGenerator/CrudGenerator のオプション、CLI `flagOption`・
  GeneratorHub 伝播。テスト `GeneratorOptionsTest` 11 件。詳細は document/18 の M14 節。
- **M15** メッセージ i18n（ja/en: `t()`／カタログ。切替は設定ファイル＝`.env OIKAZE_LANG`、
  **アプリ名も切替対象** — `OIKAZE_APP_NAME` ＋ 言語別カタログ `app.name`） — **✅ 完了（2026-12-17）**:
  164 tests / 539 assertions、phpstan 0。`src/Base/I18N.php` + `src/Base/functions.php`、
  カタログ `src/Support/Messages/{ja,en}.php`、Validator 18 メッセージ・ErrorHandler・全 CLI・
  ジェネレータ出力をカタログ化、`--i18n` の CRUD ラベル/ボタン対応、new スケルトンの app 名/lang。
  テスト `I18nTest` 9 件。詳細は document/18 の M15 節。
- **M16** Ajax バリデーション（Yii2 `enableAjaxValidation` 相当 — runtime + 同梱 JS、
  生成 CRUD は既定で有効。独立・いつでも着手可） — **✅ 完了（2026-12-17）**:
  172 tests / 598 assertions、phpstan 0。`src/Web/AjaxValidation.php`・`Controller::validateAjax()`・
  `src/View/FormAjax.php`（vanilla JS）・`Html::firstError()` の `data-error` ノード・
  CRUD create/edit の自動対応（`data-oikaze-form`・script 行・早期分岐）、`Validator::onlyAttributes()` 修正。
  テスト `AjaxValidationTest` 7 件＋ CRUD E2E。詳細は document/18 の M16 節。
- 実装順序: M10 → M11 → M13 → M12。着手時に document/18 のタスクリストを消化する。

### M17: 静的テンプレート（public/*.php の簡易ページ） — **✅ 完了（2026-12-17）**: 196 tests / 818 assertions、phpstan 0。
- 設計書: **document/希望機能/静的テンプレート.md**
- 目的: コントローラクラスを書かずに `public/` 配下の素の PHP ファイルを URL から実行できる
  「静的テンプレート」機能を、既存ルーティングのフォールバックとして追加する。
  モデルクラス不要で、`$modelTemplate` 配列からクエリ・リレーション・並び順を組み立てる。
- 今回のスコープ:
  - ルーティング: `/customer` → `public/customer.php`（`.php` 付きも同一視、サブディレクトリ対応、
    `..`/realpath 外は 404）。通常の Controller / `UrlResolver`（`classMap`・`pathPrefixes`・REST）が
    解決できる場合はそちらを優先。フォールバックは `NotFoundException` 時のみ。`GET`/`HEAD` のみ許可。
  - 実行基盤: `StaticTemplateHandler`（`staticTemplates` 設定・`publicPath` 既定 `dirname(viewPath)/public`・
    出力バッファ・`$_GET`/`$_POST`/スーパーグローバル同期と復元・405）を `Application::dispatch()` に統合。
  - グローバル関数: `loadModelTemplate()` / `createModelObject(array $modelTemplate)`（`autoload.files` の薄いラッパー、
    本体は `Oikaze\Web\StaticTemplate\ModelTemplateRuntime`）。未呼び出し時は `StaticTemplateException`。
  - モデル定義: `tableName`・`key`（必須）、`query`（Yii2 QueryBuilder 条件。AND/OR/入れ子対応）、
    `relation`（hasMany 遅延ロード・複合キー・`query`・`orderBy`）、`offsetKey`（既定 `'offset'`）、
    `limit`（既定 25）。返却は `['count', 'offset', 'limit', 'model' => list<ModelRecord>]`。
  - **`orderBy`（静的）**: `['col' => 'ASC'|'DESC']` / 列リスト形式。識別子・方向を検証。
    `COUNT(*)` には適用しない。リレーションにも指定可。
  - **動的ソート**: `sortable`（許可カラムのホワイトリスト、空なら無効）＋ `sortKey`（既定 `'sort'`）。
    `?sort=name,-created_at` 形式（`,` 区切り・`-` 降順・`+` 昇順）。ホワイトリスト外は無視し、
    有効指定が無ければ静的 `orderBy` にフォールバック。動的ソート時は主キーを tie-breaker に自動追加。
    メインクエリのみ対象（v1）。
  - セキュリティ: パスの `realpath` 検証、識別子の正規表現検証＋引用、値は PDO バインド、
    `public/*.php` の直接アクセス防止（`templates/soyokaze/new/router.tpl` から `.php` を除外、
    本番サーバ設定の注意をドキュメント化）。
- 将来拡張（今回のスコープ外・設計のみ 13 章に記載）:
  - AJAX / POST による作成・更新（`writable` / `rules` / `timestamps`、`validateModelObject()` /
    `createModelObject()` / `updateModelObject()` 案、JSON 応答・PRG・CSRF 連携）
  - 複数テーブル JOIN、関連先のネストリレーション、バッチ先読み、`$modelObject['sort']` 返却、
    JSON 応答モード、`View` レイアウト連携、テンプレートキャッシュ。
- 完了条件:
  1. `public/customer.php` に `loadModelTemplate()` + `createModelObject($modelTemplate)` を書くと
     `/customer` で一覧が表示され、同名の Controller がある場合はそちらが優先される
  2. 静的 `orderBy` と `?sort=-created_at,id` の動的ソートが効き、`sortable` 外は無視され、
     主キー tie-breaker が自動追加される
  3. リレーション遅延ロード・`count`/`offset`/`limit`（既定 25）・`query` 条件が動作する
  4. `../` パストラバーサル・`.php` 直接アクセス・未呼び出しエラーが安全に処理される
  5. テスト全緑・PHPStan level 8 エラーゼロ
- 着手順序: M12 完了後いつでも着手可（M14〜M16 と独立）。完了時にこの節へ実績を追記する。

- **✅ 実績**: `src/Web/StaticTemplate/`（`StaticTemplateHandler` / `ModelTemplateRuntime` /
  `ModelRecord` / `StaticTemplateException` / `functions.php`）、`Application` の `staticTemplates`
  設定と `dispatch()` フォールバック、`ActiveRecord::hasDb()`、`Container::hasDefinition()`、
  `router.tpl` の `.php` パススルー除外、グローバル関数 `loadModelTemplate()` / `createModelObject()`
  （composer `autoload.files`）。固定ソート・動的ソート（ホワイトリスト・tie-breaker・複合主キー）・
  リレーション遅延ロード（複合キー・query・orderBy）・パストラバーサル対策・スーパーグローバル同期復元・
  出力バッファ復元を実装。テスト `tests/Unit/StaticTemplateTest.php` 20 件。
  デモ・テストアプリ **`example/static-template/`**（顧客一覧・注文一覧・素の PHP テンプレート・Controller 優先デモ + `README.md`）を追加し、
  機能テスト `tests/Functional/StaticTemplateDemoAppTest.php` 4 件で実テンプレートを検証。
  `16-getting-started.md` に使い方案内を追加。詳細は document/希望機能/静的テンプレート.md。

---

## Phase 2: Yii2 ギャップ解消（M18〜M31）— **document/19-yii-gap-plan.md**

Yii2 ギャップ分析の **優先度「高」「中」の全項目**（＋明示要望の Eager Loading）を対象とする。
詳細設計・API・タスク・受け入れ条件は **document/19-yii-gap-plan.md** を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M18** | Eager Loading / リレーション拡張（`with` / `joinWith` / `hasOne` / `via` / `asArray` / `batch` / `each` / `indexBy`、CRUD N+1 解消） — **最優先** | ✅ 完了（2026-12-17）: 203 tests / 911 assertions |
| **M19** | キャッシュ層（PSR-6 / PSR-16、File/Array/Db/APCu Cache、Query キャッシュ） | ✅ 完了（2026-12-17）: 219 tests / 1107 assertions |
| **M20** | RBAC / 認可（`AuthManager`、`DbAuthManager`、`User::can()`、`AccessControl`、Soyokaze UI 保護） | ✅ 完了（2026-12-19）: 262 tests / 1372 assertions |
| **M21** | URL 生成・UrlRule（`UrlResolver` 拡張 / `UrlRule` / `createUrl` / `Url::to` / suffix / `?r=`） | ✅ 完了（2026-12-19）: 237 tests / 1201 assertions |
| **M22** | Behaviors / PSR-14 EventDispatcher（`Behavior`、`EventDispatcher`、AR Behaviors） | ✅ 完了（2026-12-19）: 248 tests / 1270 assertions |
| **M23** | Flash メッセージ・Request/Upload/Cookie 補助 | ✅ 完了（2026-12-19）: 271 tests / 1478 assertions |
| **M24** | Widget / View 拡張（`ActiveForm`、`DetailView`、`ListView`、`Breadcrumbs`、`LinkPager`、`Pjax`、フラグメントキャッシュ） | ✅ 完了（2026-12-19）: 281 tests / 1566 assertions |
| **M25** | Modules（モジュール分割・ルーティング・レイアウト） | ✅ 完了（2026-12-19）: 297 tests / 1656 assertions |
| **M25+** | Soyokaze モジュール雛形生成（`ModuleGenerator`・`new --module`・`soyokaze module`） | ✅ 完了（2026-12-19）: 313 tests / 1776 assertions |
| **M26** | 追加 Validators（url/ip/date/file/image/exist/filter/in/captcha、`when`） | ✅ 完了（2026-12-20）: 336 tests / 1849 assertions |
| **M27** | DB ドライバ・Schema・Migration 操作・AR 補助（PostgreSQL、FK/カラム操作、`soyokaze migration`、楽観ロック） | ✅ 完了（2026-12-20）: 357 tests / 1937 assertions |
| **M28** | Logger 複数ターゲット・Console 補助・Queue ドライバ抽象化・Scheduler | ✅ 完了（2026-12-20）: 396 tests / 2083 assertions |
| **M29** | REST 補助（Serializer・版管理）・RateLimiter・CORS・ETag・セキュリティヘッダ | ✅ 完了（2026-12-20）: 411 tests / 2155 assertions |
| **M30** | 認証付帯機能（Mailer・パスワードリセット・メール確認・TOTP 2FA） | ✅ 完了（2026-12-20）: 421 tests / 2243 assertions |
| **M31** | i18n 高度化（Formatter・複数形・生成物の i18n 完了） | ✅ 完了（2026-12-20）: 436 tests / 2302 assertions |

- 推奨着手順: **M18 → M19 → M21 → M22 → M20 → M23 → M24 → M25 → M25+ → M26 → M27 → M28 → M29 → M30 → M31**
  （M27 / M28 は並行着手可）。
- 品質基準: 各マイルストーン完了時に「全テスト緑 ＋ PHPStan level 8 エラーゼロ」を維持。
- 完了時はこの表の状態を「✅ 完了（日付・テスト数）」へ更新し、`document/19-yii-gap-plan.md` のタスクをチェックする。
- **M18 実績**: `src/Db/RelationLoader.php`、`ActiveQuery`（`with`/`joinWith`/`asArray`/`viaTable`/`batch`/`each`/`indexBy`）、
  `ActiveRecord`（先読み関連アクセス・`hasOne`・関係ヘルパー）、`Query::indexBy`、`Connection` クエリ計測、
  `ModelGenerator` の belongsTo を `hasOne(): ActiveQuery` 形式に変更、`CrudGenerator` に `->with([...])` 生成。
  テスト `tests/Unit/EagerLoadingTest.php` 7 件＋既存回帰。詳細は document/19-yii-gap-plan.md の M18 節。

- **M19 実績**: `src/Cache/`（`Cache`・`CacheItem`・`CacheKey`・`InvalidArgumentException`・`ArrayCache`・`FileCache`・
  `DbCache`・`ApcuCache`・`SimpleCacheAdapter`）、`Query::cache()` / `ActiveQuery::count()` 伝播、
  `Connection::$cache` / `schemaCacheDuration`、`Schema` の永続キャッシュ、`Application` 既定 Cache 登録、
  `CacheFlushCommand` の `FileCache::flush()` 統合。テスト `tests/Unit/CacheTest.php` 16 件。
## リスクと対応
| リスク | 対応 |
|---|---|
| NeuronAI が PHP 8.2+ 固定 | 最小バージョンは 8.2 に固定（既に決定済み） |
| Tailwind CLI 依存が環境で揺れる | asset/build 失敗時はキャッシュ済みCSSで落着させる |
| ローカル PHP 8.1 で開発開始 | サーバ側 8.5 と差が付くので **必ず 8.2+ へあげる**（brew 等で） |
| RBAC 完全実装が重い | フラット（1階層）版のみで出荷し、N階層は backlog |
| Gii 完全再現は工数大 | ジェネレータ順に優先度を付けて M6 で絞る（Model/CRUD/API/Auth を先に） |

- **M21 実績**: `src/Web/UrlRule.php`、`UrlResolver` 拡張（`rules` / `enablePrettyUrl` / `suffix` / `parseRequest` /
  `resolveRequest` / `createUrl`）、`src/Web/Url.php`、`Controller::createUrl()` / `redirectTo()`、
  `Controller::runAction()` の名前付きルートパラメータ対応、`Application` の `resolveRequest()` / `Url::setResolver()`。
  テスト `tests/Unit/UrlRoutingTest.php` 18 件、`document/03-routing.md` 更新。
## タスク管理
- 各機能別文書の「実装タスク」チェックボックスを進行時に更新する。
- マイルストーン着手開始時点で、該当文書のタスクを issue 化（またはリスト化）する。

- **M22 実績**: `src/Base/Behavior.php`、`Component` の behavior 委譲（`attachBehavior` / `detachBehavior` / `ensureBehaviors` /
  `__call` / `as` 構文）、`src/Behaviors/{TimestampBehavior,SluggableBehavior,BlameableBehavior}.php`、
  `src/Events/EventDispatcher.php`（PSR-14）＋ `Event` 停止対応・アプリイベント（Request/Response/Exception/Auth）、
  `Application` のイベント発火、`Auth\User` の login/logout イベント。テスト `BehaviorsEventsTest` 11 件。
- **M20 実績**: `src/Auth/Rbac/{AuthManager,InMemoryAuthManager,DbAuthManager,RbacHelper}.php`、
  `User::can()/getRoles()/hasRole()`・AuthManager 自動注入、`src/Web/AccessControl.php`（PSR-15）、
  `UiAccess` の `can('soyokaze')` 連動、`bin/oikaze rbac/init`（テーブル作成）。
  テスト `tests/Unit/RbacAccessTest.php` 14 件。
- **M23 実績**: `FlashTrait`（`Session` / `ArraySession`、`SessionStoreInterface` 拡張、`SessionMiddleware::advanceFlashes()`）、
  `Controller::render()` の `$flash` 注入・`flash()`・`redirectWithFlash()`、`src/Web/Request.php`（`Request::current()` は
  Application `handle()` が設定/復元）、`src/Web/UploadedFile.php`（検証・保存）、`src/Web/Cookie.php` / `Cookies.php`。
  テスト `FlashRequestHelpersTest` 9 件。
- **M24 実績**: `Widget` 基底、`ActiveForm` / `ActiveField`、`DetailView` / `ListView` / `Breadcrumbs` / `Nav` /
  `LinkPager` / `Pjax`、`View` の `renderAjax` / `cache` / `beginCache`・`endCache` / `ViewEvent` / `theme`、
  `Controller::renderAjax`、CRUD create/edit ビューの ActiveForm 移行。テスト `WidgetViewTest` 10 件。
- **M25 実績**: `Oikaze\Base\Module`（`getModule` / `hasModule` / `getModules` / `addModule` / `createController` /
  `getViewPath` / `getLayout` / `init` / ネスト子モジュール）、`Application` の `modules` 設定・モジュール取得・
  `createModuleController`、`UrlResolver` のモジュール解決（ネスト・ルール route・REST・classMap 共存・
  `parseRequest` モジュール prefix）、`Controller` のモジュール `viewPath` / `layout` 適用と親 layout 継承。
  テスト `tests/Unit/ModuleTest.php` 16 件。
- **M25+ 実績**: `src/Soyokaze/ModuleGenerator.php`（Module クラス・DefaultController・ビュー・レイアウト生成、
  ネスト＋祖先スタブ、`configSnippet()`）、`templates/soyokaze/module/*.tpl`、`NewCommand --module` と
  `front-controller.tpl` の modules 設定埋め込み、`SoyokazeCommand module`（DB 不要の遅延接続）、
  ja/en i18n メッセージ。テスト `ModuleGeneratorTest` 12 件、`NewCommandTest` 4 件追加。
- **M26 実績**: `src/Validators/` に `UrlValidator` / `IpValidator` / `DateValidator`（＋`DatetimeValidator`・
  `TimeValidator` 派生）・`FileValidator`・`ImageValidator`（`getimagesize`、GD 不要）・`ExistValidator`・
  `FilterValidator`・`InValidator`・`CaptchaValidator` を追加、`src/Web/Captcha.php`（インライン SVG・GD 不要・
  セッション保存）新設。`Validator` 基底に `when` 共通オプションと `clientAttributes()`（HTML5 属性）、
  `ValidatableTrait::clientAttributes($attribute)`、`ActiveField` への自動適用。
  `FormModel::setAttribute` を public に変更（filter/trim 等の変更系バリデータから呼ぶため）。
  ja/en カタログ 20 メッセージ追加。テスト `ValidatorExtensionsTest` 23 件。
- **M27 実績**: `src/Db/PgsqlSchema.php`（information_schema/pg_catalog、型マップ・serial 判定）、
  `MySqlSchema` に FK・二次インデックス取得追加、`src/Db/StaleObjectException.php`、
  `SchemaBuilder` に add/dropForeignKey・rename/drop/alterColumn・rename/truncateTable
  （public `sql*` で SQL 検証可、SQLite はrenameColumn/dropColumn/renameTable/truncateTable 対応、
  alterColumn・FK は DbException で明示拒否）、`Migration` 基底ラッパー、
  `Connection` へ pgsql 選択と `tablePrefix`（`{{%table}}`）、`ActiveRecord` に updateAll /
  updateAllCounters / deleteAll / updateCounters / refresh / `optimisticLock()`（競合時
  `StaleObjectException`）、`Query::distinct()`、`soyokaze migration`（MigrationGenerator＋template）。
  テスト `SchemaOpsTest` 11・`ActiveRecordHelpersTest` 6・`MigrationGeneratorTest` 4 件
  ＋ Support 資産（inventories マイグレーション・Inventory モデル）。
- **M28 実績**: `src/Log/`（Logger マルチターゲット化・`TargetInterface`・`FileTarget` サイズ/日付
  ローテーション・`StreamTarget`・`DbTarget`）、`src/Console/`（`ask/confirm/choice/progress/table/info/warn/error`
  ＋ `ProgressBar`・`options()` メタデータ→`--help` 表示）、`src/Queue/`（`QueueDriverInterface`・
  `DatabaseQueueDriver`・`InMemoryQueueDriver`・`RedisQueueDriver`。Pusher/Worker はドライバ経由・
  Connection 互換維持）、`Oikaze\Queue\{CronExpression,Scheduler}`＋`schedule/run` コマンド
  （cron 5 フィールド・多重実行ロック）。テスト `LoggerTargetsTest` 10・`ConsoleHelpersTest` 11・
  `QueueDriversTest` 7（1 skip）/`SchedulerTest` 11 件。
- **M29 実績**: `src/Web/` に `Serializer`（forRequest/fields/exclude/expand/extraFields・
  baseResource で生成 Resource 併用）、`ApiVersion` ＋ `ApiVersionMiddleware`（Accept-Version →
  vnd.*+json → ?version、406）、`RateLimiterMiddleware`（固定ウィンドウ・X-RateLimit-*・429/
  Retry-After、M19 Cache 連携＋プロセス内フォールバック）、`CorsMiddleware`（プリフライト）、
  `SecurityHeadersMiddleware`、`ContentNegotiator`（＋`Controller::negotiate()`）、`HttpCache`
  （ETag/Last-Modified/304）を追加。`Controller::withPagingHeaders()`、api controller.tpl の
  Serializer/ページングヘッダ統合（既定応答は不変）。テスト `RestSecurityTest` 15 件。
- **M32 実績**（Phase 3 開始）: `src/Spa/`（`Spa` シェル描画＋boot JSON（XSS 安全な JSON_HEX_* 埋め込み・
  CSRF/ユーザー/flash/locale・CSP nonce・`shellView` カスタム）、`SpaFallbackMiddleware`（NotFound のみ
  フォールバック、apiPrefixes/ignorePaths/ignoreExtensions/Accept 判定）、`ManifestResolver`
  （oikaze/vite 形式・imports グラフ・不在は警告ログ）、`SpaRuntimeAsset`＋`assets/spa/oikaze-spa.js`
  （ESM＋グローバル、M33 で本格拡張）。Web Application `spa` 設定 → `$app->spa` ＋ ミドルウェア自動追加。
  テスト `SpaServerTest` 10 件。ドキュメント: `04-middleware-http.md`・`08-view-tailwind.md`・
  `16-getting-started.md` に SPA 節を追加。
- **M33 実績**: `assets/spa/oikaze-spa.js` 本格化 — History ルータ（`:param`/`*`/`basePath`・リンク横取り・
  ガード/リダイレクト・loader＋AbortController・render cleanup・`oikaze:route:*` イベント）,
  `createApiClient`（boot CSRF 自動付与・JSON/FormData・`ApiError` タイムアウト/フック）,
  `createStore` / `serializeForm` / `submitForm` / `boot()` / `mount()`。ESM＋`window.OikazeSpa` 両対応・
  eval/new Function 不在（CSP 安全・テストで担保）。Node でも動く lazy ガード＋テストシーム
  （`_goWithHistory`/`_handlePopstate(history)`）で `tests/js/spa-runtime.test.mjs` 16 件
  （PHPUnit `SpaRuntimeTest` 5 件が Node 不在時に skip するランナーラッパを含む）。
  ドキュメント: `08-view-tailwind.md` にランタイム API と React/Vue 共存例を追加。
- **M34 実績**（Phase 3 完了）: `src/Soyokaze/SpaGenerator.php`＋`templates/soyokaze/spa/` 10 テンプレート
  （vanilla preset: カスタムシェル/`OikazeSpaPages` レジストリ方式の ES モジュール/Health REST API/バンドル/Tailwind 入口。
  vite preset: package.json・vite.config.js・manifestFormat: vite スニペット）。`new --spa`（`--spa=vite`・
  `--module` 併用・不正 preset exit 2）と `soyokaze spa` サブコマンド（設定スニペット出力・DB 不要）。
  `Spa` 基盤に `bundles` 設定（vanilla 配信）、ランタイムに render 自動マウント＋`route.wire` フック。
  デモ `example/spa/`（一覧/ディープリンク/CSRF 保護付き POST/`/api` 404 透過）＋
  `SpaDemoAppTest` 8 件・`SpaGeneratorTest` 8 件。テスト計 467 件/2457 assertions＋Node --test 16 件。
- **M30 実績**: `src/Mail/`（`Message`・`MailerInterface`・`LogMailer`・`PhpMailer`＋Application 既定配線・
  ja/en メールカタログ）、`src/Auth/PasswordResetService.php`（ハッシュ保存トークン・単回使用・期限）と
  `EmailVerificationService.php`（`email_verified_at` 自動付与）、`src/Auth/Totp.php`（RFC 6238、
  テストベクタ検証済み）＋`src/Web/TwoFactorMiddleware.php`（セッションベースの検証ステップ）。
  `soyokaze auth` に `--with-password-reset/--with-email-verification/--with-two-factor`。
  テスト `AuthFlowsTest` 10 件＋Support 資産（VerificationUser モデル・7 番目のマイグレーション）。
- **M31 実績**: `src/Base/Formatter.php`（ロケール別日付/数値/通貨/パーセント/真偽/サイズ整形、
  intl 有無の両経路テスト済み）、`I18N::plural()`（ja は常に singular）＋ `I18N::$sources`
  追加メッセージソース、`FormGenerator`／`AuthGenerator` の `--i18n`（auth の view/controller 文言を
  トークン化）、ja/en カタログ `form.*`/`auth.*`。テスト `FormatterI18nTest` 15 件。
  **→ Phase 2（M18〜M31, Yii2 ギャップ解消）ここに完了。**

---

## Phase 3: SPA 支援（M32〜M34）— **document/20-spa-plan.md**

Yii2 にはない Oikaze 独自機能として、SPA のホスト（サーバー側）・クライアントランタイム・
Soyokaze 雛形生成を追加する。詳細設計・API・受け入れ条件は **document/20-spa-plan.md** を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M32** | SPA サーバー基盤（`Spa`、`SpaFallbackMiddleware`、シェル/起動データ、マニフェスト解決、`spa` 設定） | ✅ 完了（2026-12-20）: 446 tests / 2358 assertions |
| **M33** | SPA クライアントランタイム / アセット（`oikaze-spa.js`、`SpaRuntimeAsset`、ルーター・API クライアント・ローダ、CSP 対応） | ✅ 完了（2026-12-20）: 451 tests / 2380 assertions ＋ Node --test 16 件 |
| **M34** | Soyokaze SPA 生成 + デモ（`SpaGenerator`、`new --spa`、`soyokaze spa`、`example/spa/`） | ✅ 完了（2026-12-20）: 467 tests / 2457 assertions ＋ Node --test 16 件 |

- 推奨着手順（Phase 3）: **M32 → M33 → M34**。
  M26〜M31 と独立して着手可能だが、本番向け API 体験を揃えるには M29 完了後の着手が望ましい。
- 品質基準: 各マイルストーン完了時に「全テスト緑 ＋ PHPStan level 8 エラーゼロ」を維持。
- 完了時はこの表の状態を「✅ 完了（日付・テスト数）」へ更新し、
  `document/20-spa-plan.md` のタスクをチェックする。

---

## Phase 4: Composer 配布・リリース（M35〜M36）— **document/22-release-plan.md**

完成後に `oikaze/oikaze` を Packagist / Composer で配布するためのパッケージ整備・CI・リリース運用計画。
詳細は **document/22-release-plan.md** を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M35** | Composer パッケージ整備・CI（`composer.json`、`LICENSE`、`.gitattributes`、bin proxy、CI matrix、archive/fresh install 検証） | ✅ 完了（2026-12-20）: 521 tests / 2763 assertions、archive 内容検査・fresh install 起動確認済み |
| **M36** | リリース運用・v1.0 配布（SemVer、CHANGELOG、GitHub Release、Packagist 登録、プレリリース、サポート/セキュリティ運用） | ✅ 完了（2026-12-20）: Packagist `oikaze/oikaze` 公開・`v1.0.0` Release（stable, auto-update 確認）・alpha.1/alpha.2 プレリリース・CHANGELOG/UPGRADING/SECURITY/CONTRIBUTING・Dependabot+audit・main 保護（PR+CI 必須）・521 tests 全緑 |

- 推奨着手順（Phase 4）: **M35 → M36**。
  M35 は Phase 2 / Phase 3 と並行して先行着手可能。M36 は M26〜M34 の全機能完了後に実施する。
- 品質基準: リリースタグで CI（PHP 8.2〜8.5、prefer-lowest、PHPUnit、PHPStan level 8、archive / fresh install）を全通過。
- 完了時はこの表の状態を「✅ 完了（日付・テスト数）」へ更新し、
  `document/22-release-plan.md` のタスクをチェックする。

---

## Phase 5: DX / 実運用アセット(M40〜M47)— **document/23-dx-plan.md**

Phase 1〜3 完了後の開発者体験・実運用機能。Phase 4(Composer 配布 M35/M36)は保留中のため
本 Phase を先行する。詳細は **document/23-dx-plan.md** を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M40** | CLI DX(`route/list`、`migrate:fresh`、`db/seed`、`soyokaze seed/job/middleware/command`) | ✅ 完了（2026-12-20）: 472 tests / 2504 assertions |
| **M41** | テスト支援(`Testing\TestCase` WebTestCase、`actingAs`、`assertDatabaseHas`、Mailer/Queue Fake) | ✅ 完了（2026-12-20）: 477 tests / 2538 assertions |
| **M42** | Debug Toolbar(debug 時 SQL/route/メモリ注入) | ✅ 完了（2026-12-20）: 482 tests / 2556 assertions |
| **M43** | SoftDeletes trait(`deleted_at` スコープ・restore・`--soft-deletes` 生成) | ✅ 完了（2026-12-20）: 487 tests / 2589 assertions |
| **M44** | メンテナンスモード(`down`/`up`、503 ミドルウェア) | ✅ 完了（2026-12-20）: 492 tests / 2613 assertions |
| **M45** | Notifier(mail/database チャンネル、キュー送信) | ✅ 完了（2026-12-20）: 498 tests / 2637 assertions |
| **M46** | FileStorage(`Storage` 抽象化、`storage/` 公式化) | ✅ 完了（2026-12-20）: 498 tests / 2637 assertions |
| **M47** | UI(Swagger UI 標準出荷、Soyokaze Web UI diff プレビュー) | ✅ 完了（2026-12-20）: 509 tests / 2701 assertions |

- 推奨着手順: **M40 → M41 → M42 → M43 → M44 → M45 → M46 → M47**(M43/M44 はどの位置にも挿入可)。
- 品質基準: 各マイルストーン完了時に「全テスト緑 + PHPStan level 8 エラーゼロ」を維持。
- 完了時はこの表の状態を「✅ 完了(日付・テスト数)」へ更新し、`document/23-dx-plan.md` のタスクをチェックする。

---

## Phase 6: マニュアル整備 — **HTML 出力版**(M48〜M50)— **document/24-manuals-plan.md**

フレームワーク利用者向けマニュアル 3 冊(スタートアップガイド・利用ガイド・クラスリスト)を
**`guide/` 配下に HTML として出力**する。ソースは `guide/src/` の Markdown、
**`bin/oikaze doc/build-guide`**(内製 MD→HTML ビルド)と `doc/class-list`(リフレクション→HTML直出力)で生成し、
生成物は git コミット(`file://`/`php -S` で閲覧可、再ビルド差分ゼロ)。document/ は設計書のまま分離。

| ID | テーマ | 状態 |
|---|---|---|
| **M48** | HTML ビルド基盤(`doc/build-guide`)+ スタートアップガイド執筆 | ✅ 完了（2026-12-20）: 514 tests / 2731 assertions |
| **M49** | 利用ガイド執筆(`guide/src/user-guide/` 18 章) | ✅ 完了（2026-12-20）: 19 ページ生成・未解決リンク 0 |
| **M50** | クラスリスト(`doc/class-list` リフレクション→HTML) | ✅ 完了（2026-12-20）: 522 tests / 2766 assertions |

- 推奨着手順: **M48 → M50 → M49**(ビルド基盤→クラスリスト→利用ガイドの順で API を引けつつ執筆)。
- 完了時はこの表の状態を「✅ 完了(日付)」へ更新する。

---

## Phase 6 完了後の追加計画

### LowCode(M56〜M61)— **保留中(実装しない・2026-12-21 決定)**

台帳上、M56〜M61 は LowCode 用の欠番として確保。実装再開の判断があるまで本表への記載は行わない。

### GridView セル編集モーダル（M62〜M63）— **document/27-grid-edit-plan.md**

GridView カラム `editOnGrid => true` で、セルクリック → 列に準じた自動フォーム
(checkbox/radio/text/…)付きモーダル → 保存/キャンセル → 一覧更新を実装する。
詳細設計・テスト計画・受け入れ条件は `document/27-grid-edit-plan.md` を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M62** | GridView editOnGrid ランタイム(GridView 改修・GridEditTrait・GridEditAsset + grid-edit.js モーダル・テスト) | ✅ 完了（2026-12-23）: 600 tests / 2977 assertions ＋ Node --test 13 件・PHPStan 0。副次修正: `Command::rewriteNamedParams` がコロン付きキー(`:id`)を黙って無視するバグ修正・`SqliteSchema` の isAutoIncrement 判定が CREATE文全体の正規表現で全列に漏れていたバグ修正(旧 `:t` バインド漏れが隠していた) |
| **M63** | 生成テンプレート追記 + ドキュメント整備(guide/README/CHANGELOG/UPGRADING/生成物再ビルド) | ✅ 完了（2026-12-23）: 602 tests / 2986 assertions ＋ Node --test 13 件・PHPStan 0。controller.tpl に `GridEditTrait`+`actionUpdate`+editJs 同梱、許可属性は `gridEditAttributesFromColumns(columns())` で導出(util 者拡張は columns() への 1 行追記のみ)・生成物テスト追加・guide 03 章に新節/README/CHANGELOG(Added+Fixed)/UPGRADING/`DocClassDescriptions` 更新、`doc/build-guide --strict`+`doc/class-list` 再ビルド(19 ページ/27 名前空間) |

- 推奨着手順: **M62 → M63**。品質基準は既存と同一(全テスト緑 + PHPStan level 8 ゼロ)。
- 完了時はこの表の状態を「✅ 完了(日付・テスト数)」へ更新し、`document/27-grid-edit-plan.md` のタスクも更新する。
- **→ M62/M63 完了(2026-12-23)**。GridView と DB 層(`Command` バインド・SQLite autoincrement)の副次バグ修正も含む。
- 追加対応(2026-12-23): GridView カラムに Yii2 DataColumn 相当の `'content' => fn($model) => HTML`
  (セル HTML 全体の raw 上書き・value/attribute/format より優先)を実装。テスト 4 件追加
  (**606 tests / 2995 assertions**・PHPStan 0)、guide/17 号書/CHANGELOG 更新+ビルド再生成。
  実機バグ修正: モーダルのスタイルをランタイム注入 CSS 化(`@tailwindcss/browser` CDN が
  JS 追加ノードのクラスをコンパイルしないため)。さらに実機検証で判明・修正:
  **AssetManager の Tailwind キャッシュキーが entry ハッシュのみで sourceDirs 変更が
  反映されない**(bundle ハッシュに sourceDirs を含める修正)・**GridView の削除
  `<form>` がフィルタ GET form 内にネストして HTML 不正**(削除ボタンを
  `form="grid-delete-{id}"` 属性参照 + テーブル直後の hidden form 群に変更)。
  example は AppAsset sourceDirs に `src/View` 追加 + CSS 再ビルド済み。
  更に実機検証(フィルタ select)で判明・修正: **select 選択肢の value/ラベル入れ替え**
  (`array_merge` の数値キー再採番 — 配列和 `+` 前置へ。`['1' => はい, '0' => いいえ]`
  が 0=はい と表示されていた)と**生成 SearchModel の空文字が数値列で 0 キャストされ、
  「--(全件)」送信でも 0 条件が適用される**(SearchModel テンプレートに
  `setAttribute` の空文字スキップ override を追加)。実機で はい/いいえ・-- の
  検索と選択状態が正しくなることを確認(2026-12-23)。
  追加対応(2026-12-23): GridView の列見出し/モーダルタイトルをモデルの
  `attributeLabels()` から解決(label > FilterModel/先頭 item の getAttributeLabel >
  attribute 名。生成モデルのラベルは DB コメント由来)。テスト 3 件追加
  (**615 tests / 3019 assertions**・PHPStan 0)、guide/17 号書/CHANGELOG 更新+ビルド再生成。
  ドキュメント監査(2026-12-23): `doc/class-list` が trait の protected メソッドを掲載
  (「public メンバーなし」になっていた `GridEditTrait` の 3 メソッドが参照可能に)、
  guide 03 章にモーダル配信(editJs)/保存前フックの追記、13 章に生成 CRUD 同梱の明記。

---

## Yii2 ヘルパー（M64〜M69）— **document/28-helpers-plan.md**

`Oikaze\Helpers\` 名前空間に Yii2 相当のヘルパークラス群を実装する。
詳細設計・テスト計画・受け入れ条件は `document/28-helpers-plan.md` を参照。

| ID | テーマ | 状態 |
|---|---|---|
| **M64** | ArrayHelper + Json | ✅ 完了（2026-12-23）: 31 tests 新規(ArrayHelper 22/Json 9)・計 646 tests / 3102 assertions・PHPStan 0 |
| **M65** | StringHelper + VarDumper | ✅ 完了（2026-12-23）: 15 tests 追加・計 661 tests / 3166 assertions・PHPStan 0 |
| **M66** | Html(Tailwind クラスプリセット含む) | ✅ 完了（2026-12-23）: 22 tests 追加(active* 系/プリセット/エラー表示含む)・計 683 tests / 3234 assertions・PHPStan 0。**拡張(2026-12-23)**: 生成 CRUD 一式・example ビューを Helpers\Html 移行・`Html::csrfField()` 追加・`Html::button()` の type 強制を撤去(HTML 既定=submit)。ラベル置換の式/本文使い分け修正。最終 706 tests / 3322 assertions(全ヘルパー完了後の Docker 実機検証込み) |
| **M67** | FileHelper + Ip | ✅ 完了（2026-12-23）: 10 tests 追加・計 693 tests / 3280 assertions・PHPStan 0 |
| **M68** | Markdown + HtmlPurifier(composer 依存同梱) | ✅ 完了（2026-12-23）: 6 tests 追加・`cebe/markdown ^1.2` + `ezyang/htmlpurifier ^4.18` を require に同梱・計 699 tests / 3294 assertions・PHPStan 0 |
| **M69** | Console + FormatConverter | ✅ 完了（2026-12-23）: 7 tests 追加・最終 706 tests / 3321 assertions・PHPStan 0。guide 18 章(ヘルパー)追加・DocClassDescriptions 76 エントリ追記・`doc/build-guide --strict`(20 ページ)+`doc/class-list`(28 名前空間)再ビルド |
| **M70** | Url ヘルパー(`Helpers\Url`: to/toRoute委譲 + current/base/home/isRelative) | ✅ 完了(2026-12-23) : 9 tests 追加・計 715 tests / 3343 assertions・PHPStan 0(M66 拡張+ Docker 実機検証込み) |。**拡張(2026-12-23)**: 生成 CRUD/auth/form テンプレートと example の URL 構築を Helpers\Url に移行(生成コード側のパス ハードコードを解消)
| **M71** | ドットパス属性(GridView リレーション列 `'category.name'`) | ✅ 完了(2026-12-23): `ActiveRecord::getAttributeValue()` がリレーション連鎖(2 段以上)に対応・GridView は `attribute`/`value`(文字列パス)で表示・列見出しは連鎖先モデルの `attributeLabels()` から解決(`getAttributePathLabel()`)・ドットパス列は検索/グリッド編集の対象外・Soyokaze 生成 CRUD の FK 列を `'value' => 'category.name'` 形式に変更(旧 `'relation'` 構文も維持)。テスト 12 件追加(DotPathAttributeTest)・計 **728 tests / 3382 assertions**・PHPStan 0・Docker 実機検証(example /messages のカテゴリ列)。guide 03/13 章・CHANGELOG 更新 |

- 推奨着手順: **M64 → M65 → M66 → M67 → M68 → M69**。品質基準は既存と同一(全テスト緑 + PHPStan level 8 ゼロ)。
- 完了時はこの表の状態を「✅ 完了(日付・テスト数)」へ更新し、`document/28-helpers-plan.md` のタスクも更新する。

## セキュリティ強化（M72〜M79）— **document/29-security-plan.md**

基準状態: v1.2.0(728 tests / 3382 assertions・PHPStan 0)。着手はユーザーの指示による。

| ID | テーマ | 状態 |
|---|---|---|
| **M72** | `Security` コンポーネント(AES-256-GCM/HMAC/pbkdf2/hkdf/password_hash + `key:generate` + `APP_KEY` 管理) | 📝 計画(未着手) |
| **M73** | 署名付き URL(`Web\Url::signed()` + `ValidateSignatureMiddleware`) | 📝 計画(未着手) |
| **M74** | API トークン管理(PersonalAccessToken・sha256 保存・期限・abilities) | 📝 計画(未着手) |
| **M75** | ログインスロットリング・セキュリティイベント(LoginThrottler・AuthEvent 拡張・`auth:unlock`) | 📝 計画(未着手) |
| **M76** | 監査ログ(AuditLog・AuditableBehavior・ハッシュチェーン) | 📝 計画(未着手) |
| **M77** | セキュリティ通知(SecurityNotifier・新規デバイス検知・既定 off) | 📝 計画(未着手) |
| **M78** | CSP nonce・ヘッダ強化(nonce モード・Permissions-Policy 等) | 📝 計画(未着手) |
| **M79** | 2FA・パスワード強化(リカバリーコード・ロール別強制・HIBP 任意) | 📝 計画(未着手) |

- 推奨着手順: **M72 → M73 → M74 → M75 → M76 → M77 → M78 → M79**。品質基準は既存と同一。
- 完了時はこの表と `document/29-security-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## `new` 雛形の充実（M80）— **document/30-skeleton-enhancements-plan.md**

基準状態: v1.2.0(728 tests / 3382 assertions・PHPStan 0)。create-project パッケージ化(PR #16)は 2026-12-24 ロールバック済み、当面は `new` 生成物を充実させる。

| ID | テーマ | 状態 |
|---|---|---|
| **M80** | README/.gitignore/docker-compose.yml 生成 + `.env` 充実(mail・cookie secret 例) | ✅ 完了(2026-12-24): templates/soyokaze/new に readme/gitignore/docker-compose tpl 追加・NewCommand 生成物 3 件追加 + env 充実。テスト拡充(NewCommandTest)。実生成確認(/tmp)+ guide スタートアップ・CHANGELOG 更新。計 **728 tests / 3409 assertions**・PHPStan 0・`doc/build-guide --strict` 差分 0 |

- 品質基準は既存と同一。完了時はこの表と `document/30-skeleton-enhancements-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze Web UI 配線 + ドキュメント（M81）— **document/31-soyokaze-ui-wiring-plan.md**

基準状態: v1.3.0(728 tests / 3409 assertions・PHPStan 0)。

| ID | テーマ | 状態 |
|---|---|---|
| **M81** | `new` 雛形に Soyokaze Web UI 配線(classMap + UiAccess + Connection)/README・guide 13 章に説明新設。**実装中に判明**: UiAccess が無効時に全リクエストを 403 にする問題 → パススコープ化(`/soyokaze` 配下のみ・pretty URL/`?r=` 両形式)で修正 | ✅ 完了(2026-12-26 PR #19): 730 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/31-soyokaze-ui-wiring-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。
## `new` 雛形: docker compose 改訂 + vendor パス修正（M82）— **document/32-skeleton-compose-plan.md**

基準状態: v1.3.0(729 tests / 3422 assertions・PHPStan 0)。ユーザー報告: compose 起動で `/app/../vendor` がルートを指して Fatal error・MariaDB データがコンテナ内に閉じ込められる。

| ID | テーマ | 状態 |
|---|---|---|
| **M82** | `vendorRequirePath()`/`patchComposerJson()` 修正(アプリ==プロジェクトルート対応)+ compose 改訂(MariaDB 既定・`./db/data` 等にホスト永続化・pdo_mysql Dockerfile 同梱) | ✅ 完了(2026-12-26 PR #20): 730 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/32-skeleton-compose-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## `new` 雛形: composer サブディレクトリ配置の vendor マウント（M83）— **document/33-skeleton-subdir-vendor-plan.md**

基準状態: main(M81/M82 マージ後・730 tests / PHPStan 0)。ユーザー報告: `vendor/bin/oikaze new myapp` → `cd myapp` → `docker compose up` で `require(/app/../vendor/autoload.php)` が Fatal error。

| ID | テーマ | 状態 |
|---|---|---|
| **M83** | `new` 雛形の compose に composer ルート vendor のコンテナマウント(`../vendor:/vendor` + `../vendor:/app/vendor`)を自動注入(subdir 配置のみ・ルート配置は不変)+ **生成前相対パス指定の vendor パス正規化**(`realpath()` 失敗時の `'.././vendor'` 汚染を `normalizeDir()` で解消) | ✅ 完了(2026-12-26): 732 tests / 3450 assertions・PHPStan 0・実検証(/tmp 生成 → php -l + docker compose config)・guide 再ビルド差分 0 |

- 品質基準は既存と同一。完了時はこの表と `document/33-skeleton-subdir-vendor-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## `new` 雛形: composer サブディレクトリ配置のコンテナ修正 + public/.htaccess（M84）— **document/34-skeleton-container-clean-urls-plan.md**

基準状態: v1.4.0(732 tests / 3450 assertions・PHPStan 0)。ユーザー報告: リリース済み雛形の `docker compose up` で `http://localhost:8080/` が 404 + クリーン URL 用 `.htaccess` を要望。

| ID | テーマ | 状態 |
|---|---|---|
| **M84** | compose を composer ルート全体の `/app` ミラーマウント + `working_dir: /app/<アプリ>`へ変更(M83 の vendor 単体マウント廃止・autoload 相対 PSR-4 成立化)・CLI は `../vendor/bin/oikaze`・`container_name` 廃止 + `public/.htaccess`(Apache クリーン URL)追加 | ✅ 完了(2026-12-26): 732 tests / 3463 assertions・PHPStan 0・実機 E2E(v1.4.0 vendor で `/`=200・`/site/index`=200・`/site/info` JSON・未知 404・コンテナ内 CLI 検証)・guide 再ビルド差分 0 |

- 品質基準は既存と同一。完了時はこの表と `document/34-skeleton-container-clean-urls-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## `new` 雛形: MariaDB ホスト公開既定化 + ポートの .env 変数化（M85）— **document/35-skeleton-db-host-port-plan.md**

基準状態: v1.4.1(732 tests / 3463 assertions・PHPStan 0)。ユーザー報告: 生成 compose ではホスト(DBeaver)から MariaDB に接続できない(3306 公開がコメント化 + yaml 直すだけでは反映されない二重のつまずき)。

| ID | テーマ | 状態 |
|---|---|---|
| **M85** | MariaDB を `localhost:3306` に既定公開 + web/Mailpit/SMTP のホストポートを `${VAR:-既定}` で `.env` 変数化(衝突時は yaml 編集不要) | ✅ 完了(2026-12-26): 732 tests / 3472 assertions・PHPStan 0・実機 E2E(.env で 4 ポート変更→接続確認/既定値 config 確認) |

- 品質基準は既存と同一。完了時はこの表と `document/35-skeleton-db-host-port-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze Web UI 有効化手順 + rbac/grant + UI テンプレート修正（M86）— **document/36-soyokaze-ui-readme-rbac-plan.md**

基準状態: v1.4.1(M85 スタック)。ユーザー報告: README の Web UI 有効化手順がたどれない(RBAC 付与方法が無い) + 実機で `/soyokaze/form/*` が 500(`Html` import 欠落)。

| ID | テーマ | 状態 |
|---|---|---|
| **M86** | `templates/soyokaze/ui` form/preview の `Html` import 修正(v1.4.1 の 500)+ `rbac/grant` コマンド新設(ロール/権限自動作成)+ 雛形 front controller へ AuthManager 既定配線 + README/guide 13 章の有効化手順書き直し | ✅ 完了(2026-12-26): 735 tests / 3484 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/36-soyokaze-ui-readme-rbac-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## マイグレーション CLI の個別操作(migrate/create・--up=N・--history)（M87）— **document/37-migrate-cli-plan.md**

基準状態: v1.4.1(M85/M86 スタック)。ユーザー報告: マイグレーションの個別作成/個別 up が CLI に無い。

| ID | テーマ | 状態 |
|---|---|---|
| **M87** | `migrate/create --name=`・`migrate --up=N`・`migrate --history`・`migrate <バージョン>`・`--down-to=<V>`(Migrator に upTo/downTo 追加)+ マイグレーション専用ドキュメント(guide 19 章)新設 | ✅ 完了(2026-12-26): 740 tests / 3519 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/37-migrate-cli-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze Web UI の Tailwind 再デザイン（M88）— **document/38-soyokaze-ui-redesign-plan.md**

基準状態: main(M85〜M87 スタック)。ユーザー報告: `/soyokaze` の見た目がしょぼい(根本原因: テンプレートがシェル無しフラグメントで Tailwind CDN 未読込)。

| ID | テーマ | 状態 |
|---|---|---|
| **M88** | UI 3 テンプレート(一覧/フォーム/プレビュー)を完全シェル + Tailwind v4 browser にし、製図用紙ブループリント風に刷新(crop mark・mono ラベル・staggered reveal・差分着色・選択数カウンタ) | ✅ 完了(2026-12-26): 740 tests / 3519 assertions・PHPStan 0・Playwright スクリーンショットで実見検証 |

- 品質基準は既存と同一。完了時はこの表と `document/38-soyokaze-ui-redesign-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze UI フォームの introspection（M89）— **document/39-ui-form-introspection-plan.md**

基準状態: main(M85〜M88 スタック)。ユーザー提案: table を DB のセレクトボックス・out を自動判定。

| ID | テーマ | 状態 |
|---|---|---|
| **M89** | `table` フィールドを DB テーブル一覧のセレクトボックスに(introspection・未配線時はフォールバック)+ `out` を controllerNamespace/viewPath から自動判定 | ✅ 完了(2026-12-26): 741 tests / 3524 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/39-ui-form-introspection-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## マイグレーション Column API の Yii2 相当完成（M90）— **document/40-column-yii2-api-plan.md**

基準状態: v1.4.2。ユーザー報告: `->comment('宛先')` が存在せず失敗。Soyokaze のラベル自動化(labelsFromComments)の前提になるため必須。

| ID | テーマ | 状態 |
|---|---|---|
| **M90** | Column に `comment/unsigned/null/append/after` + 型ビルダー(smallInteger/double/money/binary/timestamp/char/int 別名)・comment の DDL 展開(MY inline/PG 別文/SQLite 無視)+ `addColumn`(単数)/`dropIndex` ファサード | ✅ 完了(2026-12-26): 743 tests / 3538 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/40-column-yii2-api-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze UI の事前チェック + モデル明示指定（M91）— **document/41-soyokaze-preflight-model-plan.md**

基準状態: v1.4.3。ユーザー報告: model 生成で `Template not found` 500(`Searched: .`)+ モデル未生成の crud が 500 で分かりづらい + crud でモデル名を指定したい。

| ID | テーマ | 状態 |
|---|---|---|
| **M91** | `TemplateLoader` 強化(未指定 = default 解決で `Searched: .` 事故根絶)+ preview/apply 失敗を 400+コマンドヒントに + crud フォームに model フィールド(短名解決)+ セレクトから管理テーブル除外 | ✅ 完了(2026-12-26): 746 tests / 3545 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/41-soyokaze-preflight-model-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze UI: apply の結果ページ（M92）— **document/42-soyokaze-apply-result-plan.md**

基準状態: v1.4.4。ユーザー報告: ブラウザで apply 後に生 JSON が表示される。

| ID | テーマ | 状態 |
|---|---|---|
| **M92** | `Accept: text/html` の apply は結果ページ(適用済みファイル一覧 + dump-autoload 案内 + 再生成導線)/ JSON クライアントは従来 JSON | ✅ 完了(2026-12-26): 747 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/42-soyokaze-apply-result-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## Soyokaze UI: model 生成のクラス名指定（M93）— **document/43-model-class-override-plan.md**

基準状態: v1.4.4。ユーザー報告: モデル作成時にクラス名を指定できるようになっていない(M91 は crud 参照のみ)。

| ID | テーマ | 状態 |
|---|---|---|
| **M93** | model フォームに Model class フィールド(短名オーバーライド・空欄は命名規約)を追加(`ModelGenerator::generate($table, $classOverride)` + `resolveClassName`・不正名は 400+ヒント) | 📝 計画(実装中) |

- 品質基準は既存と同一。完了時はこの表と `document/43-model-class-override-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## crud 等のモデル解決で dump-autoload なしでも require フォールバック（M94）— **document/44-crud-autoload-fallback-plan.md**

基準状態: v1.4.4。ユーザー報告: 存在するクラス名を crud で指定しても not loadable(生成直後は autoload 未反映のため)。

| ID | テーマ | 状態 |
|---|---|---|
| **M94** | `requireModelFile()`: model-namespace 慣用所在にファイルが在れば直接 require して解決(UI/CLI 共通) | ✅ 完了(2026-12-26): 751 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/44-crud-autoload-fallback-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## crud: コントローラー名(URL)指定 + モデル namespace 推定修正（M95）— **document/45-crud-url-and-namespace-plan.md**

基準状態: v1.4.5。ユーザー報告: ①実在クラスが not loadable(短名解決が namespace を App 固定で接続)② crud の URL(コントローラー名)を指定したい。

| ID | テーマ | 状態 |
|---|---|---|
| **M95** | namespace 推定共有化(短名・規約両経路を out/namespace から正しく解決)+ crud の Controller name(URL)フィールド(CLI --controller も) | ✅ 完了(2026-12-26): 753 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/45-crud-url-and-namespace-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## crud URL のサブディレクトリ + pluralize 冪等化（M96）— **document/46-subdir-url-crud-plan.md**

基準状態: v1.4.6。ユーザー報告: `PostsesController` 事故 + `admin/posts` 風サブディレクトリ URL 未対応。

| ID | テーマ | 状態 |
|---|---|---|
| **M96** | `UrlResolver` のネスト コントローラー解決(`/admin/messages`)+ crud のサブディレクトリ出力(namespace/ファイル/view/ROUTE)+ `Inflector::pluralize` 冪等化 | ✅ 完了(2026-12-26): 754 tests / 3571 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/46-subdir-url-crud-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## crud のコントローラー名は入力をそのまま（M97）— **document/47-controller-name-as-is-plan.md**

基準状態: v1.4.6(M96 スタック)。ユーザー指摘: 明示指定の plural 化は不必要。

| ID | テーマ | 状態 |
|---|---|---|
| **M97** | 明示コントローラー名は入力をそのまま(`post` → `PostController` + `/post`)/空欄時のみ従来の plural 化 | 📝 計画(実装中) |

- 品質基準は既存と同一。完了時はこの表と `document/47-controller-name-as-is-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## 生成 out 既定の相対化（M98）— **document/48-out-relative-default-plan.md**

基準状態: v1.4.7。ユーザー報告: admin/posts 生成物が `/admin/posts` で 404(実体は myapp/myapp 二重配置)。

| ID | テーマ | 状態 |
|---|---|---|
| **M98** | `defaultOut()` を CWD 相対(`.` / 相対パス)に修正 + hub へ app 構成引き渡し | ✅ 完了(2026-12-26): 755 tests / 3573 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/48-out-relative-default-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## out='.' 時の namespace 推定（M99）— **document/49-out-dot-namespace-plan.md**

基準状態: v1.4.8。ユーザー報告: crud の出力で `".\models\PostsModel" is not loadable`(400)。

| ID | テーマ | 状態 |
|---|---|---|
| **M99** | appNamespace 推定の out='.' 対応共有化 + UiController::hub が autowire(構成なし)GeneratorHub を置換して構成を渡す | ✅ 完了(2026-12-26): 756 tests / 3576 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/49-out-dot-namespace-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## ActiveRecord 共有接続の自動配線（M100）— **document/50-ar-setdb-wiring-plan.md**

基準状態: v1.4.9。ユーザー報告: crud 生成物の表示が setDb 500。

| ID | テーマ | 状態 |
|---|---|---|
| **M100** | `Connection` コンポーネント登録済みの `Application` 構築時に `ActiveRecord::setDb` 自動配線(Yii2 db 相当) | ✅ 完了(2026-12-26): 757 tests / 3578 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/50-ar-setdb-wiring-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## 生成 crud の main レイアウト + パンくず + タイトル（M101）— **document/51-crud-layout-breadcrumbs-plan.md**

基準状態: v1.4.10。ユーザー報告: 生成 crud が example 相当の Tailwind/レイアウト出力になっていない + Yii(Gii) 風のタイトル・パンくず・レイアウト切替を望む。

| ID | テーマ | 状態 |
|---|---|---|
| **M101** | `Controller::$breadcrumbs` + 生成 crud コントローラーの layout/main 明示 + パンくず+タイトル + 雛形 main layout 刷新 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/51-crud-layout-breadcrumbs-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## パンくずラベルキー統一 + head() 二重 title 解消（M102）— **document/52-label-key-and-head-fix.md**

基準状態: v1.4.11(M101 スタック)。ユーザー報告: タイトルが生キー `crud.list`・`<title>` 二重。

| ID | テーマ | 状態 |
|---|---|---|
| **M102** | setTitle/パンくずラベルを登録済み `crud.index` へ統一 + `head()` を title 単一ソース化 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/52-label-key-and-head-fix.md` を「✅ 完了(日付・テスト数)」へ更新する。

## 雛形アプリのデザイン刷新（M103）— **document/53-blueprint-app-design-plan.md**

基準状態: v1.4.11(M102 スタック)。ユーザー報告: layout/main と soyokaze 生成物がデザイン性に欠ける。

| ID | テーマ | 状態 |
|---|---|---|
| **M103** | layouts/main.php をブループリント風に刷新(CDN + Fonts + グリッド + ヘッダ Nav + パンくずパス + flash)+ crud index/view/create/edit のページヘッダ/パネル | ✅ 完了(2026-12-26): 758 tests / PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/53-blueprint-app-design-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## 生成 crud の %SINGULAR% 未引用バグ（M104）— **document/54-quote-singular-plan.md**

基準状態: v1.4.13。ユーザー報告: /admin/posts/view/1 で「Undefined constant ... Post」500。

| ID | テーマ | 状態 |
|---|---|---|
| **M104** | `%SINGULAR%` を var_export(文字列リテラル)展開に修正 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/54-quote-singular-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## 生成アプリの実機 E2E + CLI モデル解決の UI 同等化（M105）— **document/55-skeleton-e2e-plan.md**

基準状態: v1.4.13。ユーザー指摘: 発見的品質として生成物を実機検証してからリリースするのが必要。

| ID | テーマ | 状態 |
|---|---|---|
| **M105** | `tools/skeleton-e2e.sh`(実機 E2E・現行ツリーの生成〜実 URL 疎通を自動化)+ CLI crud のモデル解決/`--controller` を UI 同等化 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0・実機 E2E ALL-PASS |

- 品質基準は既存と同一 + E2E ALL-PASS。完了時はこの表と `document/55-skeleton-e2e-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## クラスリファレンスの Markdown 版（M106）— **document/61-class-reference-md-plan.md**

基準状態: v1.4.14。ユーザー提案: 公式サイト→GitHub の参照リンクは .md 版が読みやすい。

| ID | テーマ | 状態 |
|---|---|---|
| **M106** | `doc/class-list` に Markdown 版出力(index + namespace 毎)+ 公式サイトリンクを .md へ | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/61-class-reference-md-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## クラス単位の詳細 .md(M107）— **document/62-class-detail-md-plan.md**

基準状態: main。ユーザー報告: リファレンス .md は namespace 概要のみで、クラス単位の詳細が無い。

| ID | テーマ | 状態 |
|---|---|---|
| **M107** | `class-reference/<Namespace>/<Class>.md`(定数/プロパティ/メソッド表)生成 + 3 階層構成・**590 リンク broken 0** | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

- 品質基準は既存と同一。完了時はこの表と `document/62-class-detail-md-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。

## ユーザー管理 Web UI 追加パッケージ（M108〜M111）— **document/63-user-admin-plan.md**

基準状態: main。ユーザー提案・2026-12-27 方針確定: ユーザー管理(+拡張)を Web UI で行えるようにする。
**標準機能ではなく追加ライブラリ**(`composer require` で導入)とする。

| ID | テーマ | 状態 |
|---|---|---|
| **M108** | ユーザー管理 UI(一覧/作成/編集/削除/パスワード強制設定/セッション失効) | ⏸ 未着手 |
| **M109** | RBAC 管理 UI(`DbAuthManager` のロール/パーミッション/割当 CRUD) | ⏸ 未着手 |
| **M110** | 拡張ポイント(カスタムフィールド/2FA リセット・再送/監査ログ) | ⏸ 未着手 |
| **M111** | 切り出し(subtree split・Packagist 公開・コア `suggest` 追記) | ⏸ 未着手 |

- `packages/user-admin/`(monorepo 開発・subtree split で配布)。保護は既定ハード(AccessControl+can)。
- 実装着手はユーザーの指示時のみ(M108 から順に)。品質基準は既存と同一。
- 完了時はこの表と `document/63-user-admin-plan.md` を「✅ 完了(日付・テスト数)」へ更新する。
