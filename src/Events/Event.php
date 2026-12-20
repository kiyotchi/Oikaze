<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Event object used by {@see \Oikaze\Base\Component::trigger()}.
 * Implements PSR-14 StoppableEventInterface so handlers can stop propagation.
 */
class Event implements StoppableEventInterface
{
    private bool $propagationStopped = false;

    /**
     * @param string $name    event name
     * @param object $sender  the Component that triggered the event
     * @param array<string, mixed> $data
     */
    public function __construct(
        public readonly string $name,
        public readonly object $sender,
        public readonly array $data = [],
    ) {
    }

    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }
}
