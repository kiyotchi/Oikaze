<?php

declare(strict_types=1);

namespace Oikaze\Mail;

use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;

/**
 * Symfony Mailer backed mailer (M54): full SMTP/Sendmail and commercial
 * transport support (SES, Postmark, Mailgun, Brevo, ...) plus MIME
 * attachments and multipart/alternative, behind the framework contract
 * {@see MailerInterface}:
 *
 *   $mailer = new SymfonyMailer('smtp://localhost:1025'); // Mailpit
 *   $mailer->send((new Message('a@b.c', 'Hi'))->from('no-reply@example.com')
 *       ->text('body')->attachData($csv, 'a.csv'));
 *
 * The transport is built lazily on first send() from the DSN. Delivery errors
 * (including an invalid DSN or an unreachable server) are returned as `false`
 * plus an error log entry, never thrown — the contract requires no throwing
 * for ordinary delivery problems. Failover / round-robin is expressed inside
 * the DSN itself, e.g. `'failover(smtp://mx1.example.com smtp://mx2.example.com)'`.
 */
final class SymfonyMailer implements MailerInterface
{
    public ?LoggerInterface $logger = null;

    private ?TransportInterface $transport = null;

    public function __construct(
        private string $dsn = 'null://null',
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger;
    }

    public function send(Message $message): bool
    {
        if ($message->from === []) {
            $this->logger?->error('mail not sent: From address is required', [
                'category' => 'mail',
            ]);

            return false;
        }

        try {
            $this->mailer()->send(self::toSymfonyEmail($message));
        } catch (\Throwable $exception) {
            // TransportExceptionInterface and transport construction failures
            // (bad DSN, unreachable server, ...) both land here
            $this->logger?->error('mail delivery failed: ' . $exception->getMessage(), [
                'category' => 'mail',
            ]);

            return false;
        }

        return true;
    }

    /**
     * Maps the framework `Message` onto Symfony's `Email` per the M54 design
     * (both text+html become a multipart/alternative; null bodies fall back to
     * an empty text part so no transport ever sees a bodyless message).
     */
    public static function toSymfonyEmail(Message $message): Email
    {
        $email = new Email();
        foreach ($message->from as $address) {
            $email->addFrom($address);
        }
        foreach ($message->to as $address) {
            $email->addTo($address);
        }
        foreach ($message->cc as $address) {
            $email->addCc($address);
        }
        foreach ($message->bcc as $address) {
            $email->addBcc($address);
        }
        if ($message->subject !== null) {
            $email->subject($message->subject);
        }
        if ($message->text !== null && $message->html !== null) {
            $email->text($message->text)->html($message->html);
        } elseif ($message->html !== null) {
            $email->html($message->html);
        } elseif ($message->text !== null) {
            $email->text($message->text);
        } else {
            $email->text('');
        }
        foreach ($message->attachments as $attachment) {
            $email->attach($attachment['content'], $attachment['name'], $attachment['type']);
        }
        foreach ($message->headers as $name => $value) {
            // addHeader() (not addTextHeader()): Mailbox headers such as
            // Reply-To must be parsed as an address list or Symfony throws
            $email->getHeaders()->addHeader($name, $value);
        }

        return $email;
    }

    private function mailer(): Mailer
    {
        $this->transport ??= Transport::fromDsn($this->dsn);

        return new Mailer($this->transport);
    }
}
