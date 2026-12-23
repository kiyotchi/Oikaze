<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;

final class Revision extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'revisions';
    }

    public function rules(): array
    {
        return [
            ['label', 'required'],
            ['label', 'string', 'max' => 120],
        ];
    }

    /** M27 optimistic locking exercised through GridEditTrait (409). */
    protected function optimisticLock(): ?string
    {
        return 'version';
    }
}
