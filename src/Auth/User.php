<?php

declare(strict_types=1);

namespace Oikaze\Auth;

use Oikaze\Auth\Rbac\AuthManager;
use Oikaze\Events\AuthEvent;
use Oikaze\Events\EventDispatcher;
use Oikaze\Web\Session\SessionStoreInterface;

/**
 * Web user component: login / logout / identity restore incl.
 * auto-login via a signed cookie. `identityClass` points to a class
 * implementing {@see IdentityInterface} (typically an ActiveRecord
 * using {@see IdentityTrait}).
 */
final class User
{
    public const SESSION_KEY = '__identity_id';

    public int $autoLoginDuration = 1209600; // 14 days

    public string $cookieName = 'oikaze_identity';

    public string $cookieSecret = 'oikaze-app-secret-change-me';

    /**
     * Cookie helpers, injectable for tests. Signatures:
     *   setCookie(string $name, string $value, array $options): void
     *   clearCookie(string $name): void
     */
    public ?\Closure $setCookie = null;

    public ?\Closure $clearCookie = null;

    private ?SessionStoreInterface $store = null;

    private ?IdentityInterface $identity = null;

    private bool $identityAttempted = false;

    public function __construct(
        ?SessionStoreInterface $session = null,
        public string $identityClass = '',
        public ?EventDispatcher $events = null,
        public ?AuthManager $authManager = null,
    ) {
        if ($session !== null) {
            $this->store = $session;
        }
    }

    public function getAuthManager(): ?AuthManager
    {
        return $this->authManager;
    }

    /**
     * For session-per-request wiring by {@see \Oikaze\Web\SessionMiddleware}.
     */
    public function setSession(SessionStoreInterface $session): void
    {
        $this->store = $session;
        $this->identityAttempted = false;
        $this->identity = null;
    }

    public function login(IdentityInterface $identity, bool $rememberMe = false): bool
    {
        $this->store?->set(self::SESSION_KEY, $identity->getId());
        $this->store?->regenerate(true);
        $this->identity = $identity;
        $this->identityAttempted = true;

        if ($rememberMe && $identity->getAuthKey() !== null) {
            $this->sendIdentityCookie($identity, $this->autoLoginDuration);
        }

        $this->events?->dispatch(new AuthEvent(AuthEvent::LOGIN, $identity, $rememberMe));

        return true;
    }

    public function logout(): void
    {
        $previous = $this->identity;
        $this->store?->remove(self::SESSION_KEY);
        $this->store?->regenerate(true);
        $this->clearIdentityCookie();
        $this->identity = null;
        $this->events?->dispatch(new AuthEvent(AuthEvent::LOGOUT, $previous));
    }

    public function getIdentity(): ?IdentityInterface
    {
        if ($this->identityAttempted) {
            return $this->identity;
        }
        $this->identityAttempted = true;

        // 1. identity stored in the session
        $id = $this->store?->get(self::SESSION_KEY);
        if ($id !== null) {
            $this->identity = $this->findIdentity($id);

            return $this->identity;
        }

        // 2. auto-login cookie: restores the session and re-issues the cookie
        $autoIdentity = $this->identityByAutoLoginCookie();
        if ($autoIdentity !== null) {
            $this->store?->set(self::SESSION_KEY, $autoIdentity->getId());
            $this->store?->regenerate(true);
            $this->sendIdentityCookie($autoIdentity, $this->autoLoginDuration);
            $this->identity = $autoIdentity;
        }

        return $this->identity;
    }

    public function isGuest(): bool
    {
        return $this->getIdentity() === null;
    }

    public function getId(): int|string|null
    {
        return $this->identity?->getId();
    }

    /**
     * Permission check (M20). When no RBAC AuthManager is configured this
     * returns true for backward compatibility; otherwise the logged-in user id
     * (or 'guest') is checked through the AuthManager.
     *
     * @param array<string, mixed> $params
     */
    public function can(string $permission, array $params = []): bool
    {
        if ($this->authManager === null) {
            return true;
        }
        $identity = $this->getIdentity();
        $userId = $identity !== null ? $identity->getId() : 'guest';

        return $this->authManager->can($userId, $permission, $params);
    }

    /**
     * Role names granted to the current user (includes inherited roles).
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        if ($this->authManager === null) {
            return [];
        }
        $identity = $this->getIdentity();
        $userId = $identity !== null ? $identity->getId() : 'guest';

        return $this->authManager->getRolesByUser($userId);
    }

    /**
     * Whether the current user has the role. Returns true when no RBAC
     * AuthManager is configured (backward compatibility with can()).
     */
    public function hasRole(string $role): bool
    {
        if ($this->authManager === null) {
            return true;
        }

        return in_array($role, $this->getRoles(), true);
    }

    // ---- auto-login cookie ------------------------------------------------------

    private function sendIdentityCookie(IdentityInterface $identity, int $duration): void
    {
        $payload = $identity->getId() . '|' . $identity->getAuthKey();
        $value = base64_encode($payload) . '?' . hash_hmac('sha256', $payload, $this->cookieSecret);

        $setCookie = $this->setCookie;
        if ($setCookie !== null) {
            $setCookie($this->cookieName, $value, [
                'expires' => time() + $duration,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            return;
        }

        if (\PHP_SAPI !== 'cli' && !\headers_sent()) {
            \setcookie($this->cookieName, $value, [
                'expires' => time() + $duration,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '',
            ]);
        }
    }

    private function clearIdentityCookie(): void
    {
        $clearCookie = $this->clearCookie;
        if ($clearCookie !== null) {
            $clearCookie($this->cookieName);

            return;
        }

        if (\PHP_SAPI !== 'cli' && !\headers_sent()) {
            \setcookie($this->cookieName, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    private function identityByAutoLoginCookie(): ?IdentityInterface
    {
        $raw = $_COOKIE[$this->cookieName] ?? '';
        if ($raw === '') {
            return null;
        }

        [$encoded, $mac] = strstr($raw, '?') ? explode('?', $raw, 2) : [$raw, ''];
        $payload = base64_decode($encoded, true);
        if ($payload === false || $mac === '' || !hash_equals(hash_hmac('sha256', $payload, $this->cookieSecret), $mac)) {
            return null;
        }

        [$id, $authKey] = explode('|', $payload, 2) + [1 => ''];
        if ($id === '' || $authKey === '' || $this->identityClass === '') {
            return null;
        }

        $identity = $this->findIdentity($id);
        if ($identity !== null && $identity->validateAuthKey($authKey)) {
            return $identity;
        }

        return null;
    }

    private function findIdentity(int|string $id): ?IdentityInterface
    {
        $class = $this->identityClass;
        if ($class === '' || !class_exists($class)) {
            return null;
        }
        $identity = $class::findIdentity($id);
        assert($identity instanceof IdentityInterface || $identity === null);

        return $identity;
    }

    /**
     * API token authentication: delegates to findIdentityByToken.
     */
    public function identityByToken(string $token, ?string $type = null): ?IdentityInterface
    {
        $class = $this->identityClass;
        if ($class === '' || !class_exists($class)) {
            return null;
        }

        $identity = $class::findIdentityByToken($token, $type);
        assert($identity instanceof IdentityInterface || $identity === null);

        return $identity;
    }
}
