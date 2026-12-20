# Contributing to Oikaze

貢献ありがとうございます。Oikaze は Yii2 の挙動・命名を踏襲しつつ、
内部は PSR 群(7/11/14/15 等)と DI コンテナで統一したフレームワークです。

## 開発環境

- **PHP 8.2+**（開発ターゲット: 8.5）・Composer 2
- 依存導入: `composer install`
- 全体確認: `composer ci`（PHPUnit + PHPStan level 8）

Docker を使う場合は `Oikaze-docker/docker-compose.yml` で
PHP 8.5 + Apache + MariaDB + Mailpit が起動できます（README を参照）。

## 品質基準（PR 作成前に必ず確認）

1. **全テスト緑**: `composer test`（PHPUnit 521 tests）
2. **静的解析**: `composer analyse`（PHPStan level 8・エラーゼロ）
3. Composer 変更時は `composer validate --strict` が警告ゼロ
4. `bin/`・`src/`・テンプレート変更で `oikaze new` 生成物が壊れないこと
   （壊した場合は該当生成テンプレートの確認を PR 記載）

## コーディング規約

- 全ファイル先頭に `declare(strict_types=1);`
- PSR-12 に準拠（`.editorconfig` を参照）
- コンソール / ジェネレータは `Oikaze\Console\Command` として実装し、
  I18N 経由のメッセージ出力（`I18N::translate('cli', ...)`）を維持
- 公開 API の破壊的変更は避け、必要な場合は issue で合意形成
- 命名は Yii2 互換の概念名称を尊重（Component / Module / ActiveRecord 等）

## テストの書き方

- `tests/Unit/` 以下に PHPUnit 11 形式で追加
- Web / ミドルウェア系は `Oikaze\Testing\TestCase`（WebTestCase）の
  `actingAs` / `assertDatabaseHas` / Mailer・Queue Fake を利用
- SPA ランタイムは `tests/js/*.test.mjs`（`node --test`）

## リポジトリ運用

- `main` は CI 必須（validate / PHP matrix / prefer-lowest / JS / archive check / audit）。
  `main` への直接 push より PR 経由を推奨
- マシンリリース手順: `document/22-release-plan.md` と `CHANGELOG.md` を参照
- 脆弱性の報告は **Security Advisories**（[SECURITY.md](SECURITY.md)）から非公開で
