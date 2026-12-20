<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Base\NotFoundException;
use Oikaze\Base\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Bearer-token API authentication: `Authorization: Bearer {token}` is matched
 * against `IdentityInterface::findIdentityByToken()`. Requires
 * `bearerIdentityClass` (registered through the DI container).
 */
final class BearerTokenMiddleware implements MiddlewareInterface
{
    public function __construct(
        public string $identityClass = '',
        public string $headerName = 'Authorization',
        public string $prefix = 'Bearer',
        /** @var list<string> prefix-exempt paths */
        public array $except = [],
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->identityClass === '') {
            throw new \RuntimeException(
                'BearerTokenMiddleware requires an identityClass (e.g. User::class).',
            );
        }

        foreach ($this->except as $exceptPrefix) {
            if (str_starts_with($request->getUri()->getPath(), $exceptPrefix)) {
                return $handler->handle($request);
            }
        }

        $identityClass = $this->identityClass;
        $header = $request->getHeaderLine($this->headerName);
        $parts = explode(' ', trim($header), 2);
        if (count($parts) < 2 || strcasecmp($parts[0], $this->prefix) !== 0) {
            return self::unauthorized('Missing bearer token.');
        }

        /** @var class-string $identityClass */
        $identity = $identityClass::findIdentityByToken((string) $parts[1], 'bearer');
        if ($identity === null) {
            return self::unauthorized('Invalid or expired token.');
        }

        $request = $request
            ->withAttribute('identity', $identity)
            ->withAttribute('identity_id', $identity->getId());

        return $handler->handle($request);
    }

    private static function unauthorized(string $message): ResponseInterface
    {
        throw new HttpException(401, $message);
    }
}
