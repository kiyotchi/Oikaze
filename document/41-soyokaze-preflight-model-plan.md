# Soyokaze UI 生成の事前チェック + モデル明示指定(M91)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: v1.4.3(main)

## 1. 背景(ユーザー報告 2026-12-26)

1. Web UI で `soyokaze model` が `Template not found: "soyokaze/model/model.tpl". Searched: .`
   の 500(`TemplateLoader` に searchDirs が空のインスタンスを渡す経路があるため)
2. **モデルが未生成のまま crud を作ると 500** で分かりづらい → 事前チェックして分かりやすく
3. **モデルクラス名を自分で指定したい**(同じテーブルで複数モデル) — crud フォームに
   モデル名フィールドを入れたい

## 2. 対応

- `TemplateLoader::__construct(null)`(未指定)は `default()` と同じ解決に(CWD/templates +
  framework 既定)。空配列は明示「どこも検索しない」の意味のみ。**`Searched: .` クラスの
  事故を根絶**
- `GeneratorHub::resolveModel()`: **短いクラス名**(バックスラッシュ無し)を
  model-namespace 配下で解決。エラー文言はモデル生成コマンドの例を含めて拡充(短名/規約両パス)
- `UiController`: crud フォームに **model フィールド**を追加(`tableField()/modelField()/
  outField()` を共通メソッド化)。preview/apply の `InvalidConfigException` を
  **400 + ヒント**に変換(`preflight()`・テーブル不在 404 は従来どおり)
- table のセレクトはフレームワーク管理テーブル(`auth_*`・`migration`・`queue_job`・
  `session`)を除外

## 3. テスト

`SoyokazeUiTest` 3 件追加: crud フォームの model フィールド表示・モデル未生成の
crud preview が 400 + `soyokaze model` ヒント・短いモデル名の解決。
**746 tests / 3545 assertions・PHPStan 0**

## タスク(M91)

| ID | 内容 | 状態 |
|---|---|---|
| **M91** | Soyokaze UI 事前チェック(400 + ヒント化)+ crud model フィールド + TemplateLoader 強化 + セレクトから管理テーブル除外 | ✅ 完了(2026-12-26): 746 tests / 3545 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
