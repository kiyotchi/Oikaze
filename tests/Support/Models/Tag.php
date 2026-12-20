<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;

final class Tag extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'tags';
    }

    public function rules(): array
    {
        return [];
    }
}
