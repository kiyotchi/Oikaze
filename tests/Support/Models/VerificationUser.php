<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\IdentityTrait;
use Oikaze\Db\ActiveRecord;

/**
 * M30 test identity with auth-flow columns (email verification / 2FA).
 */
final class VerificationUser extends ActiveRecord implements IdentityInterface
{
    use IdentityTrait;

    public static function tableName(): string
    {
        return 'verification_users';
    }

    public function rules(): array
    {
        return [
            [['name', 'email', 'password_hash'], 'required'],
            ['email', 'email'],
            ['name', 'string', 'max' => 120],
            ['auth_key', 'safe'],
        ];
    }

    public static function findIdentity(int|string $id): ?static
    {
        return static::findOne((int) $id);
    }

    public static function findIdentityByToken(string $token, ?string $type = null): ?static
    {
        return null;
    }

    public function getId(): int|string
    {
        return $this->id;
    }
}
