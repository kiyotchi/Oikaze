<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\ActiveQuery;

final class Post extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'posts';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'title'], 'required'],
            ['title', 'string', 'max' => 200],
            ['published', 'boolean'],
        ];
    }

    public function getAuthor(): ActiveQuery
    {
        return $this->belongsTo(User::class, ['id' => 'user_id']);
    }
}
