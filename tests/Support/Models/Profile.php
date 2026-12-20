<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveQuery;
use Oikaze\Db\ActiveRecord;

final class Profile extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'profiles';
    }

    public function rules(): array
    {
        return [];
    }

    public function getAuthor(): ActiveQuery
    {
        return $this->hasOne(Author::class, ['id' => 'author_id']);
    }
}
