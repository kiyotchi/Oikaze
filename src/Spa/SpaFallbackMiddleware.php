<?php

declare(strict_types=1);

namespace Oikaze\Spa;

use Oikaze\Base\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Deep-link fallback: answers unmatched GET (HTML) requests with the SPA
 * shell (M32). Existing MVC routes, static templates and APIs always win —
 * only a NotFoundException from downstream is converted:
 *
 *   GET  /items/1           → SPA shell (200)
 *   POST /items             → untouched (404 stays 404)
 *   GET  /api/missing       → untouched (JSON 404 handled by ErrorHandler)
 *   GET  /assets/missing.js → untouched (static 404)
 *   Accept: application/json only → untouched
 *
 * Custom `initialData` can be provided by wrapping this middleware with
 * your own PSR-15 middleware around `Spa::render($request, $data)`.
 */
final class SpaFallbackMiddleware implements MiddlewareInterface
{
    public function __construct(
        public readonly Spa $spa,
        public bool $allowHead = true,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->allowHead && strtoupper($request->getMethod()) === 'HEAD') {
            return $handler->handle($request);
        }

        $spa = $this->spa;
        if (!$spa->acceptsAsShell($request)) {
            return $handler->handle($request);
        }

        try {
            return $handler->handle($request);
        } catch (NotFoundException $e) {
            return $spa->render($request);
        }
    }
}
