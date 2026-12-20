<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * In-memory session store for tests and CLI usage; no PHP session involved.
 */
final class ArraySession implements SessionStoreInterface
{
    use FlashTrait;

    /** @var array<string, mixed> */
    public array $values = [];

    public bool $started = false;

    private string $id;

    private bool $regenerated = false;

    public function __construct(
        public string $sessionName = 'OIKAZETEST',
    ) {
        $this->id = 'sess-' . bin2hex(random_bytes(8));
    }

    public function start(): void
    {
        $this->started = true;
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function regenerate(bool $deleteOldSession = true): bool
    {
        $this->id = 'sess-' . bin2hex(random_bytes(8));
        $this->regenerated = true;

        return true;
    }

    public function regenerated(): bool
    {
        return $this->regenerated;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function remove(string $key): void
    {
        unset($this->values[$key]);
    }

    public function clear(): void
    {
        $this->values = [];
    }

    public function destroy(): void
    {
        $this->values = [];
        $this->started = false;
    }

    public function name(): string
    {
        return $this->sessionName;
    }
}
