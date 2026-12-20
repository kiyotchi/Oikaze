<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Auth\User;
use Oikaze\Web\Session\Session;
use Oikaze\Web\Session\SessionStoreInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Starts the session and wires it (and `user`) as request attributes.
 * Identity restore (incl. auto-login) happens here too.
 */
final class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Application $app)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        /** @var SessionStoreInterface $session */
        $session = $this->app->container->get(Session::class);

        if (!$session->isStarted()) {
            $session->start();
        }
        $session->advanceFlashes();

        $request = $request->withAttribute('session', $session);

        if ($this->app->container->has(User::class)) {
            $user = $this->app->container->get(User::class);
            if ($user instanceof User) {
                $user->setSession($session);
                $user->getIdentity(); // restore session/auto-login eagerly
            }
            $request = $request->withAttribute('user', $user);
        }

        return $handler->handle($request);
    }
}
