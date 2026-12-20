<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;

final class Message extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'messages';
    }

    public function rules(): array
    {
        return [
            [['author', 'body'], 'required'],
            ['author', 'string', 'max' => 120],
            ['body', 'string', 'max' => 2000],
            ['created_at', 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['author' => '投稿者', 'body' => '本文'];
    }
}
