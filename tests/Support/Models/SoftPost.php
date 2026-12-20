<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;
use Oikaze\Db\SoftDeletes;

/**
 * M43 test model with the SoftDeletes trait.
 */
final class SoftPost extends ActiveRecord
{
    use SoftDeletes;

    public static function tableName(): string
    {
        return 'soft_posts';
    }

    public function rules(): array
    {
        return [['title', 'string', 'max' => 120]];
    }
}
