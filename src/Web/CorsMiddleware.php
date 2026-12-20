<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * CORS middleware (M29): allows origins/methods/headers, answers preflight
 * `OPTIONS` requests (detected by the Access-Control-Request-Method header).
 *
 *   ['class' => CorsMiddleware::class,
 *    'allowedOrigins' => ['https://spa.example.com'],
 *    'allowCredentials' => true, 'maxAge' => 86400]
 */
final class CorsMiddleware implements MiddlewareInterface
{
    /** @var list<string> origins; ['*'] allows any (not combinable with credentials) */
    public array $allowedOrigins = ['*'];

    /** @var list<string> */
    public array $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    /** @var list<string> header names for preflight; ['*'] echoes any */
    public array $allowedHeaders = ['*'];

    /** @var list<string> headers exposed to the client via Access-Control-Expose-Headers */
    public array $exposedHeaders = [];

    public bool $allowCredentials = false;

    /** preflight cache in seconds; 0 = no Access-Control-Max-Age header */
    public int $maxAge = 0;

    /** @var list<string> path prefixes kept out of CORS handling */
    public array $except = [];

    /**
     * @param array<string, mixed> $config property overrides
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // 監査修正: ['*'] + credentials は「任意 Origin を資格情報付きで反射」に
        // 化ける(クロスオリジン Cookie 読み取り可)ため、設定ミスとして拒否する
        if ($this->allowCredentials && in_array('*', $this->allowedOrigins, true)) {
            throw new \Oikaze\Base\InvalidConfigException(
                'CorsMiddleware: allowedOrigins ["*"] cannot be combined with allowCredentials — '
                . 'list explicit origins or disable credentials.',
            );
        }

        $path = $request->getUri()->getPath();
        foreach ($this->except as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return $handler->handle($request);
            }
        }

        $origin = trim($request->getHeaderLine('Origin'));
        $headers = $this->headers($request, $origin);

        // preflight: short-circuit OPTIONS with the CORS headers
        if ($request->getMethod() === 'OPTIONS' && $request->hasHeader('Access-Control-Request-Method')) {
            $response = new Response($headers === [] ? 403 : 200);
            foreach ($headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        }

        $response = $handler->handle($request);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    /**
     * CORS response headers ([] when the origin is not allowed).
     *
     * @return array<string, string>
     */
    private function headers(ServerRequestInterface $request, string $origin): array
    {
        if ($origin === '') {
            return [];
        }

        $allowed = null;
        if (in_array('*', $this->allowedOrigins, true)) {
            $allowed = $this->allowCredentials ? $origin : '*';
        } elseif (in_array($origin, $this->allowedOrigins, true)) {
            $allowed = $origin;
        } else {
            return [];
        }

        $headers = ['Access-Control-Allow-Origin' => $allowed];
        if ($this->allowCredentials) {
            $headers['Access-Control-Allow-Credentials'] = 'true';
        }
        if ($this->exposedHeaders !== []) {
            $headers['Access-Control-Expose-Headers'] = implode(', ', $this->exposedHeaders);
        }

        if ($request->getMethod() === 'OPTIONS' && $request->hasHeader('Access-Control-Request-Method')) {
            $requestMethod = trim($request->getHeaderLine('Access-Control-Request-Method'));
            if ($requestMethod !== '' && !in_array(strtoupper($requestMethod), $this->allowedMethods, true)) {
                return []; // not allowed → preflight answered with 403
            }
            $headers['Access-Control-Allow-Methods'] = implode(', ', $this->allowedMethods);

            $requestedHeaders = trim($request->getHeaderLine('Access-Control-Request-Headers'));
            if ($requestedHeaders !== '') {
                if (in_array('*', $this->allowedHeaders, true)) {
                    $headers['Access-Control-Allow-Headers'] = $requestedHeaders;
                } else {
                    $permitted = array_intersect(
                        array_map('trim', explode(',', $requestedHeaders)),
                        array_map('trim', $this->allowedHeaders),
                    );
                    if ($permitted === []) {
                        return [];
                    }
                    $headers['Access-Control-Allow-Headers'] = implode(', ', $permitted);
                }
            }
            if ($this->maxAge > 0) {
                $headers['Access-Control-Max-Age'] = (string) $this->maxAge;
            }
        }

        return $headers;
    }
}
