# 生成 crud の main レイアウト + パンくず + タイトル(M101)

作成日: 2026-12-26 / ユーザー報告: crud 生成物が Tailwind の example 相当ではなくスタンドアロン
出力で、 Yii(Gii) と同様の **main レイアウト・タイトル・パンくず**を使いたい + コントローラーからの切替も。

## 1. 対応

### フレームワーク(Web/Controller)
- `public array $breadcrumbs` 追加(layout へ自動渡し・`render` 引数
  `breadcrumbs` / `params['breadcrumbs']` で上書き可)
- layout が**存在しない**環境ではコンテンツのみ返す(従来のテスト・簡易環境が 404 にならない)

### 生成物(skeleton/crud テンプレート)
- `crud/controller.tpl`(と basic): `public ?string $layout = 'main'` + index/view での
  breadcrumbs 設定 + `$view->setTitle`(ラベルは labelExpr)
- `new/layout.tpl`: ヘッダ Nav(アプリ名 + Home + login/logout)+ パンくず + flash + footer
  (example 同等の Tailwind)

## 2. テスト

`SoyokazeUiTest::testUiCrudPageRendersWithMainLayoutAndBreadcrumbs`: 生成 crud を
layout つき app で `GET /messages` → 200 + `<nav aria-label="breadcrumb">`。
**758 tests 全緑 + PHPStan 0**

## タスク(M101)

| ID | 内容 | 状態 |
|---|---|---|
| **M101** | レイアウト/パンくず/タイトル + 生成物の配線 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
