<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Application event dispatched after the response has been produced (M22).
 * Listeners may replace `$response` with a new PSR-7 instance.
 */
final class ResponseEvent
{
    public function __construct(
        public readonly ServerRequestInterface $request,
        public ResponseInterface $response,
    ) {
    }
}
