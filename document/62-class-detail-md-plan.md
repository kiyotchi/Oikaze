# クラス単位の詳細 .md ファイル(M107)

作成日: 2026-12-26 / ユーザー報告: namespace 概要 .md(Ai.md 等)に「サブとなるクラスの
リファレンスが全部無い」。

## 1. 対応

- `bin/oikaze doc/class-list` が **`class-reference/<Namespace>/<Class>.md`**
  (クラス宣言(extends/implements)・namespace・**定数/プロパティ/メソッドの表**)を生成
  (抽出条件は HTML 版と同一: public 限定・@internal 除外・宣言クラス限定、
  trait は protected 含む、確定的ソート)
- 構成は 3 階層: `index.md` → `<Namespace>/index.md` → `<Class>.md`(概要 `<Namespace>.md` も継続)
- リンクは各 .md のある場所基準で生成(全 590 リンクの自動検証で broken 0)
- 本日計 338 .md ファイル(HTML 版も併存)

## タスク(M107)

| ID | 内容 | 状態 |
|---|---|---|
| **M107** | クラス単位詳細 .md + 3 階層構成 + リンクの全数検証 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
