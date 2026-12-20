<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adds security headers to every response (M29); existing headers are kept.
 *
 *   ['class' => SecurityHeadersMiddleware::class,
 *    'headers' => ['Content-Security-Policy' => "default-src 'self'", 'X-Frame-Options' => 'SAMEORIGIN']]
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /**
     * header => value; null values are skipped (use to disable defaults).
     *
     * @var array<string, string|null>
     */
    public array $headers = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    /**
     * @param array<string, string|null> $headers
     */
    public function __construct(array $headers = [])
    {
        if ($headers !== []) {
            $this->headers = $headers;
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        foreach ($this->headers as $name => $value) {
            if ($value === null) {
                continue;
            }
            if ($response->hasHeader($name)) {
                continue;
            }
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
