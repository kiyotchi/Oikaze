# クラスリファレンスの Markdown 版(M106)

作成日: 2026-12-26 / ユーザー提案: 公式サイトからの GitHub リンクは .md 版が読みやすい
(HTML はビュー用・Markdown は GitHub 上でネイティブ表示)。

## 1. 対応

- `DocClassList::writeMarkdown()`: `bin/oikaze doc/class-list` が HTML 版に加え
  `guide/class-reference/index.md`(名前空間一覧+メンバー数)+ namespace 毎の
  `.md`(名前/種類/概要の表)を生成。HTML 版はこれまでどおり併存
- 公式サイト(self-document/index.html)のリファレンス リンクを `.md` へ
  (docs-grid + footer の両方)

## タスク(M106)

| ID | 内容 | 状態 |
|---|---|---|
| **M106** | クラスリファレンス Markdown 版生成(HTML 併存) + 公式サイトリンク変更 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
