<?php

declare(strict_types=1);

namespace Oikaze\Db;

use Oikaze\Base\Exception;

/**
 * Database exception wrapping PDO errors, carrying the SQL for debugging.
 */
final class DbException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $rawSql = '',
        /** @var array<int|string, mixed> */
        public readonly array $errorInfo = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
