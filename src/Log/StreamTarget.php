<?php

declare(strict_types=1);

namespace Oikaze\Log;

/**
 * Stream target: writes to any PHP stream (php://stdout, php://stderr, ...)
 * opened lazily on first write. Levels/except filtering matches FileTarget.
 */
final class StreamTarget implements TargetInterface
{
    public string $stream = 'php://stdout';

    /** @var list<string>|null null = every level */
    public ?array $levels = null;

    /** @var list<string> categories to skip */
    public array $except = [];

    /** @var resource|null */
    private $handle = null;

    /** @var resource|null injected handle (tests); takes precedence over $stream */
    private $injectedStream = null;

    /**
     * @param array<string, mixed> $config property overrides (stream/levels/except)
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    /**
     * Creates a target writing to an already-open stream (tests / custom sinks).
     *
     * @param resource $stream
     * @param array<string, mixed> $config
     */
    public static function forStream($stream, array $config = []): self
    {
        $target = new self($config);
        $target->injectedStream = $stream;

        return $target;
    }

    /**
     * Level whitelist + category blacklist filter.
     */
    public function accepts(string $level, string $category): bool
    {
        if ($this->levels !== null
            && !in_array(strtolower($level), array_map('strtolower', $this->levels), true)) {
            return false;
        }
        if (in_array($category, $this->except, true)) {
            return false;
        }

        return true;
    }

    public function collect(string $level, string $category, string $message, array $context): void
    {
        if (!$this->accepts($level, $category)) {
            return;
        }

        $handle = $this->injectedStream ?? $this->openHandle();
        if ($handle === null) {
            return;
        }

        @fwrite($handle, $this->line($level, $category, $message, $context));
    }

    /** @param array<string, mixed> $context */
    private function line(string $level, string $category, string $message, array $context): string
    {
        // 監査修正: メッセージ内の改行はログ偽造に使えるため 1 行化する
        $message = str_replace(["\r\n", "\r", "\n"], ' ', $message);

        return \sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    /** @return resource|null */
    private function openHandle()
    {
        if ($this->handle !== null) {
            return $this->handle;
        }

        /** @var resource|false $handle */
        $handle = @fopen($this->stream, 'ab');
        if ($handle === false) {
            return null;
        }

        return $this->handle = $handle;
    }
}
