<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\StreamInterface;

/**
 * A read-only PSR-7 stream fed by a generator (for SSE / streaming responses).
 * Each string the generator yields becomes available via read().
 */
final class CallbackStream implements StreamInterface
{
    private ?\Generator $generator;

    private string $buffer = '';

    private bool $eof = false;

    /** @param \Generator<int, string> $generator */
    public function __construct(\Generator $generator)
    {
        $this->generator = $generator;
    }

    public function __toString(): string
    {
        $out = '';
        while (!$this->eof()) {
            $out .= (string) $this->read(65536);
        }

        return $out;
    }

    public function close(): void
    {
        $this->generator = null;
    }

    public function detach()
    {
        $this->generator = null;

        return null;
    }

    public function getSize(): ?int
    {
        return null; // unknown until the generator completes
    }

    public function tell(): int
    {
        throw new \RuntimeException('CallbackStream is not seekable.');
    }

    public function eof(): bool
    {
        if ($this->eof) {
            return true;
        }

        return $this->buffer === '' && $this->generator === null;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        throw new \RuntimeException('CallbackStream is not seekable.');
    }

    public function rewind(): void
    {
        throw new \RuntimeException('CallbackStream is not rewindable.');
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function write(string $string): int
    {
        throw new \RuntimeException('CallbackStream is read-only.');
    }

    public function isReadable(): bool
    {
        return $this->generator !== null || $this->buffer !== '';
    }

    public function read(int $length): string
    {
        if ($this->eof()) {
            return '';
        }

        while (strlen($this->buffer) < $length) {
            if ($this->generator === null) {
                break;
            }
            $next = $this->generator->current();
            $this->generator->next();
            if ($next === null || $next === false) {
                $this->generator = null;
                break;
            }
            $this->buffer .= (string) $next;
        }

        if ($this->buffer === '') {
            $this->eof = true;

            return '';
        }

        // byte-based slicing: mb_* treats the buffer as characters, which mis-sizes
        // chunks for multi-byte content (監査修正)
        $chunk = substr($this->buffer, 0, max(1, $length));
        $this->buffer = substr($this->buffer, strlen($chunk));

        $this->eof = $this->buffer === '' && $this->generator === null;

        return $chunk;
    }

    public function getContents(): string
    {
        return $this->read(1024 * 1024);
    }

    public function getMetadata(?string $key = null)
    {
        $metadata = ['stream_type' => 'callback', 'seekable' => false, 'readable' => true, 'writable' => false];

        return $key === null ? $metadata : ($metadata[$key] ?? null);
    }
}
