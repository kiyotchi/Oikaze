# マイグレーション Column API の Yii2 相当完成(comment → ラベル自動化)(M90)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: v1.4.2(main)

## 1. 背景(ユーザー報告 2026-12-26)

ユーザーが `->comment('宛先')` を含むマイグレーションを書き **Column に comment メソッドが
無い**と失敗。Soyokaze は DB コメントを attributeLabels に自動反映(`labelsFromComments`
既定 on・MySQL introspection 実装済み)なので、**コメントはラベル自動化の要**。

## 2. 対応

### Column に Yii2 SchemaBuilderTrait 相当のモディファイア

`comment(?string)`・`unsigned()`・`null()`・`append(string)`・`after(string)` を
immutable wither(`with(array_replace)`)として追加。`isDefaultSet()` / `hasComment()`。

### columnToSql / createTable / addColumns

| モディファイア | MySQL/MariaDB | PostgreSQL | SQLite |
|---|---|---|---|
| `comment()` | `COMMENT '…'`(inline) | `COMMENT ON COLUMN`(CREATE 直後に別文= `sqlCommentOnColumn`) | 無視 |
| `unsigned()` | `UNSIGNED`(型直後) | 無視 | 無視 |
| `after($col)` | `ADD COLUMN … AFTER …`(`sqlAddColumn`) | — | — |
| `append()` | 定義末尾に raw | 同 | 同 |

- `null()` は意図の明示(DDL は既定どおり NULL 可)
- `after()` は createTable では記述順のまま(addColumns でのみ位置指定)

### 型ビルダーの追加

`smallInteger` / `double`(MY: DOUBLE・PG: DOUBLE PRECISION)/ `money`(DECIMAL/NUMERIC 19,4)/
`binary`(MY: BLOB・PG: BYTEA)/ `timestamp` / `char($len)` / `int()`(integer の別名)を
columnToSql・`sqlAlterColumn` のマップに追加。`Migration` ファサード: `addColumn`(単数)/
`dropIndex` も追加。

## 3. テスト

`SchemaOpsTest` 2 件追加: MySQL(MariaDB) の comment inline・UNSIGNED・append・
`sqlAddColumn(AFTER)`・新タイプマップと `sqlCommentOnColumn` 文 / PgSQL・SQLite では
MySQL 専用モディファイアが黙って無視されること。

## タスク(M90)

| ID | 内容 | 状態 |
|---|---|---|
| **M90** | Column の Yii2 相当完成(comment/unsigned/null/append/after・不足型)+ comment→ラベル自動化の接続確認 | ✅ 完了(2026-12-26): 743 tests / 3538 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
