<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * PSR-14 event dispatcher (M22).
 *
 * Listeners are registered per event class (parent classes and implemented
 * interfaces also match) and are invoked in descending priority order; equal
 * priorities run in registration order. Dispatching stops early when the event
 * implements StoppableEventInterface and isPropagationStopped() returns true.
 */
final class EventDispatcher implements EventDispatcherInterface
{
    /**
     * @var array<string, list<array{listener: callable, priority: int, order: int}>>
     */
    private array $listeners = [];

    private int $sequence = 0;

    /** dispatched-event counter (M42 debug toolbar) */
    public int $dispatchCount = 0;

    public function listen(string $eventClass, callable $listener, int $priority = 0): void
    {
        $this->listeners[$eventClass][] = [
            'listener' => $listener,
            'priority' => $priority,
            'order' => $this->sequence++,
        ];
    }

    /**
     * @param class-string $eventClass
     */
    public function hasListeners(string $eventClass): bool
    {
        return isset($this->listeners[$eventClass]) && $this->listeners[$eventClass] !== [];
    }

    public function dispatch(object $event): object
    {
        $this->dispatchCount++;
        $matching = [];
        foreach ($this->eventTypes($event) as $type) {
            foreach ($this->listeners[$type] ?? [] as $entry) {
                $matching[] = $entry;
            }
        }
        if ($matching === []) {
            return $event;
        }

        usort($matching, static function (array $a, array $b): int {
            return $b['priority'] <=> $a['priority'] ?: $a['order'] <=> $b['order'];
        });

        foreach ($matching as $entry) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                break;
            }
            ($entry['listener'])($event);
        }

        return $event;
    }

    /**
     * @return list<string> event class, parents and interfaces
     */
    private function eventTypes(object $event): array
    {
        $types = [];
        $class = $event::class;
        while (is_string($class)) {
            $types[] = $class;
            $class = get_parent_class($class);
            if ($class === false) {
                break;
            }
        }
        foreach (class_implements($event) ?: [] as $interface) {
            $types[] = $interface;
        }

        return array_values(array_unique($types));
    }
}
