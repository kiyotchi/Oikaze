<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Notifications;

use Oikaze\Mail\Message;
use Oikaze\Notification\Notification;

final class WelcomeNotification extends Notification
{
    public function via(): array
    {
        return ['mail', 'database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return ['title' => 'Welcome aboard'];
    }

    public function toMail(object $notifiable): Message
    {
        return self::buildMail($notifiable, 'Welcome aboard', 'Hello, welcome to the demo.');
    }
}
