<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Base\Component;

/**
 * Plain identity fixture for User tests (without the AR-based IdentityTrait).
 */
final class FakeUser extends Component implements IdentityInterface
{
    public string $auth_key = '';

    public function __construct(
        public readonly string $idValue = '7',
        public readonly string $name = 'taro',
    ) {
    }

    /** @var array<string, FakeUser> */
    public static array $byId = [];

    public static function findIdentity(int|string $id): ?static
    {
        return self::$byId[(string) $id] ?? null;
    }

    public static function findIdentityByToken(string $token, ?string $type = null): ?static
    {
        return self::$byId[$token] ?? null;
    }

    public function getId(): int|string
    {
        return $this->idValue;
    }

    public function getAuthKey(): ?string
    {
        return $this->auth_key;
    }

    public function validateAuthKey(string $authKey): bool
    {
        return $this->auth_key !== '' && hash_equals($this->auth_key, $authKey);
    }
}
