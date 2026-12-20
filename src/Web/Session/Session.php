<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * PHP-session wrapper with a pluggable {@see \SessionHandlerInterface}
 * (DbSession / FileSession / …). Cookies are SameSite=Lax, strict mode on.
 */
final class Session implements SessionStoreInterface
{
    use FlashTrait;

    private bool $started = false;

    public function __construct(
        public string $name = 'OIKAZESESSID',
        public ?\SessionHandlerInterface $handler = null,
        public int $lifetime = 0, // 0 = until browser close
        /** @var array<string, mixed> */
        public array $cookieParams = [],
    ) {
    }

    /**
     * Starts the PHP session (idempotent).
     */
    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->handler !== null && \session_id() === '') {
            \session_set_save_handler($this->handler, true);
        }

        \session_name($this->name);

        if (\PHP_SAPI !== 'cli') {
            // 監査修正: secure フラグは HTTPS リクエストなら自動付与(明示指定があれば
            // 優先)。HTTP と HTTPS 混在運用でセッション ID が平文に流れるのを防ぐ
            $secure = $this->cookieParams['secure'] ?? self::isHttpsRequest();
            \session_set_cookie_params(array_merge([
                'lifetime' => $this->lifetime,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $secure,
            ], $this->cookieParams));
        }

        \ini_set('session.use_strict_mode', '1');

        if (!\session_start()) {
            throw new \RuntimeException('Failed to start the session.');
        }

        $this->started = true;
    }

    public function isStarted(): bool
    {
        return $this->started || (bool) \session_id();
    }

    /** HTTPS で受信したリクエストか($_SERVER から推定)。 */
    private static function isHttpsRequest(): bool
    {
        $https = $_SERVER['HTTPS'] ?? $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';

        return strtolower((string) $https) === 'on' || strtolower((string) $https) === 'https';
    }

    public function id(): string
    {
        return (string) \session_id();
    }

    public function regenerate(bool $deleteOldSession = true): bool
    {
        return \session_regenerate_id($deleteOldSession);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function clear(): void
    {
        $_SESSION = [];
    }

    public function destroy(): void
    {
        \session_destroy();
        $this->started = false;
    }

    public function name(): string
    {
        return (string) \session_name();
    }
}
