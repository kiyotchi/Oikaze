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

    /**
     * identity Cookie の secure フラグを強制指定する(null = リクエストが
     * HTTPS なら自動付与)。監査修正: 注入経路の Cookie に secure が付かなかった
     */
    public ?bool $cookieSecure = null;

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
        // 監査修正: 盗難済みの自動ログイン Cookie もログアウトで失効させるため
        // auth_key を再生成する(identity が ActiveRecord で auth_key を持つ場合)
        $identity = $this->getIdentity();
        if ($identity !== null
            && method_exists($identity, 'setAttribute')
            && method_exists($identity, 'save')
        ) {
            try {
                $identity->setAttribute('auth_key', bin2hex((string) random_bytes(16)));
                $identity->save();
            } catch (\Throwable) {
                // auth_key がない/保存できない identity 形式では何もしない
            }
        }
        $this->store?->remove(self::SESSION_KEY);
        $this->store?->regenerate(true);
        $this->clearIdentityCookie();
        $this->identity = null;
        $this->identityAttempted = true;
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
        // 監査修正: getIdentity() と挙動を合わせる(セッション/cookie から復元を試みる)
        return $this->getIdentity()?->getId();
    }

    /**
     * Permission check (M20). Fail-closed: when no RBAC AuthManager is
     * configured this returns false — permission-gated rules cannot silently
     * open for everyone just because AuthManager is not registered.
     *
     * @param array<string, mixed> $params
     */
    public function can(string $permission, array $params = []): bool
    {
        if ($this->authManager === null) {
            return false;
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
     * Whether the current user has the role. Fail-closed: returns false when
     * no RBAC AuthManager is configured (a configured RBAC is a prerequisite
     * for role/permission rules — never a silent pass-through).
     */
    public function hasRole(string $role): bool
    {
        if ($this->authManager === null) {
            return false;
        }

        return in_array($role, $this->getRoles(), true);
    }

    // ---- auto-login cookie ------------------------------------------------------

    /** HTTPS で受信したリクエストか(Sesssion と同じ規約)。 */
    private static function isHttpsRequest(): bool
    {
        $https = $_SERVER['HTTPS'] ?? $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        $lower = strtolower((string) $https);

        return $lower === 'on' || $lower === 'https';
    }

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
                // 監査修正: HTTPS のときは secure を自動付与(明示指定があれば優先)
                'secure' => $this->cookieSecure ?? self::isHttpsRequest(),
            ]);

            return;
        }

        if (\PHP_SAPI !== 'cli' && !\headers_sent()) {
            \setcookie($this->cookieName, $value, [
                'expires' => time() + $duration,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $this->cookieSecure ?? self::isHttpsRequest(),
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
