# crud 等のモデル解決で dump-autoload なしでも require フォールバック(M94)

作成日: 2026-12-26 / ユーザー報告: 「確かに存在するクラス名を指定してもないと言われます(crud 作成時)」。

## 1. 背景

UI/CLI でモデルを apply 直後、`composer dump-autoload` 前は新しいクラスが
autoload マップに無く `class_exists()` が false →「not loadable」エラーになる。

## 2. 対応

`GeneratorHub::requireModelFile()`: クラスが未ロードのとき、model-namespace 配下の
慣用的な所在(`./models/<Short>.php`・`<out>/models/<Short>.php`)を探し、
**ファイルが実在すれば require_once して続行**(例外は握りつぶし、見つからなければ
従来の 400 + ヒント)。CLI(`soyokaze crud`)も同様に続行可能。

## 3. テスト

`SoyokazeUiTest::testUiCrudResolvesFreshModelWithoutDumpAutoload`: 生成直後の
MessageV2 を dump-autoload 無しで crud dryRun に成功。

## タスク(M94)

| ID | 内容 | 状態 |
|---|---|---|
| **M94** | モデル解決の require フォールバック(dump-autoload 無しで crud 続行) | ✅ 完了(2026-12-26): 751 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
