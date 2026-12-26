# out='.' 時の namespace 推定(M99)

作成日: 2026-12-26 / ユーザー報告: out 既定を '.' にした M98 の後、crud で
"Model class \".\\models\\PostsModel\" is not loadable"(400)。

## 1. 原因(2 つ)

1. `GeneratorHub::dryRun()` 側に残っていた appNamespace の**インライン推定**が
   `basename('.')` = '.' を返し `.\models` に(M95 の共有リゾルバが dot 未対応)
2. **UiController::hub() の config 引き渡しは autowire インスタンスには効かない**:
   `container->has(GeneratorHub::class)` は class_exists のフォールバックで常に真 →
   GET(autowire・config 無し)を帰して M98 の構成が届いていなかった

## 2. 対応

- `appNamespaceFromArgs()` 共有リゾルバに **out='.' / '' / '..' 対応**
  (namespace 設定優先 → CWD のディレクトリ名から ucfirst)
- `GeneratorHub::$config` を public readonly 化し、`hub()` が構成なし autowire
  インスタンスを**アプリ構成つきのインスタンスに置換**
- テスト: `SoyokazeUiTest::testUiModelDotOutResolvesNamespaceFromCwd`
  (out='.' で dryRun → namespace は CWD 基点・ファイルは ./models/Message.php)
  **756 tests 全緑 + PHPStan 0**

## タスク(M99)

| ID | 内容 | 状態 |
|---|---|---|
| **M99** | out='.' namespace 推定 + autowire GeneratorHub の構成置換 | ✅ 完了(2026-12-26): 756 tests / 3576 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
