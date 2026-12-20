# 10. キューワーカー（CLI 実行）

## 目的
- DB 保持型ジョブキュー（外部ブローカ不要で動くことを最優先）
- `bin/oikaze queue/listen`（常駐ワーカー）/ `queue/run`（1ジョブ実行）を提供

## キュー実装（DB版・標準）
テーブル:
```sql
CREATE TABLE queue_job (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  queue VARCHAR(64) NOT NULL DEFAULT 'default',
  payload BLOB NOT NULL,         -- シリアライズ済Jobクラス
  status VARCHAR(16) DEFAULT 'pending',   -- pending/running/done/failed
  attempts INT DEFAULT 0,
  max_attempts INT DEFAULT 3,
  reserved_at DATETIME NULL,
  available_at DATETIME NOT NULL,
  created_at DATETIME,
  last_error TEXT NULL
);
```

## Job API
```php
namespace Oikaze\Queue;

interface JobInterface {
    public function handle(\Oikaze\Di\Container $container): void;
}
class Pusher {
    public function push(object|JobInterface $job, string $queue = 'default', ?\DateTimeInterface $delay = null): int;
}
class Worker {
    public function listen(array $queues = ['default'], int $sleep = 5, ?int $maxJobs = null): int;
    public function runOne(string $queue = 'default'): bool;
}
```
- 通知: `done/failed` は PSR-14 イベントで公開し、監視ツール化は後追い。

## Worker 設計
- **シグナル**（`pcntl` 拡張）: `SIGTERM` = graceful shutdown（現在ジョブ完了後に終了）,
  `SIGINT` = 即終了、`SIGHUP` = 現在ジョブ完了後に再起動
  （`pcntl` 不在の環境では「タイムアウト後に exit」で代替）
- **リトライ**：失敗ジョブは `attempts < max_attempts` なら exponential backoff で pending に戻す。
  それでも失敗したら `failed` にし、`last_error` にスタックトレースを保存。
- **タイムアウト**：ジョブごとに `timeout` 秒（デフォルト60秒）超過で kill。 `set_time_limit` 併用。
- **キュー並列**: `--queue=default,mails` 複数対応。スレッド/プロセスは使わず単一プロセス＋複数キューのローテーション。
- **排他**: `reserved_at` による optimistic lock（UPDATE ... WHERE status='pending' AND reserved_at IS NULL）。
- **セッション**：Web とは DB 別（PDO共有可）、`Connection::$enableSavepoint` で安全に。
- **デバッグ**：`--sleep=0` 連続実行モード、`-v` でジョブログ。ログは PSR-3 に出し、worker 自体の logger 設定は Web と別にできる。

## Queue ドライバ抽象化（M28）

`QueueDriverInterface`（push / claim / complete / fail / retryFailed / prune）を導入し、
`Pusher` と `Worker` はドライバ経由で動作する。

- `DatabaseQueueDriver`（既定; `queue_job` テーブル。M5 の SQL を集約）
- `InMemoryQueueDriver`（テスト・ツール用、プロセス内）
- `RedisQueueDriver`（ext-redis 必須。キー: `oikaze:queue:<q>:{counter,jobs,delayed,reserved,failed}`。
  未導入環境では対応コードを無効化/skip する）
- SQS は将来課題（インターフェースのみの追加で足す）

```php
$driver = new InMemoryQueueDriver();          // or new DatabaseQueueDriver($connection)
$pusher = new Pusher($driver);                // Pusher(Connection) も後方互換あり
$worker = new Worker($driver);
$worker->retryBaseDelay = 5;
$worker->listen(['default']);
```

既存の `queue/listen` / `queue/run` / `queue/retry` / `queue/prune` コマンドと
Pusher/Worker の API は不変（第 1 引数に Connection を渡した場合は従来どおり
DatabaseQueueDriver 化される）。

## Scheduler（cron）

`Oikaze\Queue\Scheduler` と `Oikaze\Queue\CronExpression`（5 フィールド cron、
`*`, `,`, `-`, `/` ステップ対応・日/曜 OR 論理）。`schedule/run` コマンドの詳細は
`document/09-cli-console.md` の M28 節を参照。`Scheduler::$connection` を設定すると
`job()` によるキュー投入と `schedule_lock` テーブルによる多重実行防止が有効になる。

## 実装タスク
- [ ] Pusher + migration 生成
- [ ] Worker（listen/runOne, signal handling, retry, timeout）
- [ ] queue/listen, queue/run コマンド
- [ ] 失敗ジョブの管理コマンド `queue/retry`, `queue/prune`

## 受け入れ条件
- push → listen 起動でジョブが実行される
- タイムアウト・失敗・リトライの状態遷移がテストされる
- SIGTERM で稼働中リクエストを止めずに終了する
