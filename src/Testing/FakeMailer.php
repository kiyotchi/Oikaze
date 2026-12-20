<?php

declare(strict_types=1);

namespace Oikaze\Testing;

use Oikaze\Mail\Message;

/**
 * Recording mailer fake (M41): nothing leaves the process, every message is
 * inspectable.
 *
 *   $mail = $this->fakeMail();
 *   ... action that sends mail ...
 *   $mail->assertSentTo('user@example.com');
 *   $mail->assertSubjectContains('password reset');
 */
final class FakeMailer implements \Oikaze\Mail\MailerInterface
{
    /** @var list<Message> */
    public array $sentMessages = [];

    public function send(Message $message): bool
    {
        $this->sentMessages[] = $message;

        return true;
    }

    /** @return list<Message> messages addressed to $email */
    public function messagesTo(string $email): array
    {
        return array_values(array_filter(
            $this->sentMessages,
            static fn (Message $m): bool => in_array($email, $m->to, true),
        ));
    }

    public function assertNothingSent(): void
    {
        \PHPUnit\Framework\Assert::assertSame(
            [],
            $this->sentMessages,
            'Expected no mail to be sent.',
        );
    }

    public function assertSentTo(string $email, int $count = 1, ?callable $filter = null): void
    {
        $messages = $this->messagesTo($email);
        if ($filter !== null) {
            $messages = array_values(array_filter($messages, $filter));
        }
        \PHPUnit\Framework\Assert::assertSame(
            $count,
            count($messages),
            'Expected mail to ' . $email . ($filter !== null ? ' (filtered)' : '') . '. Sent: '
            . count($this->sentMessages) . ' message(s) in total.',
        );
    }

    public function assertSubjectContains(string $needle): void
    {
        foreach ($this->sentMessages as $message) {
            if ($message->subject !== null && str_contains($message->subject, $needle)) {
                return;
            }
        }

        \PHPUnit\Framework\Assert::fail(
            'No sent message has a subject containing "' . $needle . '". Subjects: '
            . implode(', ', array_map(static fn (Message $m): string => (string) $m->subject, $this->sentMessages)),
        );
    }

    public function assertBodyContains(string $needle): void
    {
        foreach ($this->sentMessages as $message) {
            if (str_contains((string) $message->text, $needle)
                || str_contains((string) $message->html, $needle)) {
                return;
            }
        }

        \PHPUnit\Framework\Assert::fail('No sent message body contains "' . $needle . '".');
    }
}
