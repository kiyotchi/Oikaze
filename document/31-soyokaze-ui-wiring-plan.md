# Soyokaze Web UI の雛形配線 + ドキュメント(M81)

作成日: 2026-12-24 / 承認: 2026-12-24(ユーザー指示「着手してください」)
基準状態: v1.3.0(728 tests / 3409 assertions・PHPStan level 8 ゼロ)

## 1. 背景

ユーザー指摘(2026-12-24): Soyokaze(Gii 相当)の **Web アクセス方法の説明が無い**。

確認結果:

- guide 13 章には「`bin/oikaze serve` 後 `/soyokaze`」の 1 行のみ
- **有効化条件**が未文書化(`Oikaze\Soyokaze\UiAccess` は `OIKAZE_ENABLE_UI=true` かつ
  `OIKAZE_DEBUG=true` の両方で有効・どちらか欠けで 403。RBAC 設定時は `soyokaze`
  パーミッション必須・既定 403 が原設計)
- **配線方法**(`UrlResolver` の `classMap` + `UiAccess` ミドルウェア)が未文書化で、
  M80 生成 README にも言及なし

## 2. スコープ

1. **雛形配線込みにする**:`front-controller.tpl` に
   - `classMap`(`'soyokaze' => Oikaze\Soyokaze\UiController::class`)。※ `UrlResolver`
     の components 定義は全体上書きのため `controllerNamespace` も同時に設定
   - `Oikaze\Soyokaze\UiAccess` ミドルウェア(既定 403 → 利用者は `.env` 追記だけで有効化)
   - `Connection` コンポーネント(`OIKAZE_DB_DSN`/`OIKAZE_DB_USER`/`OIKAZE_DB_PASS`
     から構築・SQLite 既定)。UiController は Container の `Connection` を要求するため、
     無配線のままだと Web UI が 500 になるのを防ぐ
2. **README テンプレート**: 「Soyokaze Web UI」節(有効化・URL・preview/apply の流れ・
   本番での無効化注意)
3. **guide 13 章**: 「Web UI(/soyokaze)」節を新設(有効化条件・既存アプリへの配線例・画面フロー表)
4. **env.tpl** に `OIKAKE_ENABLE_UI` へのコメント例を追加(既定 false)

### 挙動の不変性

配線追加のみで、`UiAccess.enabled()` は env+debug の両立を要求するため **既定の 403 は
変わらない**。既存の生成雛形・example アプリに影響なし。

## 3. テスト

- `NewCommandTest`: 生成 `index.php` が `UiAccess`・`classMap 'soyokaze'`・
  `controllerNamespace`・`Connection` 配線を含むこと。`.env` に `OIKAZE_ENABLE_UI`。
  README に Web UI 節。既存の index.php lint はそのまま有効

## 4. ドキュメント

- guide 13 章新節 + 生成 README → `doc/build-guide --strict`(20 ページ)再ビルド
- CHANGELOG `[Unreleased]` 追記

## タスク(M81)

| ID | 内容 | 状態 |
|---|---|---|
| **M81** | Soyokaze Web UI の雛形配線 + README/guide 13 章の説明 | ✅ 完了(2026-12-26 PR #19) |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
