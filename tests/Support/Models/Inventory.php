<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;

/**
 * M27 test model with an optimistic lock version column.
 */
final class Inventory extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'inventories';
    }

    public function rules(): array
    {
        return [
            ['name', 'string', 'max' => 100],
            [['quantity', 'version'], 'integer'],
        ];
    }

    protected function optimisticLock(): ?string
    {
        return 'version';
    }
}
