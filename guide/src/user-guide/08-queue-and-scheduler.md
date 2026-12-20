# キューとスケジューラ

## ジョブを投げる(M28)
```php
(new Oikaze\Queue\Pusher($driverOrConnection))->push(new WelcomeJob(), queue: 'default');
```
driver: `DatabaseQueueDriver`(既定)/`InMemoryQueueDriver`/`RedisQueueDriver`(ext-redis)。

## ワーカー
```bash
bin/oikaze queue/run        # 1 件処理して終了
bin/oikaze queue/listen --queue=default,mails --sleep=5
bin/oikaze queue/retry / queue/prune
```
SIGTERM は graceful(現在のジョブ完了後に exit 0)、SIGINT は即終了。

## Scheduler(M28 cron)
```bash
bin/oikaze schedule/run --file=schedule.php
```
```php
// schedule.php
return static function (Oikaze\Queue\Scheduler $s): void {
    $s->call('cache-cleanup', '0 3 * * *', fn () => app()->cleanup());
    $s->job('refresh-report', '*', new RefreshJob());
};
```
多重実行は `schedule_lock` テーブルで防止。

## 関連
クラス: `Worker` / `Scheduler` / `CronExpression` / `Notifier`(M45 の sendQueued)
