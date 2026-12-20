<?php

declare(strict_types=1);

namespace Oikaze\Auth;

use Oikaze\Db\ActiveRecord;

/**
 * Makes an ActiveRecord usable as an identity (expects an auth_key column).
 */
trait IdentityTrait
{
    public function getAuthKey(): ?string
    {
        $key = $this->getAttribute('auth_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    public function validateAuthKey(string $authKey): bool
    {
        $key = $this->getAuthKey();

        return $key !== null && hash_equals($key, $authKey);
    }

    /**
     * Regenerates (and persists) a fresh auth key; call when
     * password changes / on suspicion.
     */
    public function regenerateAuthKey(): void
    {
        $this->setAttribute('auth_key', bin2hex(random_bytes(32)));
        $this->save();
    }
}
// IdentityTrait: attach to an ActiveRecord subclass that has an auth_key column.