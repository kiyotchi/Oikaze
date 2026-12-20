<?php

declare(strict_types=1);

namespace Oikaze\Behaviors;

use Oikaze\Auth\User;
use Oikaze\Base\Behavior;
use Oikaze\Db\ActiveRecord;
use Oikaze\Events\Event;

/**
 * Sets created_by / updated_by to the current authenticated user id (M22).
 *
 * Configure `user` with the Auth\User component, or `value` with a fixed id
 * or a callable receiving the event.
 */
final class BlameableBehavior extends Behavior
{
    public string $createdByAttribute = 'created_by';

    public string $updatedByAttribute = 'updated_by';

    /** fixed user id or callable(Event): mixed; takes precedence over $user */
    public mixed $value = null;

    public ?User $user = null;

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
        $this->blame($event, true);
    }

    public function beforeUpdate(Event $event): void
    {
        $this->blame($event, false);
    }

    private function blame(Event $event, bool $insert): void
    {
        $owner = $this->owner instanceof ActiveRecord ? $this->owner : $event->sender;
        if (!$owner instanceof ActiveRecord) {
            return;
        }

        $userId = $this->userId($event);
        if ($userId === null) {
            return;
        }

        if ($insert && $owner->hasAttribute($this->createdByAttribute)) {
            $owner->setAttribute($this->createdByAttribute, $userId);
        }
        if ($owner->hasAttribute($this->updatedByAttribute)) {
            $owner->setAttribute($this->updatedByAttribute, $userId);
        }
    }

    private function userId(Event $event): mixed
    {
        $value = $this->value;
        if (is_callable($value)) {
            return $value($event);
        }
        if ($value !== null) {
            return $value;
        }
        if ($this->user !== null) {
            return $this->user->getId();
        }

        return null;
    }
}
