<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Cache\Cache;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Fixed-window rate limiter (M29). Counters live in a M19 Cache; without one
 * a per-process store is used (fine for tests, per-worker in production).
 *
 *   ['class' => RateLimiterMiddleware::class,
 *    'limit' => 100, 'windowSeconds' => 60, 'identity' => 'ip', 'cache' => $cache]
 *
 * Responds 429 (+ Retry-After) when the quota is exhausted and always adds
 * X-RateLimit-Limit / -Remaining / -Reset headers on matched paths.
 */
final class RateLimiterMiddleware implements MiddlewareInterface
{
    public const FALLBACK_STORE_KEY = '__oikaze_ratelimit';

    /** requests allowed per window */
    public int $limit = 60;

    /** window length in seconds */
    public int $windowSeconds = 60;

    /** bucket name (separate limits per area, e.g. 'login') */
    public string $bucket = 'default';

    /** @var 'ip'|'user' which request attribute keys the counter */
    public string $identity = 'ip';

    /** @var list<string> path prefixes to limit; empty = all requests */
    public array $except = [];

    public ?Cache $cache = null;

    /** @var array<string, array{0: int, 1: int}> fallback counters: key => [count, window] */
    public static array $fallback = [];

    /**
     * @param array<string, mixed> $config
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
        $path = $request->getUri()->getPath();
        foreach ($this->except as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return $handler->handle($request);
            }
        }

        $id = $this->identity === 'user'
            ? (string) ($request->getAttribute('user_id') ?? $request->getAttribute('identity_id') ?? self::clientIp($request))
            : self::clientIp($request);

        $window = intdiv(time(), $this->windowSeconds);
        $key = $this->bucket . ':' . $id . ':' . $window;
        $count = $this->currentCount($key) + 1;
        $this->storeCount($key, $count);

        $remaining = max(0, $this->limit - $count);
        $resetAt = ($window + 1) * $this->windowSeconds;

        if ($count > $this->limit) {
            $retryAfter = max(1, $resetAt - time());
            $response = new Response(429);
            $response->getBody()->write((string) json_encode([
                'title' => 'Too Many Requests',
                'status' => 429,
                'detail' => 'Rate limit exceeded. Retry after ' . $retryAfter . ' seconds.',
            ], JSON_UNESCAPED_SLASHES));

            return $response
                ->withHeader('Content-Type', 'application/json; charset=UTF-8')
                ->withHeader('Retry-After', (string) $retryAfter)
                ->withHeader('X-RateLimit-Limit', (string) $this->limit)
                ->withHeader('X-RateLimit-Remaining', '0')
                ->withHeader('X-RateLimit-Reset', (string) $resetAt);
        }

        $response = $handler->handle($request);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $this->limit)
            ->withHeader('X-RateLimit-Remaining', (string) $remaining)
            ->withHeader('X-RateLimit-Reset', (string) $resetAt);
    }

    /** Number of recorded requests for a bucket key (helper for tests/monitoring). */
    public function countFor(string $identityId): int
    {
        $window = intdiv(time(), $this->windowSeconds);

        return $this->currentCount($this->bucket . ':' . $identityId . ':' . $window);
    }

    private function currentCount(string $key): int
    {
        $safeKey = 'ratelimit.' . strtr($key, [':' => '.', '@' => '', '(' => '', ')' => '', '/' => '_', '\\' => '_', '{' => '', '}' => '']);
        $cache = $this->cache;
        if ($cache !== null) {
            return (int) $cache->get($safeKey, 0);
        }
        if (\PHP_SAPI === 'cli') {
            $window = intdiv(time(), $this->windowSeconds);
            [$count, $storedWindow] = self::$fallback[$key] ?? [0, $window];
            if ($storedWindow !== $window) {
                return 0;
            }

            return $count;
        }

        return self::fileCount($safeKey);
    }

    private function storeCount(string $key, int $count): void
    {
        $safeKey = 'ratelimit.' . strtr($key, [':' => '.', '@' => '', '(' => '', ')' => '', '/' => '_', '\\' => '_', '{' => '', '}' => '']);
        $cache = $this->cache;
        if ($cache !== null) {
            $cache->set($safeKey, $count, $this->windowSeconds * 2);

            return;
        }
        if (\PHP_SAPI === 'cli') {
            self::$fallback[$key] = [$count, intdiv(time(), $this->windowSeconds)];

            return;
        }
        self::fileStore($safeKey, $count, $this->windowSeconds * 2 + 60);
    }

    /**
     * 監査修正: プロセスローカルの静的配列ではなく、flock でガードした共有
     * カウンタファイルを使う(FPM 複数ワーカーでもカウントが合う)。バケット
     * キー自体に window 番号が含まれるため、有効期限は windowSeconds×2 で十分
     */
    private static function fileCount(string $safeKey): int
    {
        [$count, $expiresAt] = self::readCounterFile($safeKey);
        if ($expiresAt > 0 && $expiresAt < time()) {
            return 0; // expired window
        }

        return $count;
    }

    private static function fileStore(string $safeKey, int $count, int $ttl): void
    {
        $fh = @fopen(self::counterPath($safeKey), 'c');
        if ($fh === false) {
            return;
        }
        flock($fh, LOCK_EX);
        ftruncate($fh, 0);
        fwrite($fh, (string) json_encode([$count, time() + $ttl]));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    /** @return array{0: int, 1: int} [count, expiresAt(unix)] */
    private static function readCounterFile(string $safeKey): array
    {
        $file = self::counterPath($safeKey);
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return [0, 0];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) && isset($decoded[1]) ? [(int) $decoded[0], (int) $decoded[1]] : [0, 0];
    }

    private static function counterPath(string $safeKey): string
    {
        $dir = sys_get_temp_dir() . '/oikaze-ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }

        return $dir . '/' . hash('sha256', $safeKey) . '.count';
    }

    private static function clientIp(ServerRequestInterface $request): string
    {
        $server = $request->getServerParams();

        return (string) ($server['REMOTE_ADDR'] ?? 'unknown');
    }
}
