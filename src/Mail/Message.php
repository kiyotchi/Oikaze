<?php

declare(strict_types=1);

namespace Oikaze\Mail;

/**
 * Value object for outgoing mail (M30). Fluent builder:
 *
 *   $message = (new Message())
 *       ->from('no-reply@example.com')
 *       ->to('user@example.com')
 *       ->subject('Hello')
 *       ->text('plain body')
 *       ->html('<p>HTML body</p>');
 */
final class Message
{
    /** @var list<string> */
    public array $from = [];

    /** @var list<string> */
    public array $to = [];

    /** @var list<string> */
    public array $cc = [];

    /** @var list<string> */
    public array $bcc = [];

    public ?string $subject = null;

    public ?string $text = null;

    public ?string $html = null;

    /** @var list<array{name: string, content: string, type: string}> */
    public array $attachments = [];

    /** @var array<string, string> extra headers, e.g. ['Reply-To' => 'help@example.com'] */
    public array $headers = [];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(?string $to = null, ?string $subject = null, ?string $text = null, array $headers = [])
    {
        if ($to !== null) {
            $this->to[] = $to;
        }
        $this->subject = $subject;
        $this->text = $text;
        $this->headers = $headers;
    }

    public function from(string ...$addresses): self
    {
        foreach ($addresses as $address) {
            $this->assertNoCrlf($address, 'from');
            $this->from[] = $address;
        }

        return $this;
    }

    /** 監査修正: ユーザー入力のアドレス経路でのヘッダインジェクション(\r\n)を防ぐ */
    private function assertNoCrlf(string $value, string $field): void
    {
        if (strpbrk($value, "\r\n") !== false) {
            throw new \InvalidArgumentException("Illegal characters in \"$field\" header value.");
        }
    }

    public function to(string ...$addresses): self
    {
        foreach ($addresses as $address) {
            $this->assertNoCrlf($address, 'to');
            $this->to[] = $address;
        }

        return $this;
    }

    public function cc(string ...$addresses): self
    {
        foreach ($addresses as $address) {
            $this->assertNoCrlf($address, 'cc');
            $this->cc[] = $address;
        }

        return $this;
    }

    public function bcc(string ...$addresses): self
    {
        foreach ($addresses as $address) {
            $this->assertNoCrlf($address, 'bcc');
            $this->bcc[] = $address;
        }

        return $this;
    }

    public function subject(string $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function text(string $body): self
    {
        $this->text = $body;

        return $this;
    }

    public function html(string $body): self
    {
        $this->html = $body;

        return $this;
    }

    /**
     * Attaches a file (content is loaded at call time).
     */
    public function attach(string $path, ?string $displayName = null, string $contentType = 'application/octet-stream'): self
    {
        $content = (string) file_get_contents($path);

        return $this->attachData($content, $displayName ?? basename($path), $contentType);
    }

    public function attachData(string $content, string $name, string $contentType = 'application/octet-stream'): self
    {
        $this->attachments[] = ['name' => $name, 'content' => $content, 'type' => $contentType];

        return $this;
    }

    public function header(string $name, string $value): self
    {
        $this->assertNoCrlf($name, 'header name');
        $this->assertNoCrlf($value, 'header');
        $this->headers[$name] = $value;

        return $this;
    }
}
