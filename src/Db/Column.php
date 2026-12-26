<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * A single column definition used by {@see \Oikaze\Db\Migration} helpers.
 * Returned by e.g. `$this->primaryKey()`, `$this->string(128)`.
 *
 * All modifiers are immutable withers — Yii2 SchemaBuilderTrait equivalents
 * (`comment()` / `unsigned()` / `null()` / `append()` / `after()`) included.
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
        public readonly ?string $comment = null,
        public readonly bool $unsigned = false,
        public readonly ?string $append = null,
        public readonly ?string $after = null,
    ) {
    }

    /** @return array<string, mixed> */
    private function spec(): array
    {
        return [
            'type' => $this->type,
            'length' => $this->length,
            'precision' => $this->precision,
            'scale' => $this->scale,
            'notNull' => $this->notNull,
            'default' => $this->default,
            'unique' => $this->unique,
            'comment' => $this->comment,
            'unsigned' => $this->unsigned,
            'append' => $this->append,
            'after' => $this->after,
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function with(array $overrides): self
    {
        return new self(...array_replace($this->spec(), $overrides));
    }

    public function notNull(): self
    {
        return $this->with(['notNull' => true]);
    }

    /** Explicitly nullable (documents intent; DDL is identical to the default). */
    public function null(): self
    {
        return $this->with(['notNull' => false]);
    }

    /** @param mixed $value literal value, or raw SQL when it starts with `(` */
    public function defaultValue(mixed $value): self
    {
        return $this->with(['default' => $value]);
    }

    public function unique(): self
    {
        return $this->with(['unique' => true]);
    }

    /** Column comment (`COMMENT '…'` on MySQL/MariaDB; `COMMENT ON COLUMN` on PostgreSQL). */
    public function comment(?string $text): self
    {
        return $this->with(['comment' => $text]);
    }

    /** `UNSIGNED` (MySQL/MariaDB only; silently ignored elsewhere). */
    public function unsigned(): self
    {
        return $this->with(['unsigned' => true]);
    }

    /** Appends raw SQL to the rendered definition (e.g. `COLLATE utf8mb4_bin`). */
    public function append(string $raw): self
    {
        return $this->with(['append' => $raw]);
    }

    /** MySQL placement hint for `ADD COLUMN ... AFTER <column>` (createTable keeps order). */
    public function after(string $column): self
    {
        return $this->with(['after' => $column]);
    }

    public function isDefaultSet(): bool
    {
        return !($this->default instanceof \stdClass);
    }

    public function hasComment(): bool
    {
        return $this->comment !== null && $this->comment !== '';
    }
}
