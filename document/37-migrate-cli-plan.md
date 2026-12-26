# マイグレーション CLI の個別操作 + 専用ドキュメント(M87)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: v1.4.1(M85/M86 スタック)

## 1. 背景(ユーザー報告 2026-12-26)

- マイグレーションの**個別作成**コマンドが無い(`soyokaze migration` のみ・発見性が低い)
- **個別 up**(N 件だけ適用)が無い(全件適用のみ)
- 履歴表示が無い(`Migrator::getAppliedVersions()` はあるが CLI 未公開)
- `--down=N` のみ存在。

## 2. 対応

| コマンド | 内容 |
|---|---|
| `migrate/create --name=<名前> [--path=DIR] [--force]` | 雛形生成(`migrations/M<12桁時刻>_<名前>.php`・soyokaze migration と同一テンプレート・同名あり時 skip/exit 1) |
| `migrate --up=N` | 未適用のうち N 件だけ適用(`Migrator::up(int $limit)`/0=全件・従来挙動) |
| `migrate <バージョン>` | 未適用を対象バージョンまで(含む)順に適用。省略形(一意な前方一致)可 |
| `migrate --down=N` | 従来どおり N 件ロールバック |
| `migrate --down-to=<バージョン>` | 対象より新しい適用を巻き戻し(対象は適用済みのまま) |
| `migrate --history` | 適用済み(`適用済み: `)/未適用(`未適用: `)の一覧 |

- `MigrateCreateCommand` 新設(bin 登録: `migrate/create`)・I18N は既存 generator 系メッセージを流用
- **バージョン指定 up は位置引数**(Laravel/Symfony 流)。省略形は discoverMigrations
  の一覧に対する 一致→一意前方一致 で解決し、見つからなければ例外(exit 1)
- guide 利用ガイドに **19-migrations.md を新設**(コマンド一覧・雛形作成・
  **ファイルの規約(命名・クラス名=ファイル名・名前空間なし・リネーム制約)・
  `Oikaze\Db\Migration` API・実行・モデル/CRUD 連携**を 1 ページ完結)。00-toc にも追加

## 3. テスト

`tests/Unit/MigrateCommandTest`(新規 5 件):
- create が文法的に有効な雛形(クラス名=ファイル名)を出力
- バージョン指定 up(upTo)と `--down-to`(downTo)
- `--up=1` で 1 件だけ適用・続きの `migrate` で残り適用・`--history` 表示
- `--down=1` のロールバック + `--history` の未適用表示
- up/down_to のバージョン指定(全体名・一意前方一致・未存在エラー)

## タスク(M87)

| ID | 内容 | 状態 |
|---|---|---|
| **M87** | `migrate/create`・`migrate --up=N`・`migrate --history`・`migrate <バージョン>`・`--down-to=<V>` + guide 19 章(マイグレーション専用)新設 | ✅ 完了(2026-12-26): 740 tests / 3519 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
