# 生成 crud の %SINGULAR% 未引用バグ(M104)

作成日: 2026-12-26 / ユーザー報告: \`/admin/posts/view/1\` が
「Undefined constant \"Myapp\\controllers\\Admin\\Post\"」500。

## 1. 原因

M101 で breadcrumbs/setTitle に \`%SINGULAR%\` を**生展開**していたため、
\`['Home' => '/', '一覧' => self::ROUTE, Post => null]\` のように PHP 定数として
評価されていた(index にだけ通るため view アクションのみで発覚)。

## 2. 対応

`%SINGULAR%` を \`var_export($singular, true)\`(文字列リテラル)で展開。
両テンプレート(controller/controller-basic)の substitution を修正。

## 3. テスト

**758 tests 全緑 + PHPStan 0**

## タスク(M104)

| ID | 内容 | 状態 |
|---|---|---|
| **M104** | %SINGULAR% の引用付き展開 | ✅ 完了(2026-12-26): 758 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
