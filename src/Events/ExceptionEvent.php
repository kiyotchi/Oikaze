<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Application event dispatched when an uncaught throwable occurs (M22).
 * A listener may set `$response` to override the ErrorHandler output.
 */
final class ExceptionEvent
{
    public function __construct(
        public readonly \Throwable $exception,
        public readonly ServerRequestInterface $request,
        public ?ResponseInterface $response = null,
    ) {
    }
}
