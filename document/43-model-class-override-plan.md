# Soyokaze UI: model 生成のクラス名指定(M93)

作成日: 2026-12-26 / ユーザー報告: 「モデル作成時にクラス名を指定できるようになっていない」
(M91 は crud の既存モデル参照のみだった)。

## 1. 背景

同じテーブルで複数モデル(生のモデル/軽量モデル/ビュー専用モデル等)を作る運用で、
命名規約(`Inflector::modelClass(table)`)一本では出し分けられない。

## 2. 対応

- `ModelGenerator::generate(string $table, ?string $classOverride = null)` +
  `resolveClassName($table, $override)`: 短い PHP 識別子のみ許可(namespace は
  model-namespace 担当)。不正(namespace 入り・空文字以外の invalid)は
  InvalidConfigException(400 + ヒント)
- `GeneratorHub` の model 経路が args['model'] を渡す
- `UiController`: model フォームに **Model class フィールド**(modelField() 共通)を追加
- テンプレートのクラス名・ファイル名は両方オーバーライドされる

## 3. テスト

`SoyokazeUiTest` 3 件: form の model フィールド表示 / `MessageV2` での生成
(ファイル名・クラス・tableName=messages)/ 不正名(namespace 含む)の 400 + ヒント。
**747→750 テスト全緑 + PHPStan 0**

## タスク(M93)

| ID | 内容 | 状態 |
|---|---|---|
| **M93** | model 生成のクラス名オーバーライド(フォーム + Generator + バリデーション) | ✅ 完了(2026-12-26): 750 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
