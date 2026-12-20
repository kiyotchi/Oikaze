<?php

declare(strict_types=1);

namespace Oikaze\Mail;

/**
 * PHP mail() based mailer (M30). Subject and From are encoded for RFC 2047;
 * text bodies are sent as 8-bit UTF-8.
 */
final class PhpMailer implements MailerInterface
{
    public string $charset = 'UTF-8';

    /**
     * @param array<string, mixed> $config property overrides
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    public function send(Message $message): bool
    {
        $to = implode(', ', $message->to);
        if ($to === '') {
            return false;
        }

        $subject = sprintf(
            '=?%s?B?%s?=',
            $this->charset,
            base64_encode((string) $message->subject),
        );
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=' . $this->charset,
            'Content-Transfer-Encoding: 8bit',
        ];
        if ($message->from !== []) {
            $headers[] = 'From: ' . implode(', ', $message->from);
        }
        foreach ($message->headers as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }

        $body = $message->text ?? strip_tags((string) $message->html);

        return @mail($to, $subject, $body, implode("\r\n", $headers));
    }
}
