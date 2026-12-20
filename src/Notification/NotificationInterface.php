<?php

declare(strict_types=1);

namespace Oikaze\Notification;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Mail\Message;

/**
 * A notification channels a fact to a notifiable through its `via()` list.
 * (M45)
 *
 *   final class WelcomeNotification implements NotificationInterface
 *   {
 *       public function via(): array { return ['mail', 'database']; }
 *
 *       public function toMail(object $notifiable): Message
 *       {
 *           return (new Message(self::recipient($notifiable)))
 *               ->from('no-reply@example.com')->subject('Bienvenue')->text('...');
 *       }
 *
 *       public function toDatabase(object $notifiable): array { return ['title' => 'Welcome']; }
 *   }
 *
 * The notifiable may be any object exposing `email` (mail) and an id
 * (database); {@see Notification::recipient()} handles the common shapes.
 */
interface NotificationInterface
{
    /** @return list<string> subset of ['mail', 'database'] */
    public function via(): array;

    /** Mail body; only called when 'mail' is in via(). */
    public function toMail(object $notifiable): Message;

    /**
     * Persisted payload; only called when 'database' is in via().
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array;

    /** Stable type name recorded in the database row (default: class name). */
    public function notificationType(): string;
}
