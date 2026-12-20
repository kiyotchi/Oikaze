<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Mail\LogMailer;
use Oikaze\Notification\Notifier;
use Oikaze\Notification\SendNotificationJob;
use Oikaze\Testing\TestCase as OikazeTestCase;
use Oikaze\Tests\Support\Models\VerificationUser as User;
use Oikaze\Tests\Support\Notifications\BillingAlertNotification;
use Oikaze\Tests\Support\Notifications\WelcomeNotification;

/**
 * M45: Notifier — channels, queued sending, read state.
 */
final class NotifierTest extends OikazeTestCase
{
    private LogMailer $mailer;

    protected function setUp(): void
    {
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        (new Migrator($db, __DIR__ . '/../migrations/'))->up();
        $this->useDb($db);
        User::setDb($db);

        (new Notifier($db))->ensureSchema();

        $this->mailer = new LogMailer();
        $this->runApp(['viewPath' => dirname(__DIR__, 2) . '/views']);
        $this->swap(\Oikaze\Mail\MailerInterface::class, $this->mailer);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        User::setDb(new Connection(['dsn' => 'sqlite::memory:']));
    }

    private function user(string $email = 'notify@example.com', bool $withEmail = true): User
    {
        $user = new User();
        $user->name = 'Taro';
        $user->email = $withEmail ? $email : 'noreply-' . bin2hex(random_bytes(3)) . '@example.com';
        $user->password_hash = 'x';
        $user->status = 1;
        $user->auth_key = 'k';
        $user->insert();
        if (!$withEmail) {
            $fresh = User::findOne($user->id);
            \assert($fresh !== null);
            $user->refresh();
        }

        return $user;
    }

    public function testMailChannelThroughContainerMailer(): void
    {
        $user = $this->user();
        $mail = $this->fakeMail();
        $notifier = new Notifier($this->connection, $this->app->container->get(\Oikaze\Mail\MailerInterface::class));

        $notifier->send($user, new WelcomeNotification());

        $mail->assertSentTo((string) $user->email);
        $mail->assertSubjectContains('Welcome aboard');
    }

    public function testMailAndDatabaseChannels(): void
    {
        $user = $this->user();
        $this->fakeMail();
        $notifier = new Notifier($this->connection, $this->app->container->get(\Oikaze\Mail\MailerInterface::class));

        $notifier->send($user, new BillingAlertNotification('overdue'));

        $this->fakeQueue()->assertNothingPushed();
        $rows = $notifier->notifications($user);
        self::assertCount(1, $rows);
        self::assertSame(BillingAlertNotification::class, $rows[0]['type']);
        self::assertSame('overdue', $rows[0]['data']['reason']);
        self::assertNull($rows[0]['read_at']);
    }

    public function testDatabaseOnlyChannel(): void
    {
        $user = $this->user(withEmail: false); // not addressable by email, but has an id
        // keep a placeholder email so getId()/DB channel works (addressability is a mail concern)
        $notifier = new Notifier($this->connection, $this->mailer);

        // database channel records regardless of email deliverability
        $notifier->send($user, new class () extends \Oikaze\Notification\Notification {
            public function via(): array
            {
                return ['database'];
            }

            public function toMail(object $n): \Oikaze\Mail\Message
            {
                return self::buildMail($n, 'x', 'x');
            }

            /** @return array<string, mixed> */
            public function toDatabase(object $n): array
            {
                return ['score' => 99];
            }
        });

        $rows = $notifier->notifications($user);
        self::assertCount(1, $rows);
        self::assertSame(99, $rows[0]['data']['score']);
    }

    public function testSendQueuedThroughFakeQueueAndWorker(): void
    {
        $queue = $this->fakeQueue();
        $notifier = new Notifier($this->connection, $this->mailer, $queue);
        $user = $this->user('queued@example.com');

        $notifier->sendQueued($user, new BillingAlertNotification('late'), queue: 'mails');

        $queue->assertPushed(SendNotificationJob::class);

        // running the job dispatches through the container mailer (fake) and stores the DB row
        $mail = $this->fakeMail();
        (new SendNotificationJob($user::class, $user->id, new BillingAlertNotification('late')))
            ->handle($this->app->container);

        $mail->assertSentTo('queued@example.com');
        $this->assertDatabaseHas(\Oikaze\Notification\Notifier::TABLE, ['notifiable_id' => $user->id]);
    }

    public function testReadStateFlip(): void
    {
        $user = $this->user();
        $notifier = new Notifier($this->connection, $this->mailer);
        $notifier->send($user, new BillingAlertNotification());
        $notifier->send($user, new BillingAlertNotification('other'));
        self::assertCount(2, $notifier->notifications($user));
        self::assertCount(2, $notifier->notifications($user, read: false));
        self::assertCount(0, $notifier->notifications($user, read: true));

        $rowId = (int) $notifier->notifications($user)[0]['id'];
        self::assertTrue($notifier->markRead($user, $rowId));
        self::assertFalse($notifier->markRead($user, 99999));       // unknown id

        self::assertCount(1, $notifier->notifications($user, read: true));
        self::assertCount(1, $notifier->notifications($user, read: false));

        self::assertSame(1, $notifier->markAllRead($user));
        self::assertCount(2, $notifier->notifications($user, read: true));
        self::assertCount(0, $notifier->notifications($user, read: false));
    }

    public function testTypeFiltering(): void
    {
        $user = $this->user();
        $notifier = new Notifier($this->connection, $this->mailer);
        $notifier->send($user, new WelcomeNotification());
        $notifier->send($user, new BillingAlertNotification());

        self::assertCount(1, $notifier->notifications($user, types: [WelcomeNotification::class]));
        self::assertCount(1, $notifier->notifications($user, types: [BillingAlertNotification::class]));
        self::assertCount(2, $notifier->notifications($user, types: [WelcomeNotification::class, BillingAlertNotification::class]));
    }
}
