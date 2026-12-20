# Upgrading Guide

`oikaze/oikaze` のバージョン間の移行手順を記録します（破壊的変更時に追記）。

## 0.x → 1.0（初回リリース）

- PHP 8.2 以上が必須（推奨 8.5）
- `composer require oikaze/oikaze:^1.0`
- アプリ側は `bin/oikaze new <App>` による生成と、`vendor/bin/oikaze` での CLI 実行が標準です
