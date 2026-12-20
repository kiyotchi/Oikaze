# メールと通知

## Mailer(M30)
```php
$mailer = $this->app->container->get(\Oikaze\Mail\MailerInterface::class);  // 既定 = LogMailer
$mailer->send((new Oikaze\Mail\Message('to@example.com'))
    ->from('no-reply@example.com')->subject('Hello')->text('body'));
$mailer = new \Oikaze\Mail\PhpMailer();   // mail() 実送信
```
テストは `FakeMailer`(`Testing\TestCase::fakeMail()` → `assertSentTo/...`)。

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
