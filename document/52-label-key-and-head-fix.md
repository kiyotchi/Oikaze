# パンくず/タイトルのラベルキー統一 + head() の二重 title 解消(M102)

作成日: 2026-12-26 / ユーザー報告: M101 適用後、ページタイトルが生キー `crud.list` と
表示・`<title>` が二重。

## 1. 原因

- コントローラーの setTitle/パンくずに **未登録キー `crud.list`** を labelExpr で使っていた
  (translate は未登録時生キーを返す) — 登録済み `crud.index` に統一
- layout テンプレートが `<title>` を直書きしつつ `head()` 内でも `<title>` を出しており
  二重。head() を単一ソース化(タイトル無し時は appName フォールバック)

## 2. テスト

**758 tests 全緑 + PHPStan 0**

## タスク(M102)

| ID | 内容 | 状態 |
|---|---|---|
| **M102** | ラベルキー統一 + head() 二重 title 解消 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
