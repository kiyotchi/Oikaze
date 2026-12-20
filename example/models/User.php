<?php

declare(strict_types=1);

namespace Example\models;

use Oikaze\Auth\IdentityInterface;
use Oikaze\Auth\IdentityTrait;
use Oikaze\Db\ActiveRecord;

final class User extends ActiveRecord implements IdentityInterface
{
    use IdentityTrait;

    public static function tableName(): string
    {
        return 'users';
    }

    public function rules(): array
    {
        return [
            [['name', 'email', 'password_hash'], 'required'],
            ['email', 'email'],
            ['name', 'string', 'max' => 100],
            ['auth_key', 'safe'],
        ];
    }

    public static function findIdentity(int|string $id): ?static
    {
        return static::findOne((int) $id);
    }

    /**
     * API token auth: users table has no token column in the example;
     * add one (e.g. `api_token`) and look it up here.
     */
    public static function findIdentityByToken(string $token, ?string $type = null): ?static
    {
        return null;
    }

    public function getId(): int|string
    {
        return $this->id;
    }
}
