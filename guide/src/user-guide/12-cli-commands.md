# CLI コマンド(bin/oikaze 全コマンド)

| コマンド | 内容 |
|---|---|
| `serve [--address=... --port=8080]` | PHP dev server(statics=public/, router.php) |
| `new <dir> [--namespace=App] [--spa] [--module=admin]` | アプリ雛形生成 |
| `doc/build-guide` / `doc/class-list` | docs の HTML/クラスリファレンス再生成 |
| `db/migrate [--path=app/migrations]` | マイグレーション適用(`--down=N` でロールバック) |
| `migrate:fresh --confirm` | 全テーブル DROP → 再適用 |
| `db/create` / `db/drop --confirm` / `db/seed` | DB 操作/シーダー実行 |
| `route/list [--json]` | ルート一覧(M40) |
| `asset/build --bundle=...` | Tailwind CSS をビルドして配信 |
| `cache/flush [--path=runtime/cache]` | キャッシュ消去 |
| `user/create --name=... --email=... --password=...` | ユーザー作成 |
| `rbac/init` | RBAC テーブル初期化 |
| `queue/run` / `queue/listen` / `queue/retry` / `queue/prune` | キュー運用 |
| `schedule/run --file=schedule.php` | cron タスク実行(M28) |
| `down` / `up` | メンテナンスモード(M44) |
| `soyokaze model/crud/api/auth/form/view/controller/module/seed/job/middleware/command/spa/migration` | 生成器一式(詳細は次章) |

`-h/--help` でオプション一覧、`Command::options()` のメタデータが表示される(M28)。
