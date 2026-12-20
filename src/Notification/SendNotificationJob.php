<?php

declare(strict_types=1);

namespace Oikaze\Notification;

use Oikaze\Di\Container;
use Oikaze\Queue\JobInterface;

/**
 * Queue worker job that dispatches a stored notification (M45):
 *
 *   (new Notifier($connection, $mailer, $queue))->sendQueued($user, $notification);
 *
 * The payload keeps the notifiable as a type+id pair (no serialized model)
 * and embeds the serialisable notification itself.
 */
final class SendNotificationJob implements JobInterface
{
    public function __construct(
        public readonly string $notifiableType = '',
        public readonly int|string|null $notifiableId = null,
        public NotificationInterface|string $notification = '',
    ) {
        if (is_object($notification)) {
            \assert($notification instanceof NotificationInterface);
        }
        if (is_string($notification) && $notification !== '' && class_exists($notification)) {
            // allow class-name payloads created by external producers
            // 監査修正: クラス名はキュー改竄の入口なので、インスタンス化の前に
            // NotificationInterface のサブクラスかを検証する(constructor gadget 防止)
            if (!is_subclass_of($notification, NotificationInterface::class)) {
                throw new \Oikaze\Base\InvalidConfigException(
                    '"' . $notification . '" must be a NotificationInterface.',
                );
            }
            $this->notification = new $notification();
        }
    }

    public function handle(Container $container): void
    {
        $notifiable = Notifier::resolveNotifiable($this->notifiableType, $this->notifiableId ?? '');
        if ($notifiable === null) {
            return; // notifiable disappeared — nothing to do
        }

        $containerConnection = $container->has(\Oikaze\Db\Connection::class)
            ? $container->get(\Oikaze\Db\Connection::class)
            : null;
        $connection = ($containerConnection !== null && $containerConnection->dsn !== '')
            ? $containerConnection
            : (\Oikaze\Db\ActiveRecord::hasDb() ? \Oikaze\Db\ActiveRecord::getDb() : null);
        $notifier = new Notifier(
            $connection,
            $container->has(\Oikaze\Mail\MailerInterface::class)
                ? $container->get(\Oikaze\Mail\MailerInterface::class)
                : new \Oikaze\Mail\LogMailer(),
        );
        \assert($this->notification instanceof NotificationInterface);
        $notifier->send($notifiable, $this->notification);
    }
}
