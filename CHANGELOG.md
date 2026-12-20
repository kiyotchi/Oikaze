# Changelog

All notable changes to the `oikaze/oikaze` package will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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

[Unreleased]: https://github.com/kiyotchi/Oikaze/compare/0.0.0...HEAD
