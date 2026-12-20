<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Notifications;

use Oikaze\Mail\Message;
use Oikaze\Notification\Notification;

final class BillingAlertNotification extends Notification
{
    public function __construct(public readonly string $reason = 'overdue')
    {
    }

    public function via(): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): Message
    {
        return self::buildMail($notifiable, 'Billing alert', 'Reason: ' . $this->reason);
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return ['reason' => $this->reason, 'title' => 'Billing alert'];
    }
}
