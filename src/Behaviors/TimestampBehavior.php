<?php

declare(strict_types=1);

namespace Oikaze\Behaviors;

use Oikaze\Base\Behavior;
use Oikaze\Db\ActiveRecord;
use Oikaze\Events\Event;

/**
 * Sets created_at / updated_at automatically on insert and update (M22).
 *
 *   public function behaviors(): array
 *   {
 *       return [TimestampBehavior::class];
 *   }
 */
final class TimestampBehavior extends Behavior
{
    public ?string $createdAtAttribute = 'created_at';

    public ?string $updatedAtAttribute = 'updated_at';

    public string $format = 'Y-m-d H:i:s';

    /**
     * Fixed value (string / DateTimeInterface / int timestamp) or a callable
     * receiving the event and returning one of those; null = current time.
     */
    public mixed $value = null;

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
        $this->touch($event, true);
    }

    public function beforeUpdate(Event $event): void
    {
        $this->touch($event, false);
    }

    private function touch(Event $event, bool $insert): void
    {
        $owner = $this->owner instanceof ActiveRecord ? $this->owner : $event->sender;
        if (!$owner instanceof ActiveRecord) {
            return;
        }

        $value = $this->timestampValue($event);
        if ($insert && $this->createdAtAttribute !== null && $this->createdAtAttribute !== ''
            && $owner->hasAttribute($this->createdAtAttribute)
        ) {
            $owner->setAttribute($this->createdAtAttribute, $value);
        }
        if ($this->updatedAtAttribute !== null && $this->updatedAtAttribute !== ''
            && $owner->hasAttribute($this->updatedAtAttribute)
        ) {
            $owner->setAttribute($this->updatedAtAttribute, $value);
        }
    }

    private function timestampValue(Event $event): string
    {
        $value = $this->value;
        if (is_callable($value)) {
            $value = $value($event);
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format($this->format);
        }
        if (is_int($value)) {
            return date($this->format, $value);
        }
        if (is_string($value) && $value !== '') {
            return $value;
        }

        return date($this->format);
    }
}
