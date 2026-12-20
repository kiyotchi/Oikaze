<?php

declare(strict_types=1);

namespace Oikaze\Db;

/**
 * Introspected column metadata.
 */
final class ColumnSchema
{
    public function __construct(
        public readonly string $name,
        public readonly string $dbType,
        public readonly string $phpType = 'string',
        public readonly bool $isPrimaryKey = false,
        public readonly bool $isNullable = true,
        public readonly mixed $defaultValue = null,
        public readonly bool $isAutoIncrement = false,
        public readonly bool $isUnsigned = false,
        /** @var list<string>|null */
        public readonly ?array $enumValues = null,
        public readonly ?string $comment = null,
    ) {
    }

    public function isPrimaryKey(): bool
    {
        return $this->isPrimaryKey;
    }
}
