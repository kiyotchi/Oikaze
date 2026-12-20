<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * Base class for component behaviors (M22, Yii2-style).
 *
 * A behavior can expose public properties or getXxx()/setXxx() accessors and
 * public methods, which are delegated from the owner Component via __get() /
 * __set() / __call(). Event handlers declared in events() are registered on
 * the owner when the behavior is attached.
 */
abstract class Behavior extends Component
{
    public ?Component $owner = null;

    /**
     * Event handlers to attach to the owner:
     * `event name => method name (on this behavior) | callable`.
     *
     * @return array<string, string|callable>
     */
    public function events(): array
    {
        return [];
    }

    public function attach(Component $owner): void
    {
        $this->owner = $owner;
    }

    public function detach(): void
    {
        $this->owner = null;
    }

    public function canGetProperty(string $name): bool
    {
        if (method_exists($this, 'get' . ucfirst($name))) {
            return true;
        }
        if (!property_exists($this, $name)) {
            return false;
        }
        $property = new \ReflectionProperty($this, $name);

        return $property->isPublic() && !$property->isStatic();
    }

    public function canSetProperty(string $name): bool
    {
        if (method_exists($this, 'set' . ucfirst($name))) {
            return true;
        }
        if (!property_exists($this, $name)) {
            return false;
        }
        $property = new \ReflectionProperty($this, $name);

        return $property->isPublic() && !$property->isStatic() && !$property->isReadOnly();
    }

    public function hasMethod(string $name): bool
    {
        return method_exists($this, $name) && is_callable([$this, $name]);
    }
}
