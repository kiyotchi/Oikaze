<?php

declare(strict_types=1);

namespace Oikaze\Notification;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Mail\Message;

/**
 * Default helpers shared by notification classes (M45).
 */
abstract class Notification implements NotificationInterface
{
    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    /**
     * Persisted payload; only called when 'database' is in via(). Mail-only
     * notifications default to an empty payload.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [];
    }

    /** Stable type recorded in the database row: the notification's class name. */
    public function notificationType(): string
    {
        return static::class;
    }

    /**
     * Resolves the mail recipient of a notifiable: `email` attribute/property
     * on an identity-like object. Returns null when not addressable.
     */
    public static function recipient(object $notifiable): ?string
    {
        if (method_exists($notifiable, 'getAttributeValue')) {
            $email = $notifiable->getAttributeValue('email');
            if (is_string($email) && $email !== '') {
                return $email;
            }
        }
        if (isset($notifiable->email) && is_string($notifiable->email) && $notifiable->email !== '') {
            return $notifiable->email;
        }

        return null;
    }

    /** Convenience mail building for identity-like notifiables. */
    public static function buildMail(object $notifiable, string $subject, string $text): Message
    {
        $email = (string) self::recipient($notifiable);

        // 監査修正: From を Host ヘッダ由来にしない(攻撃者が From を任意化できた)。
        // OIKAZE_MAIL_FROM 環境変数でのみ上書き可能
        $from = \Oikaze\Support\Env::get('OIKAZE_MAIL_FROM') ?? 'no-reply@localhost';

        return (new Message($email !== '' ? $email : null))
            ->from($from)
            ->subject($subject)
            ->text($text);
    }
}
