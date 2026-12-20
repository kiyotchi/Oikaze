<?php

declare(strict_types=1);

namespace Oikaze\View;

/**
 * Base class for view widgets (M24).
 *
 * Subclasses override init() to prepare state and run() to return the widget
 * HTML. begin()/end() provide a simple output-buffered capture helper for
 * content-wrapping widgets.
 */
/**
 * @phpstan-consistent-constructor
 */
abstract class Widget
{
    /** @var array<string, mixed> */
    public array $options = [];

    /** @var list<static> */
    private static array $beginStack = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        $this->options = $options;
        $this->init();
    }

    public function init(): void
    {
    }

    abstract public function run(): string;

    public function render(): string
    {
        return $this->run();
    }

    /**
     * Starts capturing output for a widget; returns the widget instance.
     *
     * @param array<string, mixed> $options
     */
    public static function begin(array $options = []): static
    {
        $widget = new static($options);
        ob_start();
        self::$beginStack[] = $widget;

        return $widget;
    }

    /**
     * Stops capturing and returns the captured content (echoed by the caller).
     */
    public static function end(): string
    {
        $widget = array_pop(self::$beginStack);
        if ($widget === null) {
            throw new \RuntimeException('No active Widget::begin() to end.');
        }
        $captured = (string) ob_get_clean();

        return $widget->wrap($captured);
    }

    /**
     * Wraps captured content for begin()/end() widgets (default: unchanged).
     */
    protected function wrap(string $content): string
    {
        return $content;
    }
}
