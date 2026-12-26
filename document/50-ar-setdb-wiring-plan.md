# ActiveRecord 共有接続の自動配線(M100)

作成日: 2026-12-26 / ユーザー報告: crud 生成物の表示で
「Set the default connection via Myapp\\models\\PostSearch::setDb(...)」500。

## 1. 原因

生成モデル/SearchModel(`ActiveRecord::find()`)は `ActiveRecord::$sharedDb` を要求。
`Connection` **コンポーネント**(container)しか配線していなかったため未解決。

## 2. 対応

`Web\Application` 構築時に `Connection` 定義が居る場合
`ActiveRecord::setDb(container->get(Connection::class))` を自動配線
(Yii2 の `db` コンポーネント相当・M100)。setDb() の明示呼び出しは不要。
CLI コンソール側(commands が個別に接続を扱う)への影響なし。

## 3. テスト

`SoyokazeUiTest::testAppWiresActiveRecordDbFromConnectionComponent`:
アプリ構築後 `ActiveRecord::getDb()` === container の Connection。
**757 tests 全緑 + PHPStan 0**

## タスク(M100)

| ID | 内容 | 状態 |
|---|---|---|
| **M100** | Connection コンポーネント → ActiveRecord::setDb 自動配線 | ✅ 完了(2026-12-26): 757 tests / 3578 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
