# Oikaze

Yii2 型の設計思想を引き継いだ PHP フレームワーク（開発中）。
PSR 標準・Tailwind CSS v4・Laravel 風 middleware・NeuronAI 連携・CLI ワーカーを備えます。

```php
// 最小のアプリ
$app = new Oikaze\Web\Application(
    controllerNamespace: 'Example\\controllers',
    config: ['viewPath' => __DIR__ . '/views'],
);
$app->run();
```

## 実装状況(Phase 1〜5 完了)

| 領域 | 内容 |
|---|---|
| コア | PSR-11 DI / Component / Behaviors / PSR-14 イベント / Logger(PSR-3)+マルチターゲット |
| Web | PSR-7/17 ルーティング(自動推測・UrlRule・モジュール)・PSR-15 middleware(CSRF/CORS/RateLimit/セキュリティヘッダ/メンテナンス/2FA) |
| View | PHP テンプレート+layout・Widget(GridView(セル編集モーダル editOnGrid)/ListView/ActiveForm/DetailView…)・Tailwind v4・Pjax・フラグメントキャッシュ・Blade(オプション: illuminate/view) |
| DB | PDO・QueryBuilder・ActiveRecord(+SoftDeletes/楽観ロック/Eager Loading)・MySQL/SQLite/PostgreSQL Schema・Migration |
| 認証 | DB/file セッション・User・RBAC・TOTP 2FA・Mailer/Notifier(Symfony Mailer 同梱: DSN 設定で SMTP/SES 他) |
| REST | Serializer・ApiVersion・RateLimiter・ETag・OpenAPI 3.1(`Accept: text/html` で Swagger UI) |
| Storage | `Storage` 抽象化(local)+`storage/public` 公開ミドルウェア |
| CLI | `bin/oikaze`(serve/migrate/queue/scheduler/soyokaze/rbac/schedule/doc…) |
| Queue | DB キュー(ドライバ抽象化: Database/InMemory/Redis)・Worker・Scheduler(cron) |
| Soyokaze | Model/CRUD/REST API/Auth/Module/SPA/seed/job/middleware/command ジェネレータ・Web UI(diff プレビュー) |
| SPA | サーバー基盤(シェル/フォールバック)+依存なし ES ランタイム |
| AI | NeuronAI ドライバ・SSE チャット・ChatWidget |
| DX | DebugToolbar・Testing\TestCase+Fake・route/list・migrate:fresh・db/seed・メンテナンスモード |

## ガイド(HTML)

- **[guide/index.html](guide/index.html)** — ガイド入り口(スタートアップガイド・利用ガイド)
- 再ビルド: `bin/oikaze doc/build-guide`

## インストール

```bash
composer require oikaze/oikaze:^1.0
vendor/bin/oikaze new myapp        # アプリスケルトン生成 + composer.json へ PSR-4 登録
composer dump-autoload
cd myapp
php -S localhost:8080 router.php
```

要件: **PHP 8.2+**（推奨 8.5）、ext-pdo。`suggest` は intl / apcu / pcntl+sockets / illuminate/view(Blade テンプレート利用時)。Symfony Mailer(`symfony/mailer`)はコア依存として同梱(DSN 設定で SMTP/Sendmail/SES 等へ切替、既定は LogMailer)。

## サポートポリシー

| バージョン | バグ修正 | セキュリティ修正 |
|---|---|---|
| 最新 MINOR (1.x) | ✅ | ✅ |
| 直前 MINOR | ✅ | ✅ |
| 旧 MAJOR (0.x) | ❌ | ❌ |

- セキュリティ報告: [SECURITY.md](SECURITY.md)（GitHub Security Advisories・非公開報告）
- 開発依存・Actions の更新は Dependabot で weekly 提案、CI で `composer audit` を常設

## 開発者向けドキュメント

- [document/16-getting-started.md](document/16-getting-started.md) — 開発者手引き Yii2 対応表付き
- [document/15-roadmap.md](document/15-roadmap.md) — マイルストーン実績

## 開発

```bash
# ローカルの既定 PHP が 8.1 の場合は 8.4 系バイナリを明示して composer を実行
PHP=/opt/homebrew/opt/php@8.4/bin/php
$PHP /opt/homebrew/bin/composer install
$PHP /opt/homebrew/bin/composer test     # phpunit
$PHP /opt/homebrew/bin/composer analyse  # phpstan (level 8)
$PHP /opt/homebrew/bin/composer ci       # both
```

- テスト: 521 tests / 2763 assertions ＋ Node --test 16 件(全緑・Redis 1 件環境未導入 skip)
- 静的解析: **PHPStan level 8 エラーゼロ**
- CI: `.github/workflows/ci.yml`（PHP 8.2〜8.5 matrix）

## 設計書

実装方針の全体像は [CLAUDE.md](CLAUDE.md)、機能別詳細は [document/](document/) 配下、
進行状況は [document/15-roadmap.md](document/15-roadmap.md) を参照。

## ライセンス

MIT — [LICENSE](LICENSE)
