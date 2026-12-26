# crud: コントローラー名(URL)指定 + モデル namespace 推定の修正(M95)

作成日: 2026-12-26 / ユーザー報告: ①「App\\models\\PostsModel is not loadable」
(実在するのに失敗)② crud でコントローラー(URL)を指定したい。

## 1. 背景

- `resolveModel()` の短名解決が `model-namespace` を `'App\\models'` 固定既定で
  接続しており、out から推定した `Myapp\\models` を無視していた
- crud のコントローラー/URL はテーブル名由来の固定で、明示的に指定できなかった

## 2. 対応

- **namespace 推定の共有化**: `appNamespaceFromArgs()`(out basename → ucfirst)・
  `modelNamespaceFromArgs()`(model-namespace 未指定は appNamespace/models)。
  resolveModel(短名/規約両経路)・ModelGenerator の既定で統一使用
- **Controller name フィールド(crud)**: `posts` 指定で `PostsController` + `/posts`。
  kebab/Pascal 受け・不正宗拒否。`CrudGenerator::generate($modelClass, $controllerName)`、
  CLI `soyokaze crud --controller=`。空欄=従来(テーブル名由来)
- テスト 2 件追加(フォーム欄・MakanaisController + '/makanais' URL)

## タスク(M95)

| ID | 内容 | 状態 |
|---|---|---|
| **M95** | crud モデル namespace 推定修正 + コントローラー名(URL)指定 | ✅ 完了(2026-12-26): 753 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
