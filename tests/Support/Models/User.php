<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\ActiveQuery;

final class User extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'users';
    }

    public function rules(): array
    {
        return [
            [['name', 'email'], 'required'],
            ['email', 'email'],
            ['email', 'unique'],
            ['status', 'integer'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['name' => 'お名前', 'email' => 'メールアドレス'];
    }

    public function getPosts(): ActiveQuery
    {
        return $this->hasMany(Post::class, ['user_id' => 'id']);
    }
}
