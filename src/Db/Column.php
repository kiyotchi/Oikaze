<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * A single column definition used by {@see \Oikaze\Db\Migration} helpers.
 * Returned by e.g. `$this->primaryKey()`, `$this->string(128)`.
 */
final class Column
{
    public function __construct(
        public readonly string $type,
        public readonly ?int $length = null,
        public readonly ?int $precision = null,
        public readonly ?int $scale = null,
        public readonly bool $notNull = false,
        public readonly mixed $default = new \stdClass(), // sentinel: no default
        public readonly bool $unique = false,
    ) {
    }

    public function notNull(): self
    {
        return new self($this->type, $this->length, $this->precision, $this->scale, true, $this->default, $this->unique);
    }

    public function defaultValue(mixed $value): self
    {
        return new self($this->type, $this->length, $this->precision, $this->scale, $this->notNull, $value, $this->unique);
    }

    public function unique(): self
    {
        return new self($this->type, $this->length, $this->precision, $this->scale, $this->notNull, $this->default, true);
    }

    public function isDefaultSet(): bool
    {
        return !($this->default instanceof \stdClass);
    }
}
