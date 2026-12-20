<?php

declare(strict_types=1);

namespace Oikaze\Web;

/**
 * Cookie value object (M23) with Set-Cookie header serialization.
 */
final class Cookie
{
    /**
     * @param int|\DateTimeInterface|null $expires Unix timestamp or DateTime; null = session cookie
     * @param string $sameSite 'Lax' | 'Strict' | 'None' | '' (omit)
     */
    public function __construct(
        public readonly string $name,
        public readonly string $value = '',
        public readonly int|\DateTimeInterface|null $expires = null,
        public readonly string $path = '/',
        public readonly string $domain = '',
        public readonly bool $secure = false,
        public readonly bool $httpOnly = true,
        public readonly string $sameSite = 'Lax',
    ) {
        if ($name === '' || preg_match('/[=;,\s]/', $name) === 1) {
            throw new \InvalidArgumentException('Invalid cookie name "' . $name . '".');
        }
    }

    public function toHeaderValue(): string
    {
        $parts = [$this->name . '=' . rawurlencode($this->value)];

        if ($this->expires !== null) {
            $timestamp = $this->expires instanceof \DateTimeInterface ? $this->expires->getTimestamp() : $this->expires;
            $parts[] = 'Expires=' . gmdate('D, d M Y H:i:s \G\M\T', $timestamp);
        }
        if ($this->path !== '') {
            $parts[] = 'Path=' . $this->path;
        }
        if ($this->domain !== '') {
            $parts[] = 'Domain=' . $this->domain;
        }
        if ($this->secure) {
            $parts[] = 'Secure';
        }
        if ($this->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        if ($this->sameSite !== '') {
            $parts[] = 'SameSite=' . $this->sameSite;
        }

        return implode('; ', $parts);
    }

    public function __toString(): string
    {
        return $this->toHeaderValue();
    }
}
