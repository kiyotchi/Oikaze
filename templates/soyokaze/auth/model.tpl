<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);



namespace %NS%;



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

        // add an api_token column and return the holder here for API auth

        return null;

    }



    public function getId(): int|string

    {

        return $this->id;

    }

}

