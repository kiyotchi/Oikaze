<?php

declare(strict_types=1);

namespace Oikaze\Notification;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\Column;
use Oikaze\Db\Connection;
use Oikaze\Db\SchemaBuilder;
use Oikaze\Mail\Message;
use Oikaze\Mail\MailerInterface;
use Oikaze\Mail\LogMailer;
use Oikaze\Queue\JobInterface;
use Oikaze\Queue\Pusher;
use Oikaze\Queue\QueueDriverInterface;

/**
 * Dispatches notifications across channels (M45):
 *
 *   $notifier = new Notifier($connection, $mailer, $queueDriver);
 *   $notifier->send($user, new WelcomeNotification());
 *   $notifier->sendQueued($user, new WeeklyDigestNotification(), queue: 'mails');
 *
 * Channels (from NotificationInterface::via()):
 *   - 'mail'     → the notifiable's email through MailerInterface
 *   - 'database' → a row in the `notification` table (type/data/read_at)
 *     (needs a schema; `ensureSchema()` creates it on demand)
 *
 * `NotifiableNotification` (below) reads stored notifications back with
 * `Notifier::notifications($notifiable)` and flips `read_at` with
 * `markRead()` / `markAllRead()`. Unknown channels are ignored (warning via
 * the optional logger).
 */
final class Notifier
{
    public const TABLE = 'notification';

    public function __construct(
        private readonly ?Connection $connection = null,
        private readonly MailerInterface $mailer = new LogMailer(),
        private readonly ?QueueDriverInterface $queue = null,
        public ?\Psr\Log\LoggerInterface $logger = null,
    ) {
    }

    /** Sends through all channels declared by the notification. */
    public function send(object $notifiable, NotificationInterface $notification): void
    {
        foreach ($notification->via() as $channel) {
            match ($channel) {
                'mail' => $this->sendMail($notifiable, $notification),
                'database' => $this->storeDatabase($notifiable, $notification),
                default => $this->logger?->warning(
                    'Unknown notification channel "{channel}" for {type}.',
                    ['channel' => $channel, 'type' => $notification->notificationType(), 'category' => 'notification'],
                ),
            };
        }
    }

    /**
     * Enqueues a SendNotificationJob so the notification is dispatched by the
     * queue worker (M28). Pass a Pusher/connection explicitly, or rely on the
     * driver given to this Notifier.
     */
    public function sendQueued(
        object $notifiable,
        NotificationInterface $notification,
        string $queue = 'default',
    ): int {
        $pusher = $this->queue !== null
            ? new Pusher($this->queue)
            : ($this->connection !== null ? new Pusher($this->connection) : null);

        if ($pusher === null) {
            throw new InvalidConfigException('sendQueued() requires a queue driver or a database connection.');
        }

        $notifiableDescriptor = self::describeNotifiable($notifiable);

        return $pusher->push(new SendNotificationJob(
            $notifiableDescriptor['type'],
            $notifiableDescriptor['id'],
            $notification,
        ), $queue);
    }

    /**
     * Serialisable notifiable descriptor: type + id (works for AR rows and
     * plain objects with an `id`).
     *
     * @return array{type: string, id: int|string|null}
     */
    private static function describeNotifiable(object $notifiable): array
    {
        $id = null;
        if (method_exists($notifiable, 'getId')) {
            $id = $notifiable->getId();
        } elseif (isset($notifiable->id)) {
            $id = $notifiable->id;
        }

        return ['type' => $notifiable::class, 'id' => $id];
    }

    /** Rebuilds a notifiable from a descriptor (AR classes are auto-resolved). */
    public static function resolveNotifiable(string $type, int|string $id): ?object
    {
        if (class_exists($type)
            && is_subclass_of($type, \Oikaze\Db\ActiveRecord::class)
            && is_subclass_of($type, \Oikaze\Auth\IdentityInterface::class)
        ) {
            /** @var class-string<\Oikaze\Auth\IdentityInterface> $identityClass */
            $identityClass = $type;

            return $identityClass::findIdentity((string) $id);
        }

        return null;
    }

    // ---- mail ------------------------------------------------------------------

    private function sendMail(object $notifiable, NotificationInterface $notification): void
    {
        $message = $notification->toMail($notifiable);
        \assert($message instanceof Message);
        $this->mailer->send($message);
    }

    // ---- database -----------------------------------------------------------------

    private function storeDatabase(object $notifiable, NotificationInterface $notification): void
    {
        $this->requireDb();

        \assert($this->connection !== null);
        $descriptor = self::describeNotifiable($notifiable);

        $this->connection->createCommand()
            ->setSql('INSERT INTO ' . $this->connection->quoteTableName(self::TABLE)
                . ' (notifiable_type, notifiable_id, type, data, read_at, created_at)'
                . ' VALUES (:ntype, :nid, :type, :data, NULL, :created)')
            ->bindValues([
                'ntype' => $descriptor['type'],
                'nid' => $descriptor['id'],
                'type' => $notification->notificationType(),
                'data' => (string) json_encode($notification->toDatabase($notifiable), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created' => time(),
            ])
            ->execute();
    }

    /** Creates the `notification` table when missing. */
    public function ensureSchema(): void
    {
        $this->requireDb();

        \assert($this->connection !== null);
        if (in_array(self::TABLE, $this->connection->getSchema()->getTableNames(), true)) {
            return;
        }

        $builder = new SchemaBuilder($this->connection);
        $builder->createTable(self::TABLE, [
            'id' => new Column('pk'),
            'notifiable_type' => new Column('string', length: 180, notNull: true),
            'notifiable_id' => new Column('integer', notNull: true),
            'type' => new Column('string', length: 180, notNull: true),
            'data' => new Column('text'),
            'read_at' => new Column('integer'),
            'created_at' => new Column('integer', notNull: true),
        ]);
        $builder->createIndex('idx_notification_notifiable', self::TABLE, ['notifiable_type', 'notifiable_id']);
    }

    // ---- read back ----------------------------------------------------------------

    /**
     * Notifications of a notifiable (newest first): rows of
     * `['id', 'type', 'data' => array, 'read_at', 'created_at']`.
     *
     * @param object $notifiable
     * @param list<string>|null $types
     * @param bool|null $read null = both, true = read only, false = unread
     * @return list<array<string, mixed>>
     */
    public function notifications(object $notifiable, ?array $types = null, ?bool $read = null): array
    {
        $this->requireDb();

        \assert($this->connection !== null);
        $descriptor = self::describeNotifiable($notifiable);
        $query = $this->connection->createQuery()
            ->from(self::TABLE)
            ->where(['notifiable_type' => $descriptor['type'], 'notifiable_id' => $descriptor['id']])
            ->orderBy(['id' => 'DESC']);

        if ($types !== null && $types !== []) {
            $query->andWhere(['in', 'type', $types]);
        }
        if ($read === true) {
            $query->andWhere('(read_at IS NOT NULL)');
        } elseif ($read === false) {
            $query->andWhere('(read_at IS NULL)');
        }

        $rows = [];
        foreach ($query->all() as $row) {
            $row['data'] = is_string($row['data'] ?? null) && $row['data'] !== ''
                ? (array) json_decode((string) $row['data'], true)
                : [];
            $rows[] = $row;
        }

        return $rows;
    }

    /** Marks one notification (of this notifiable) as read. */
    public function markRead(object $notifiable, int|string $notificationId): bool
    {
        return $this->flipRead($notifiable, $notificationId, time());
    }

    /** Marks every unread notification of the notifiable as read. */
    public function markAllRead(object $notifiable): int
    {
        $this->requireDb();

        \assert($this->connection !== null);
        $descriptor = self::describeNotifiable($notifiable);

        return $this->connection->createCommand()
            ->setSql('UPDATE ' . $this->connection->quoteTableName(self::TABLE)
                . ' SET read_at = :now WHERE notifiable_type = :ntype AND notifiable_id = :nid AND read_at IS NULL')
            ->bindValues(['now' => time(), 'ntype' => $descriptor['type'], 'nid' => $descriptor['id']])
            ->execute();
    }

    private function flipRead(object $notifiable, int|string $notificationId, int $when): bool
    {
        $this->requireDb();

        \assert($this->connection !== null);
        $descriptor = self::describeNotifiable($notifiable);

        return $this->connection->createCommand()
            ->setSql('UPDATE ' . $this->connection->quoteTableName(self::TABLE)
                . ' SET read_at = :now WHERE id = :id AND notifiable_type = :ntype AND notifiable_id = :nid')
            ->bindValues(['now' => $when, 'id' => $notificationId, 'ntype' => $descriptor['type'], 'nid' => $descriptor['id']])
            ->execute() > 0;
    }

    private function requireDb(): void
    {
        if ($this->connection === null) {
            throw new InvalidConfigException(
                'Notifier requires a database connection for the database channel / read-back helpers.',
            );
        }
    }
}
