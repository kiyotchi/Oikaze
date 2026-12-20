<?php

declare(strict_types=1);

namespace Oikaze\Base;

/**
 * An exception carrying an HTTP status code, meant to be converted into a response.
 */
class HttpException extends Exception
{
    public function __construct(
        public readonly int $statusCode,
        string $message = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
