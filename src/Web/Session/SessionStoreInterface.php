<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * Session-like storage used by the framework (backed by PHP sessions,
 * files, arrays or the DB).
 */
interface SessionStoreInterface
{
    public function start(): void;

    public function isStarted(): bool;

    public function id(): string;

    public function regenerate(bool $deleteOldSession = true): bool;

    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function has(string $key): bool;

    public function remove(string $key): void;

    public function clear(): void;

    public function destroy(): void;

    public function name(): string;

    // ---- flash messages (M23) --------------------------------------------

    public function setFlash(string $key, mixed $value): void;

    public function getFlash(string $key, mixed $default = null, bool $delete = false): mixed;

    /**
     * @return array<string, mixed>
     */
    public function getAllFlashes(bool $delete = false): array;

    public function hasFlash(string $key): bool;

    public function removeFlash(string $key): void;

    /** Advances the flash lifecycle at the start of each request. */
    public function advanceFlashes(): void;
}
