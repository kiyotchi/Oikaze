<?php

declare(strict_types=1);

namespace Oikaze\Base;

use Oikaze\Events\Event;

/**
 * Base class for framework components.
 *
 * Provides Yii2-like pseudo properties (getter/setter methods are mapped to
 * properties), configuration application, event handling and behaviors.
 */
abstract class Component
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    /** @var array<string, Behavior> attached behaviors (name => behavior) */
    private array $attachedBehaviors = [];

    /** @var array<string, list<array{event: string, handler: callable}>> */
    private array $behaviorEventHandlers = [];

    private bool $behaviorsInitialized = false;

    /**
     * Returns the value of a component property (via `getXxx()`, the property
     * itself, or an attached behavior).
     */
    public function get(string $name): mixed
    {
        $getter = 'get' . ucfirst($name);

        if (method_exists($this, $getter)) {
            return $this->$getter();
        }

        if (property_exists($this, $name)) {
            $prop = new \ReflectionProperty($this, $name);
            if ($prop->isInitialized($this)) {
                return $prop->getValue($this);
            }

            return null;
        }

        foreach ($this->ensureBehaviors() as $behavior) {
            if ($behavior->canGetProperty($name)) {
                return $behavior->get($name);
            }
        }

        throw new UnknownPropertyException(static::class . " has no property \"$name\".");
    }

    /**
     * Sets the value of a component property (via `setXxx()`, public property,
     * event `on ...`, behavior `as ...` or an attached behavior).
     */
    public function set(string $name, mixed $value): static
    {
        $setter = 'set' . ucfirst($name);

        if (method_exists($this, $setter)) {
            $this->$setter($value);

            return $this;
        }

        if ($name === 'class') {
            return $this;
        }

        if (str_starts_with($name, 'on ')) {
            $this->on(substr($name, 3), $value);

            return $this;
        }

        if (str_starts_with($name, 'as ')) {
            /** @var Behavior|array<string, mixed>|string $value */
            $this->attachBehavior(substr($name, 3), $value);

            return $this;
        }

        if (property_exists($this, $name)) {
            $prop = new \ReflectionProperty($this, $name);
            if ($prop->isPublic()) {
                $prop->setValue($this, $value);

                return $this;
            }
        }

        foreach ($this->ensureBehaviors() as $behavior) {
            if ($behavior->canSetProperty($name)) {
                $behavior->set($name, $value);

                return $this;
            }
        }

        throw new UnknownPropertyException(static::class . " has no property \"$name\".");
    }

    /**
     * Configures the component with an array of properties.
     *
     * @param array<string, mixed> $properties
     */
    public function configure(array $properties): static
    {
        foreach ($properties as $name => $value) {
            $this->set($name, $value);
        }

        return $this;
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __set(string $name, mixed $value): void
    {
        $this->set($name, $value);
    }

    public function __isset(string $name): bool
    {
        try {
            return $this->get($name) !== null;
        } catch (UnknownPropertyException) {
            return false;
        }
    }

    /**
     * Delegates unknown method calls to attached behaviors.
     *
     * @param list<mixed> $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        foreach ($this->ensureBehaviors() as $behavior) {
            if ($behavior->hasMethod($name)) {
                return $behavior->$name(...$arguments);
            }
        }

        throw new \BadMethodCallException(static::class . "::$name() is not defined.");
    }

    // ---- behaviors (M22) ----------------------------------------------------

    /**
     * Declares behaviors to attach lazily: `name => Behavior|class-string|config array`
     * (a plain list is also accepted; the name is derived from the behavior class).
     *
     * @return array<int|string, Behavior|array<string, mixed>|string>
     */
    public function behaviors(): array
    {
        return [];
    }

    /**
     * Attaches behaviors declared in behaviors() (once) and returns all attached behaviors.
     *
     * @return array<string, Behavior>
     */
    public function ensureBehaviors(): array
    {
        if (!$this->behaviorsInitialized) {
            $this->behaviorsInitialized = true;
            foreach ($this->behaviors() as $name => $definition) {
                $behaviorName = is_string($name) ? $name : self::behaviorNameOf($definition);
                if (!isset($this->attachedBehaviors[$behaviorName])) {
                    $this->attachBehavior($behaviorName, $definition);
                }
            }
        }

        return $this->attachedBehaviors;
    }

    /**
     * @param Behavior|array<string, mixed>|string $behavior behavior instance, class name, or ['class' => ...]
     */
    public function attachBehavior(string $name, Behavior|array|string $behavior): static
    {
        if (isset($this->attachedBehaviors[$name])) {
            $this->detachBehavior($name);
        }

        $instance = $this->createBehavior($behavior);
        $instance->attach($this);
        $this->attachedBehaviors[$name] = $instance;

        foreach ($instance->events() as $eventName => $handler) {
            if (is_string($handler)) {
                $method = $handler;
                $callback = static function (Event $event) use ($instance, $method): void {
                    $instance->$method($event);
                };
            } elseif (is_callable($handler)) {
                $callback = $handler;
            } else {
                continue;
            }
            $this->on($eventName, $callback);
            $this->behaviorEventHandlers[$name][] = ['event' => $eventName, 'handler' => $callback];
        }

        return $this;
    }

    public function detachBehavior(string $name): static
    {
        if (!isset($this->attachedBehaviors[$name])) {
            return $this;
        }
        foreach ($this->behaviorEventHandlers[$name] ?? [] as $entry) {
            $this->off($entry['event'], $entry['handler']);
        }
        unset($this->behaviorEventHandlers[$name]);
        $this->attachedBehaviors[$name]->detach();
        unset($this->attachedBehaviors[$name]);

        return $this;
    }

    public function detachAllBehaviors(): static
    {
        foreach (array_keys($this->attachedBehaviors) as $name) {
            $this->detachBehavior((string) $name);
        }

        return $this;
    }

    /**
     * Derives a behavior name for numerically indexed behaviors() declarations.
     *
     * @param Behavior|array<string, mixed>|string $definition
     */
    private static function behaviorNameOf(Behavior|array|string $definition): string
    {
        if ($definition instanceof Behavior) {
            $class = $definition::class;
        } elseif (is_string($definition)) {
            $class = $definition;
        } else {
            $class = isset($definition['class']) && is_string($definition['class']) ? $definition['class'] : '';
        }
        $pos = strrpos($class, '\\');
        $name = $pos === false ? $class : substr($class, $pos + 1);

        return $name !== '' ? $name : 'behavior';
    }

    public function getBehavior(string $name): ?Behavior
    {
        $this->ensureBehaviors();

        return $this->attachedBehaviors[$name] ?? null;
    }

    public function hasBehavior(string $name): bool
    {
        return $this->getBehavior($name) !== null;
    }

    /**
     * @param Behavior|array<string, mixed>|string $behavior
     */
    private function createBehavior(Behavior|array|string $behavior): Behavior
    {
        if ($behavior instanceof Behavior) {
            return $behavior;
        }

        if (is_string($behavior)) {
            $class = $behavior;
            $config = [];
        } else {
            $class = $behavior['class'] ?? null;
            $config = $behavior;
            unset($config['class']);
        }

        if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, Behavior::class)) {
            throw new InvalidConfigException('Behavior class "'
                . (is_string($class) ? $class : gettype($class)) . '" must extend ' . Behavior::class . '.');
        }

        /** @var Behavior $instance */
        $instance = new $class();
        if ($config !== []) {
            $instance->configure($config);
        }

        return $instance;
    }

    // ---- events ---------------------------------------------------------------

    /**
     * Attaches an event handler to the named event.
     */
    public function on(string $name, callable $handler): static
    {
        $this->listeners[$name][] = $handler;

        return $this;
    }

    /**
     * Detaches an event handler (or all handlers of the event when `$handler` is null).
     */
    public function off(string $name, ?callable $handler = null): static
    {
        if (!isset($this->listeners[$name])) {
            return $this;
        }
        if ($handler === null) {
            unset($this->listeners[$name]);

            return $this;
        }
        $this->listeners[$name] = array_values(array_filter(
            $this->listeners[$name],
            fn (callable $h): bool => $h !== $handler,
        ));

        return $this;
    }

    /**
     * Triggers an event: all attached handlers are called with the event object.
     * Stops early if the event implements StoppableEventInterface and was stopped.
     */
    public function trigger(Event $event): static
    {
        $this->ensureBehaviors();
        foreach ($this->listeners[$event->name] ?? [] as $handler) {
            $handler($event);
            if ($event->isPropagationStopped()) {
                break;
            }
        }

        return $this;
    }
}
