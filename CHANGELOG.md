# Changelog

All notable changes to the `oikaze/oikaze` package will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0-alpha.2] — 2026-12-20

### Fixed
- `ApcuCache` が CLI（apc.enable_cli=0）環境で silent 失敗していた問題
  （コンストラクタが明示エラーを投げ、テストは skip 判定へ）
- CI の dist archive 検査が zip 実ファイル名を glob で扱えていなかった問題

## [1.0.0-alpha.1] — 2026-12-20

### Added
- MVC アーキテクチャ（URL → コントローラ自動推測、View、Layout、Widget）
- PSR 準拠基盤（PSR-7/11/14/15 等、Nyholm PSR-7）
- Middleware パイプライン（Laravel 風の簡便さを持つ PSR-15）
- Db（Connection / QueryBuilder / ActiveRecord / Migration / Migrator）
- Validators（必須検証群、条件付き rule、SoftDeletes 対応）
- 認証・認可（DB Session、RBAC、メール確認、TOTP 2FA、password reset）
- Mailer（log / php mail）と Notifier（mail / database チャンネル）
- CLI コンソール（PSR 標準流）と Queue + Worker（signal 対応）
- Soyokaze: コードジェネレータ（Gii 相当、CRUD/API/SPA/seed/job/middleware/command ほか）
- AI 連携（NeuronAI 統合 AiComponent、echo driver、DbQueryTool）
- SPA サーバ基盤（manifest resolver、SPA クライアント runtime `assets/spa/oikaze-spa.js`）
- Debug Toolbar（debug 時の SQL / route / メモリ計測）
- Maintenance mode、FileStorage、Swagger UI 標準出荷、route/list、migrate:fresh、db/seed
- i18n（Formatter、複数形、locale 対応生成器出力）
- 開発環境（`Oikaze-docker/`: PHP 8.5 + Apache + MariaDB + Mailpit 一式）
- Composer 開発環境整備（bin proxy、CI: PHP 8.2–8.5 matrix / prefer-lowest /
  archive・fresh install 検証、Dependabot、`composer audit` 常設）

### Fixed
- `Connection::transaction()` が MySQL/MariaDB の DDL 暗黙コミットで
  「There is no active transaction」となる問題（inTransaction ガード追加）
- PHP 8.5 非推奨の `DateTimeInterface::RFC7231` 使用（`HttpCache` をリテラル形式へ置換）
- `oikaze new` 生成ビュー `views/site/index.php` が `?>` 未閉鎖で parse error になる問題
- `oikaze new` 生成 `.env` に PHP タグが混入する問題（dotenv コメント形式へ）

[Unreleased]: https://github.com/kiyotchi/Oikaze/compare/v1.0.0-alpha.2...HEAD
[1.0.0-alpha.2]: https://github.com/kiyotchi/Oikaze/releases/tag/v1.0.0-alpha.2
[1.0.0-alpha.1]: https://github.com/kiyotchi/Oikaze/releases/tag/v1.0.0-alpha.1
