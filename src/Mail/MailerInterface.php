<?php

declare(strict_types=1);

namespace Oikaze\Mail;

/**
 * Mailing contract (M30).
 */
interface MailerInterface
{
    /**
     * Delivers the message; false when the backend reported a failure.
     * Implementations must not throw for ordinary delivery problems.
     */
    public function send(Message $message): bool;
}
