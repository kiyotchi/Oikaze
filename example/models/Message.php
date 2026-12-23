<?php

declare(strict_types=1);

namespace Example\models;

use Oikaze\Db\ActiveRecord;

class Message extends ActiveRecord // SearchModel 継承のため final にしない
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
            ['status', 'in', 'range' => ['draft', 'published']],
            ['is_public', 'boolean'],
            ['created_at', 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['author' => '投稿者', 'body' => '本文', 'status' => '状態', 'is_public' => '公開', 'created_at' => '作成日時'];
    }
}
