<?php

declare(strict_types=1);

namespace Oikaze\Cache;

/**
 * PSR-6 cache item. Pools create instances (hit/miss); callers may mutate via
 * set() / expiresAt() / expiresAfter() and pass the item back to save().
 */
final class CacheItem implements \Psr\Cache\CacheItemInterface
{
    private mixed $value = null;

    /** Unix timestamp after which the item is expired; null = never expires */
    private ?int $expiresAt = null;

    /**
     * @param (\Closure(): int)|null $clock clock used for relative TTLs (tests)
     */
    public function __construct(
        private readonly string $key,
        private bool $hit = false,
        mixed $value = null,
        private readonly ?\Closure $clock = null,
    ) {
        if ($hit) {
            $this->value = $value;
        }
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function get(): mixed
    {
        return $this->hit ? $this->value : null;
    }

    public function isHit(): bool
    {
        return $this->hit;
    }

    public function set(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function expiresAt(?\DateTimeInterface $expiration): static
    {
        $this->expiresAt = $expiration === null ? null : $expiration->getTimestamp();

        return $this;
    }

    public function expiresAfter(int|\DateInterval|null $time): static
    {
        if ($time === null) {
            $this->expiresAt = null;

            return $this;
        }
        if ($time instanceof \DateInterval) {
            $now = (new \DateTimeImmutable())->setTimestamp($this->now());
            $target = $now->add($time);
            $this->expiresAt = $target->getTimestamp();

            return $this;
        }

        $this->expiresAt = $this->now() + $time;

        return $this;
    }

    /**
     * @internal value to persist (even when the item was a miss before set()).
     */
    public function getRawValue(): mixed
    {
        return $this->value;
    }

    /**
     * @internal expiration timestamp (null = never expires).
     */
    public function getExpirationTimestamp(): ?int
    {
        return $this->expiresAt;
    }
}
