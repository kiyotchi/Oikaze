<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Behaviors\BlameableBehavior;
use Oikaze\Behaviors\SluggableBehavior;
use Oikaze\Behaviors\TimestampBehavior;
use Oikaze\Db\ActiveRecord;

/**
 * M22 fixture: ActiveRecord with Timestamp / Sluggable / Blameable behaviors.
 */
final class Article extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'articles';
    }

    public function rules(): array
    {
        return [];
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            [
                'class' => SluggableBehavior::class,
                'attribute' => 'slug',
                'sourceAttribute' => 'title',
                'ensureUnique' => true,
            ],
            [
                'class' => BlameableBehavior::class,
                'value' => 42,
            ],
        ];
    }
}
