<?php

declare(strict_types=1);

namespace Oikaze\Auth;

/**
 * Web login identity (Yii2-compatible shape).
 */
interface IdentityInterface
{
    /**
     * @param int|string $id
     */
    public static function findIdentity(int|string $id): ?static;

    /**
     * API token lookup.
     */
    public static function findIdentityByToken(string $token, ?string $type = null): ?static;

    public function getId(): int|string;

    public function getAuthKey(): ?string;

    public function validateAuthKey(string $authKey): bool;
}
