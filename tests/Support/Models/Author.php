<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveQuery;
use Oikaze\Db\ActiveRecord;

final class Author extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'authors';
    }

    public function rules(): array
    {
        return [];
    }

    public function attributeLabels(): array
    {
        return ['name' => '著者名'];
    }

    public function getProfile(): ActiveQuery
    {
        return $this->hasOne(Profile::class, ['author_id' => 'id']);
    }

    public function getBooks(): ActiveQuery
    {
        return $this->hasMany(Book::class, ['author_id' => 'id']);
    }
}
