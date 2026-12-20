<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveQuery;
use Oikaze\Db\ActiveRecord;

final class Book extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'books';
    }

    public function rules(): array
    {
        return [];
    }

    public function getAuthor(): ActiveQuery
    {
        return $this->hasOne(Author::class, ['id' => 'author_id']);
    }

    public function getTags(): ActiveQuery
    {
        return $this->hasMany(Tag::class, ['id' => 'tag_id'])
            ->viaTable('book_tag', ['book_id' => 'id']);
    }

    public function getActiveTags(): ActiveQuery
    {
        return $this->hasMany(Tag::class, ['id' => 'tag_id'])
            ->viaTable('book_tag', ['book_id' => 'id'], ['book_tag.active' => 1]);
    }
}
