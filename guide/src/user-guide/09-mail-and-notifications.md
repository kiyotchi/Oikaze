# メールと通知

## Mailer(M30)
```php
$mailer = $this->app->container->get(\Oikaze\Mail\MailerInterface::class);  // 既定 = LogMailer
$mailer->send((new Oikaze\Mail\Message('to@example.com'))
    ->from('no-reply@example.com')->subject('Hello')->text('body'));
$mailer = new \Oikaze\Mail\PhpMailer();   // mail() 実送信
```
テストは `FakeMailer`(`Testing\TestCase::fakeMail()` → `assertSentTo/...`)。

## SymfonyMailer — 本番用の送信(M54)
`symfony/mailer` はコアの `require` 依存。DSN を 1 つ設定するだけで既定の LogMailer から差し替わる:

```php
// config.php の components
'mailer' => [
    'class' => \Oikaze\Mail\SymfonyMailer::class,
    'dsn' => 'smtp://localhost:1025',                 // Mailpit(ローカル開発)
    // 'dsn' => 'sendmail://default',                  // sendmail
    // 'dsn' => 'failover(smtp://mx1.example.com smtp://mx2.example.com)',
    'logger' => ['class' => \Oikaze\Log\Logger::class],
],
```

- `MailerInterface` 契約は不変: `Message` をそのまま渡せば既存(Auth/Notification/Soyokaze 生成)コードは無変更で動く
- Transport は初回 send 時に lazy 構築。配信失敗(不正 DSN・到達不能サーバ等)は例外ではなく `false` + error ログ
- From が空の `Message` は `false`(Envelope 送信者が必要)
- 変換対応: text+html → multipart/alternative・`attachments` → DataPart・`headers` → `addHeader`(Reply-To など Mailbox ヘッダも可)
- SMTP / Sendmail / null は同梱のみで動作。SES / Postmark / Mailgun 等の HTTP API トランスポートは `composer require symfony/http-client` が別途必要
- テストは従来どおり `FakeMailer` を(`MailerInterface` を差し替えるだけ)


## Notifier(M45)
```php
$notifier = new Oikaze\Notification\Notifier($conn, $mailer, $queue);
$notifier->send($user, $notification);            // via() に応じて mail/database
$notifier->sendQueued($user, $n, queue: 'mails');
$notifier->markRead($user, $id);
// database チャンネル: notification テーブル(type/data/read_at, ensureSchema() 自動作成)
```
カスタム通知:
```php
final class WelcomeNotification extends Oikaze\Notification\Notification
{
    public function via(): array { return ['mail', 'database']; }
    public function toMail(object $n): Oikaze\Mail\Message { return self::buildMail($n, 'Welcome', '...'); }
    public function toDatabase(object $n): array { return ['title' => 'Hello']; }
}
```
