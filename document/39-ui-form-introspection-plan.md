# Soyokaze Web UI フォームの introspection(table セレクト・out 自動判定)(M89)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー提案により着手)
基準状態: main(M85〜M88 スタック)

## 1. 背景(ユーザー提案 2026-12-26)

- table フィールドはフリーテキスト → **DB のテーブル名をセレクトボックスに出したい**
- out(出力先ディレクトリ)も毎回手入力 → **雛形構成から自動判定**できないか

## 2. 対応

### table: DB introspection のセレクトボックス

- `UiController::dbTables()`: `Connection` がコンテナに登録されている場合
  `getSchema()->getTableNames()` を取得(natural/case-insensitive ソート)。
  取得できない環境(配線なし・例外)は空配列=従来のテキスト入力へフォールバック
- `table` フィールドは `type: select` + `options`(ラベル 'Table name (from DB)')
- `form.tpl` に select 描画を追加(下線スタイル・件数表示
  `DB のテーブル一覧から選択(N tables)`)

### out: 雛形構成からの自動判定

- `UiController::defaultOut()`: `controllerNamespace`(`Myapp\controllers` → `Myapp`)
  と `dirname(viewPath)` の basename(`views` の親 = アプリルート)が一致するとき、
  その basename(`myapp`)を既定値に。一致しない簡易環境(テスト等)は従来どおり 'app'
- すべてのジェネレータの `out` フィールド既定値に適用(ジェネレータ自体は out を
  ルートとして models/ 等を組み立てるため、既定値 = アプリルート名が正しい)

## 3. テスト

- `SoyokazeUiTest::testUiFormOffersDbTableSelect`: crud フォームが
  `<select name="args[table]">` + `<option value="users">` + 件数ヒントを持ち、
  text フォールバックが混ざらないこと(741 tests / 3524 assertions・PHPStan 0)

## タスク(M89)

| ID | 内容 | 状態 |
|---|---|---|
| **M89** | Soyokaze UI フォーム: table セレクトボックス(DB introspection)+ out 自動判定 | ✅ 完了(2026-12-26): 741 tests / 3524 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
