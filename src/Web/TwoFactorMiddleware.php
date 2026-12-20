<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Web\Session\SessionStoreInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The second step of TOTP 2FA login (M30). Users whose identity carries a
 * non-empty `two_factor_secret` must pass the code check once per session:
 *
 *   ['class' => TwoFactorMiddleware::class, 'verifyRoute' => '/auth/verify-2fa']
 *
 * The verify action of the app (or the soyokaze auth scaffold) authenticates
 * the code and calls `TwoFactorMiddleware::markVerified($session)`. Guests
 * and users without a secret pass through untouched.
 */
final class TwoFactorMiddleware implements MiddlewareInterface
{
    public const SESSION_KEY = '__2fa_verified';

    public function __construct(
        public string $verifyRoute = '/auth/verify-2fa',
        public string $attributeName = 'user',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute('session');
        if (!$session instanceof SessionStoreInterface) {
            throw new \RuntimeException('TwoFactorMiddleware requires SessionMiddleware before it in the pipeline.');
        }

        $user = $request->getAttribute($this->attributeName);
        if (!$user instanceof \Oikaze\Auth\User) {
            return $handler->handle($request);
        }

        $identity = $user->getIdentity();
        $secret = null;
        if ($identity !== null && method_exists($identity, 'getAttributeValue')) {
            /** @var \Oikaze\Validators\ValidatesModel&object $identity */
            $secret = $identity->getAttributeValue('two_factor_secret');
        }
        if (!is_string($secret) || $secret === '') {
            return $handler->handle($request); // not enrolled: no second factor
        }

        $verifiedId = $session->get(self::SESSION_KEY);
        if ((string) $verifiedId === (string) $user->getId()) {
            return $handler->handle($request);
        }

        // the verify route itself must never redirect to itself — that would trap
        // every enrolled user in an infinite redirect loop
        $path = '/' . trim($request->getUri()->getPath(), '/');
        if ($path === '/' . trim($this->verifyRoute, '/')) {
            return $handler->handle($request);
        }

        return (new Response(302))->withHeader('Location', $this->verifyRoute);
    }

    /** Marks the current identity as 2FA-verified for this session. */
    public static function markVerified(SessionStoreInterface $session, int|string $identityId): void
    {
        $session->set(self::SESSION_KEY, (string) $identityId);
    }
}
