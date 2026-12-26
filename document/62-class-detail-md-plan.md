# クラス単位の詳細 .md ファイル(M107)

作成日: 2026-12-26 / ユーザー報告: namespace 概要 `.md` はあるが「さらに細かいクラスへの
説明ファイル」がない。

## 1. 対応

- `bin/oikaze doc/class-list` が **`class-reference/<Namespace>/<Class>.md`**
  (クラス宣言(extends/implements)・namespace・**定数/プロパティ/メソッドの表**
  - membersHtml と同一の抽出条件: public 限定・@internal 除外・宣言クラス限定,
   trait は protected 含む, 確定的ソート)を生成
- 構成は 3 階層: `index.md`(名前空間一覧)→ `<Namespace>/index.md`(クラス一覧)→
  `<Class>.md`(詳細)。namespace 概要 `<Namespace>.md` も従来どおり残す(GitHub 参照入口)
- HTML 版の抽出ロジックは変更なし

## タスク(M107)

| ID | 内容 | 状態 |
|---|---|---|
| **M107** | クラス単位詳細 .md 生成 + 3 階層構成 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
