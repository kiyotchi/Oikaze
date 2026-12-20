<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * Flash message storage shared by SessionStoreInterface implementations (M23).
 *
 * Lifecycle:
 *   request N   setFlash('notice', 'Saved')   → stored in the "new" bucket
 *   request N+1 advanceFlashes()              → "new" becomes "available"; readable
 *   request N+2 advanceFlashes()              → previous "available" is dropped
 *
 * Flashes set in the current request are also readable immediately from the
 * same session instance (getFlash()/getAllFlashes() merge both buckets).
 */
trait FlashTrait
{
    private const FLASH_AVAILABLE_KEY = '__flash_available';

    private const FLASH_NEW_KEY = '__flash_new';

    abstract public function get(string $key, mixed $default = null): mixed;

    abstract public function set(string $key, mixed $value): void;

    abstract public function remove(string $key): void;

    public function setFlash(string $key, mixed $value): void
    {
        $new = $this->get(self::FLASH_NEW_KEY, []);
        if (!is_array($new)) {
            $new = [];
        }
        $new[$key] = $value;
        $this->set(self::FLASH_NEW_KEY, $new);
    }

    public function getFlash(string $key, mixed $default = null, bool $delete = false): mixed
    {
        $new = $this->get(self::FLASH_NEW_KEY, []);
        if (is_array($new) && array_key_exists($key, $new)) {
            $value = $new[$key];
            if ($delete) {
                unset($new[$key]);
                $this->set(self::FLASH_NEW_KEY, $new);
            }

            return $value;
        }

        $available = $this->get(self::FLASH_AVAILABLE_KEY, []);
        if (is_array($available) && array_key_exists($key, $available)) {
            $value = $available[$key];
            if ($delete) {
                unset($available[$key]);
                $this->set(self::FLASH_AVAILABLE_KEY, $available);
            }

            return $value;
        }

        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAllFlashes(bool $delete = false): array
    {
        $available = $this->get(self::FLASH_AVAILABLE_KEY, []);
        $new = $this->get(self::FLASH_NEW_KEY, []);
        $available = is_array($available) ? $available : [];
        $new = is_array($new) ? $new : [];

        $all = array_merge($available, $new);
        if ($delete) {
            $this->remove(self::FLASH_AVAILABLE_KEY);
            $this->remove(self::FLASH_NEW_KEY);
        }

        return $all;
    }

    public function hasFlash(string $key): bool
    {
        $new = $this->get(self::FLASH_NEW_KEY, []);
        if (is_array($new) && array_key_exists($key, $new)) {
            return true;
        }
        $available = $this->get(self::FLASH_AVAILABLE_KEY, []);

        return is_array($available) && array_key_exists($key, $available);
    }

    public function removeFlash(string $key): void
    {
        foreach ([self::FLASH_AVAILABLE_KEY, self::FLASH_NEW_KEY] as $bucketKey) {
            $bucket = $this->get($bucketKey, []);
            if (is_array($bucket) && array_key_exists($key, $bucket)) {
                unset($bucket[$key]);
                $this->set($bucketKey, $bucket);
            }
        }
    }

    /**
     * Advances the flash lifecycle; call once at the start of every request.
     */
    public function advanceFlashes(): void
    {
        $new = $this->get(self::FLASH_NEW_KEY, []);
        $new = is_array($new) ? $new : [];
        if ($new === []) {
            $this->remove(self::FLASH_AVAILABLE_KEY);
            $this->remove(self::FLASH_NEW_KEY);

            return;
        }
        $this->set(self::FLASH_AVAILABLE_KEY, $new);
        $this->remove(self::FLASH_NEW_KEY);
    }
}
