<?php

declare(strict_types=1);

namespace Oikaze\Behaviors;

use Oikaze\Base\Behavior;
use Oikaze\Db\ActiveRecord;
use Oikaze\Events\Event;

/**
 * Generates a URL-friendly slug from a source attribute (M22).
 *
 *   public function behaviors(): array
 *   {
 *       return [
 *           SluggableBehavior::class => [
 *               'class' => SluggableBehavior::class,
 *               'attribute' => 'slug',
 *               'sourceAttribute' => 'title',
 *               'ensureUnique' => true,
 *           ],
 *       ];
 *   }
 */
final class SluggableBehavior extends Behavior
{
    /** target attribute to receive the slug */
    public string $attribute = 'slug';

    /** source attribute to slugify */
    public string $sourceAttribute = 'title';

    public string $separator = '-';

    /** append -2, -3, ... when the slug already exists in the table */
    public bool $ensureUnique = false;

    /** @return array<string, string> */
    public function events(): array
    {
        return [
            'beforeInsert' => 'beforeInsert',
            'beforeUpdate' => 'beforeUpdate',
        ];
    }

    public function beforeInsert(Event $event): void
    {
        $this->generate($event, true);
    }

    public function beforeUpdate(Event $event): void
    {
        $this->generate($event, false);
    }

    public function slugify(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($transliterated) && $transliterated !== '') {
                $value = $transliterated;
            }
        }
        $value = strtolower($value);
        $slug = (string) preg_replace('/[^a-z0-9]+/', $this->separator, $value);
        $trimmed = trim($slug, $this->separator);

        return $trimmed === '' ? '' : $trimmed;
    }

    private function generate(Event $event, bool $insert): void
    {
        $owner = $this->owner instanceof ActiveRecord ? $this->owner : $event->sender;
        if (!$owner instanceof ActiveRecord) {
            return;
        }
        if (!$owner->hasAttribute($this->attribute) || !$owner->hasAttribute($this->sourceAttribute)) {
            return;
        }

        if ($insert) {
            $current = $owner->getAttributeValue($this->attribute);
            if ($current !== null && $current !== '') {
                return; // respect a manually provided slug on insert
            }
        } else {
            if ($owner->isDirty($this->attribute)) {
                return; // user changed the slug explicitly
            }
            if (!$owner->isDirty($this->sourceAttribute)) {
                return; // nothing to regenerate
            }
        }

        $source = $owner->getAttributeValue($this->sourceAttribute);
        if (!is_string($source) && !is_int($source) && !is_float($source)) {
            return;
        }

        $slug = $this->slugify((string) $source);
        if ($slug === '') {
            return;
        }
        if ($this->ensureUnique) {
            $slug = $this->uniqueSlug($owner, $slug);
        }
        $owner->setAttribute($this->attribute, $slug);
    }

    private function uniqueSlug(ActiveRecord $owner, string $slug): string
    {
        $base = $slug;
        $counter = 2;
        while ($this->slugExists($owner, $slug)) {
            $slug = $base . $this->separator . $counter;
            $counter++;
            if ($counter > 10000) {
                break;
            }
        }

        return $slug;
    }

    private function slugExists(ActiveRecord $owner, string $slug): bool
    {
        $class = $owner::class;
        $query = $class::find()->where([$this->attribute => $slug]);
        if (!$owner->isNewRecord() && $owner->hasPrimaryKey()) {
            $pk = $class::primaryKey();
            if ($pk !== []) {
                $query->andWhere(['!=', $pk[0], $owner->getPrimaryKey()]);
            }
        }

        return $query->exists();
    }
}
