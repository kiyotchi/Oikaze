# Soyokaze UI: apply の結果ページ(M92)

作成日: 2026-12-26 / ユーザー報告: モデル生成後のブラウザに生 JSON
(`{"written":1,...}`)が表示される。

## 1. 背景

`actionApply()` が常に JSON を返していたため、プレビュー画面(HTML)から
チェック→適用でもブラウザに JSON ダンプが表示されていた。

## 2. 対応

- `Accept: text/html` の場合は `applied.tpl`(M88 と同系デザイン)を返す:
  書き込んだファイル一覧(+ 印)・`composer dump-autoload` 案内(Docker 環境では
  vendor 共有ゆえホスト 1 回で OK の注記)・「もう一度 {generator}」/ INDEX 導線
- `Accept: application/json`(API クライアント)は従来どおり JSON
- 結果ページのファイル一覧は最大 50 件(cap)

## 3. テスト

`SoyokazeUiTest::testUiApplyReturnsResultPageForHtml`: HTML では「適用完了」+
パス + dump-autoload 案内 / JSON では `"written"` のまま。

## タスク(M92)

| ID | 内容 | 状態 |
|---|---|---|
| **M92** | apply の HTML 結果ページ(applied.tpl)+ JSON 応答の維持 | ✅ 完了(2026-12-26): 747 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
