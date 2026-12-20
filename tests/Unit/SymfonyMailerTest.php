<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Mail\Message;
use Oikaze\Mail\SymfonyMailer;
use Oikaze\Tests\Support\ArrayLogger;
use Oikaze\Testing\TestCase as OikazeTestCase;
use Symfony\Component\Mime\Email;

/**
 * M54: Symfony Mailer adapter — Message→Email mapping, lazy transport
 * construction and the non-throwing delivery contract.
 */
final class SymfonyMailerTest extends OikazeTestCase
{
    public function testMapsAddressesAndSubject(): void
    {
        $message = (new Message())
            ->from('no-reply@example.com', 'team@example.com')
            ->to('user@example.com', 'other@example.com')
            ->cc('copy@example.com')
            ->bcc('hidden@example.com')
            ->subject('Hello');
        $email = SymfonyMailer::toSymfonyEmail($message);

        self::assertSame(['no-reply@example.com', 'team@example.com'],
            $this->addresses($email, 'From'));
        self::assertSame(['user@example.com', 'other@example.com'],
            $this->addresses($email, 'To'));
        self::assertSame(['copy@example.com'], $this->addresses($email, 'Cc'));
        self::assertSame(['hidden@example.com'], $this->addresses($email, 'Bcc'));
        self::assertSame('Hello', $email->getSubject());
    }

    public function testMapsTextAndHtmlBody(): void
    {
        $email = SymfonyMailer::toSymfonyEmail(
            (new Message())->text('plain')->html('<p>rich</p>'),
        );
        self::assertSame('plain', $email->getTextBody());
        self::assertSame('<p>rich</p>', $email->getHtmlBody());

        self::assertSame('html only', SymfonyMailer::toSymfonyEmail(
            (new Message())->html('html only'),
        )->getHtmlBody());

        self::assertSame('text only', SymfonyMailer::toSymfonyEmail(
            (new Message())->text('text only'),
        )->getTextBody());

        // bodyless message must still produce a valid body part
        self::assertSame('', SymfonyMailer::toSymfonyEmail(new Message())->getTextBody());
    }

    public function testMapsAttachmentsAndHeaders(): void
    {
        $message = (new Message())
            ->attachData('csv,data', 'table.csv', 'text/csv')
            ->header('Reply-To', 'help@example.com');
        $email = SymfonyMailer::toSymfonyEmail($message);

        self::assertCount(1, $email->getAttachments());
        self::assertSame('table.csv', $email->getAttachments()[0]->getFilename());
        self::assertSame('text/csv', $email->getAttachments()[0]->getContentType());
        self::assertSame('help@example.com', $email->getHeaders()->get('Reply-To')->getBodyAsString());
    }

    public function testSendsThroughNullTransport(): void
    {
        $mailer = new SymfonyMailer('null://null');
        self::assertTrue($mailer->send(
            (new Message('user@example.com', 'Hi', 'plain body'))->from('no-reply@example.com'),
        ));
    }

    public function testInvalidDsnReturnsFalseAndLogs(): void
    {
        $logger = new ArrayLogger();
        $mailer = new SymfonyMailer('not-a-scheme://x', $logger);

        self::assertFalse($mailer->send(
            (new Message('user@example.com', 'Hi', 'plain body'))->from('no-reply@example.com'),
        ));
        self::assertTrue($logger->hasLevel('error'));
    }

    public function testEmptyFromReturnsFalseAndLogs(): void
    {
        $logger = new ArrayLogger();
        $mailer = new SymfonyMailer('null://null', $logger);

        self::assertFalse($mailer->send(new Message('user@example.com', 'Hi', 'body')));
        self::assertTrue($logger->hasLevel('error'));

        $entries = array_values(array_filter(
            $logger->entries,
            static fn (array $entry): bool => ($entry[2]['category'] ?? '') === 'mail',
        ));
        self::assertNotSame([], $entries);
    }

    public function testMultiDsnBuildsFailoverTransport(): void
    {
        $logger = new ArrayLogger();
        // SMTP is unreachable; the failover transport must fall through to null://
        $mailer = new SymfonyMailer('failover(smtp://127.0.0.1:1 null://null)', $logger);

        self::assertTrue($mailer->send(
            (new Message('user@example.com', 'Hi', 'plain body'))->from('no-reply@example.com'),
        ));
    }

    /**
     * @return list<string>
     */
    private function addresses(Email $email, string $headerName): array
    {
        $result = [];
        foreach ($email->getHeaders()->all($headerName) as $header) {
            foreach ($header->getAddresses() as $mailbox) {
                $result[] = $mailbox->getAddress();
            }
        }

        return $result;
    }
}
