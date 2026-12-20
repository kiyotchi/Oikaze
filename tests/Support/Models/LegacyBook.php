<?php

declare(strict_types=1);

namespace Oikaze\Tests\Support\Models;

use Oikaze\Db\ActiveRecord;

/**
 * Legacy-style relation getter returning a model directly (pre-M18 generated
 * format). Eager loading falls back to lazy access for such getters.
 */
final class LegacyBook extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'books';
    }

    public function rules(): array
    {
        return [];
    }

    public function getAuthor(): ?Author
    {
        $id = $this->getAttributeValue('author_id');
        if ($id === null) {
            return null;
        }
        $author = Author::find()->where(['id' => $id])->one();

        return $author instanceof Author ? $author : null;
    }
}
