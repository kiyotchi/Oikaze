# Soyokaze Web UI の Tailwind 再デザイン(M88)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手:「見た目がしょぼい」)
基準状態: main(M85/M86/M87 スタック)

## 1. 背景(ユーザー報告 2026-12-26)

- Soyokaze Web UI(`/soyokaze`)がしょぼい。
- **根本原因**: `templates/soyokaze/ui/*.tpl` は `<html>` シェル無しのフラグメントとして
  `asText(text/html)` で返されており、**Tailwind CDN 自体が読み込まれていなかった**。
  (クラスは並べてあるがスタイルが一切効かない)
- テストはフラグメントの URL しか見ておらず、描画は検証対象外だった。

## 2. 対応

### 3 テンプレートを完全ドキュメント化 + 刷新

`index.tpl`・`form.tpl`・`preview.tpl` を **`<!doctype html>` 完全シェル**にし
(`@tailwindcss/browser@4` + Google Fonts を head に持つ)、デザインを統一刷新:

| 要素 | 設計 |
|---|---|
| 方向性 | **製図用紙 / ブループリント**: 温パラ(青みインク)+ 方眼グリッド背景 + crop mark(角かど) |
| フォント | 'Fraunces'(ロゴ・見出し italic) + 'IBM Plex Mono'(ラベル・パス・ボタン) + 'Zen Kaku Gothic New'(本文) |
| トークン | `--ink:#232946` / `--paper:#F7F5EF` / `--card:#FDFCF9` / `--ver:#E24E1B`(アクセント) |
| 動き | CSS のみ: カードの staggered reveal(1 枚ずつ遅延)、ホバーでアクセントバーが左から走る、CTA は ink→vermilion |
| preview | ファイルカード(hover 浮き)・ステータスピル(new/overwrite/unchanged)+ 差分 pre の +/- 着色 + 選択数カウンタ(6 行 JS) |
| モバイル | 単一カラム・折り返し・16px グリッド。フォーム操作ボタンは wrap |

- 既存機能・URL・パラメータ・CSRF・`unchanged` の disabled などは不変
  (テスト: SoyokazeUiTest 6 件パス)
- 描画は Playwright スクリーンショットで実見検証(index/form/preview)
- ※ フラグメントのまま利用している場合との互換性は `@generated safe to regenerate` の
  前提の下変更。既存テストで期待文字列に影響なし

## タスク(M88)

| ID | 内容 | 状態 |
|---|---|---|
| **M88** | Soyokaze UI 3 テンプレートのシェル化 + Tailwind v4 によるデザイン刷新 | ✅ 完了(2026-12-26): 740 tests / 3519 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ + スクリーンショット実見検証。
