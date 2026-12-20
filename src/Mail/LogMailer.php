<?php

declare(strict_types=1);

namespace Oikaze\Mail;

use Psr\Log\LoggerInterface;

/**
 * PSR-3 backed mailer (M30): mail bodies go to the log (default file logger /
 * StreamTarget) instead of the network. The default Oikaze mailer — works in
 * tests and never loses messages:
 *
 *   $mailer = new LogMailer($logger);
 *   $mailer->send((new Message('a@b.c', 'Hi'))->text('body'));
 *
 * @property list<Message> $sentMessages every accepted message (assertions)
 */
final class LogMailer implements MailerInterface
{
    /** @var list<Message> */
    public array $sentMessages = [];

    public function __construct(public ?LoggerInterface $logger = null)
    {
    }

    public function send(Message $message): bool
    {
        $this->sentMessages[] = $message;
        $this->logger?->info('mail sent', [
            'category' => 'mail',
            'from' => implode(',', $message->from),
            'to' => implode(',', $message->to),
            'subject' => $message->subject,
        ]);

        return true;
    }
}
