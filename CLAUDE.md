# Oikaze
このプロジェクトはPHPフレームワークを自作するプロジェクトです。
Yii2の機能性をそのまま実装したい方針。

- MVC
- URLからコントローラーを自動推測
- BootstrapではなくTailwindベース
- Giiに相当する機能を作成（名前を Soyokaze）
- AIとの連携を考えて NeuronAIライブラリを同梱したい
- DBセッションでの認証構造もいれたい
- APIを作る機能をGiiに相当する機能の中に組み込みたい
- Laravelのようなmiddleware機能を実装したい
- なるべくPSRにそった形
- コマンドラインの実装についてもPSF標準にしたい
- CLI実行用のworkerを実装しておきたい

---

# 実装方針（全体）

詳細な機能別設計は `document/` 配下の各 md ファイルを参照。
**一覧と実装状況は `document/INDEX.md`**。実装順序は `document/15-roadmap.md`。

## 技術選定

- **PHP**: 最小バージョン 8.2、メイン開発ターゲットは 8.5。全ファイル `declare(strict_types=1)`。
- **パッケージ**: `oikaze/oikaze` 単一パッケージ（`src/` 内をサブディレクトリで機能分割）。分離したくなったら composer packages へ切り出せる構成。
- **PSR 準拠**（「なるべくPSRに沿った形」の具体化）:
  - PSR-4: オートロード（`Oikaze\` → `src/`）
  - PSR-3: Logger
  - PSR-6/16: Cache（6を標準、16は簡易アダプタ）
  - PSR-7 + PSR-17: HTTP メッセージ（Nyholm PSR-7 を採用）
  - PSR-11: DI Container
  - PSR-14: EventDispatcher
  - PSR-15: Middleware ＋ Request Handler
- **CLI**: FIG/Symfony流の Console 実装は自前で構築（Symfony Console は参考にするが依存にしない）。
- **CSS**: Tailwind CSS v4 ベース。Bootstrap 相当の部品は持たず、View に Tailwind のクラスプリセットを出せる程度に留める。
- **View**: 標準は自前 PHP テンプレート。**Blade（illuminate/view）は任意エンジン**としてオプトイン（suggest）。
- **Mail**: **Symfony Mailer を require 同梱**（`src/Mail/SymfonyMailer.php`。単一 DSN 文字列で設定・lazy Transport・フェイルオーバーは DSN 構文 `failover(dsn1 dsn2)` で記述）。mime/event-dispatcher は PHP 8.2 制約のため **7.x に明示固定**。
- **AI**: NeuronAI（`neuron-core/neuron-ai`）を require 同梱。

## 方針・思想

- 挙動と命名は Yii2 を踏襲する（Component/Module/ActiveRecord/UrlManager/AssetBundle 等）。
- ただし内部実装は DI コンテナ（PSR-11）経由で統一し、Service Locator を最小限に抑える。
- Middleware は Laravel 風の簡便さで書ける PSR-15 として提供する（`Oikaze\` 独自基底クラス＋PSR-15直接実装の両方を許容）。

# 現在の実装状態（エージェント向け現状マップ）

**2026-12-23 時点**。マイルストーン M1〜M55 + M62〜M63(GridView 編集モーダル) + M64〜M69(Yii2 ヘルパー群 `Oikaze\Helpers\`) 完了:

- **570 tests / 2884 assertions 全緑**（別途 Node `--test` 16 件）・**PHPStan level 8 エラーゼロ**
- Packagist `oikaze/oikaze` **v1.0.0 公開済み**(2026-12-20)
- 保留中: **LowCode**(Phase 7 相当・M56〜M61 提案)は**計画のまま保持**し実装しない(2026-12-21 決定)
- 計画済み・未着手: **セキュリティ強化 M72〜M79**(`document/29-security-plan.md`、2026-12-24 承認)。
  実装着手はユーザーの指示時のみ。着手時は M72(Security コンポーネント)から順に実施

ヘルパー群の設計は `document/28-helpers-plan.md`、利用方法は guide 利用ガイド 18 章を参照。

新規実装の品質ゲート・手順は下記「開発ルール」、設計書の所在は `document/INDEX.md` を参照。

## よく使うコマンド

| 目的 | コマンド |
|---|---|
| 全テスト | `composer test`(PHPUnit) |
| 静的解析 | `composer analyse`(PHPStan level 8) |
| CI 相当 | `composer ci`(test+analyse) |
| CLI 本体 | `bin/oikaze list`(serve/migrate/queue/schedule/soyokaze/doc 等の一覧) |
| マニュアル再ビルド | `bin/oikaze doc/build-guide --strict`(未解決リンク 0 を強制) |
| クラスリファレンス再ビルド | `bin/oikaze doc/class-list`(リフレクション→HTML) |
| Docker 開発環境 | `Oikaze-docker/`(PHP 8.5・MariaDB・Mailpit) |

- `guide/` 配下の HTML は `guide/src/` の Markdown からの**生成物だがコミットされている**(再ビルド差分ゼロ)。
- Docker 環境での migrate は **`--path=migrations` 指定が必須**(`bin/oikaze migrate --path=migrations`)。

## src/ 実配置(PSR-4: `Oikaze\` → `src/`)

| ディレクトリ | 内容 |
|---|---|
| `Base/` | `Component`・`Module`・`FormModel`・`Inflector`・`Formatter`・i18n・例外群 |
| `Helpers/` | Yii2 相当ヘルパー群(ArrayHelper/Html/Json/StringHelper/FileHelper/Ip/Markdown/HtmlPurifier/Console 等・M64〜M69) |
| `Di/` | PSR-11 コンテナ(`Container`) |
| `Events/` | PSR-14 `EventDispatcher`・イベントクラス群 |
| `Web/` | `Application`・`Controller`・ルーティング・PSR-15 ミドルウェア群(AccessControl/CORS/RateLimiter/Captcha/ContentNegotiator/メンテナンス/Debug Toolbar 等)・Session |
| `Db/` | `Connection`・`Query`/`ActiveQuery`/`ActiveRecord`・Schema(MySQL/PostgreSQL)・`Migrator`/`Migration`・SoftDeletes |
| `Cache/` | PSR-6/16(File/Array/Db/APCu) |
| `Log/` | PSR-3 Logger(File/Db/Stream ターゲット) |
| `Auth/` | `User`・`Identity`・RBAC(`Auth/Rbac`)・パスワードリセット・メール確認・TOTP |
| `Mail/` | `MailerInterface` + `SymfonyMailer`(本番用)・`PhpMailer`・`LogMailer` |
| `Queue/` | `Worker`・`Scheduler`(cron 式)・Database/Redis/InMemory ドライバ |
| `Notification/` | `Notifier`(mail/database チャンネル・キュー送信) |
| `Storage/` | `Storage` 抽象化 + `LocalFilesystemAdapter` |
| `Assets/` | AssetBundle/AssetManager(Tailwind 前提) |
| `Validators/` | Yii2 相当のバリデータ群 |
| `View/` | GridView・ActiveForm・DetailView・ListView・Pjax・Breadcrumbs・`Blade/`(任意エンジン) |
| `Behaviors/` | Timestamp/Blameable/Sluggable |
| `Data/` | Pagination・Sort・ModelSearchFilter |
| `Console/` | CLI `Application`・Command 群(migrate/queue/soyokaze/doc/maintenance/db など) |
| `Soyokaze/` | コードジェネレータ群(CRUD/Model/Form/Controller/Auth/API/Module)・Web UI・diff プレビュー |
| `Spa/` | SPA サーバー基盤(`Spa`・`SpaFallbackMiddleware`・`oikaze-spa.js`) |
| `Ai/` | NeuronAI 統合(`AiComponent`・`NeuronDriver`・`DbQueryTool`) |
| `Support/` | `Env`(.env)・`GuideBuilder`・`Messages` |
| `Testing/` | `Testing\TestCase`(WebTestCase・`actingAs`・`assertDatabaseHas`)・`FakeMailer`・`FakeQueue` |

アプリの実装例は `example/`(デモアプリ)。Soyokaze テンプレートは `templates/`。

## テスト

- `tests/Unit/`(単体)・`tests/Functional/`(アプリ結合・デモアプリ起動含む)・`tests/js/`(Node `--test` で SPA ランタイム)。
- `tests/controllers|views|migrations` はテスト用ダブル、`tests/Support/` はテストヘルパ群。
- テスト用 DB は **`sqlite::memory:`**。ヘルパは `src/Testing/TestCase.php`。
- CI は PHP 8.2〜8.5 matrix(`.github/workflows/ci.yml`)。

## 開発ルール(新規実装の品質ゲート)

1. 全ファイル冒頭に `declare(strict_types=1);`
2. 完了条件: **全テスト緑 + PHPStan level 8 エラーゼロ**(`composer ci`)
3. 機能はマイルストーン番号(M##)で管理。着手前は `document/15-roadmap.md` と該当プラン文書を確認・作成
4. 完了時はロードマップ表へ「✅ 完了(日付・テスト数)」を記録し、プラン文書の該当箇所もチェック
5. 利用者ドキュメント(`guide/src/` Markdown)・`CHANGELOG.md`・`UPGRADING.md` も更新し、`doc/build-guide --strict`・`doc/class-list` を再ビルドして**生成物もコミット**
6. 生成クラスの説明は `src/Soyokaze/DocClassDescriptions.php` にも追記(クラスリファレンスの説明文)

## Git 運用

- `main` は保護(PR + CI 必須)。作業は `feat/*` ブランチ → `gh` で PR → **マージはユーザーが行う**。
- Git リモート名は `github`(`origin` ではない)。
- マージ後に本ワークスペースへ `git pull` して同期する。

## ドキュメントの地図

- `document/INDEX.md` — 設計書一覧と実装状況(**まず読む場所**)
- `document/15-roadmap.md` — マイルストーン台帳(M1〜M55 完了記録)
- `guide/` — 利用者向け HTML マニュアル(スタートアップ・利用ガイド 19 ページ・クラスリファレンス)。ソースは `guide/src/`
- `UPGRADING.md` / `CHANGELOG.md` / `SECURITY.md` / `CONTRIBUTING.md`
- `example/` — 動作デモアプリ(実装の見本)
- `self-document/` — 公式サイト用の静的 HTML
