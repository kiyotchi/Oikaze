<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Application event dispatched before the middleware pipeline runs (M22).
 * Listeners may replace `$request` with a new PSR-7 instance.
 */
final class RequestEvent
{
    public function __construct(public ServerRequestInterface $request)
    {
    }
}
