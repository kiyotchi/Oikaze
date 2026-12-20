<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Maintenance mode (M44): when the down-file written by `bin/oikaze down`
 * exists, every request is answered with 503 (Retry-After + message).
 *
 *   ['class' => MaintenanceModeMiddleware::class, 'downFile' => 'runtime/down',
 *    'secret' => '2026-release-1']   // secret cookie bypass
 *
 * Bypass: when a secret is configured, a request carrying either the
 * `oikaze_maintenance_secret` cookie (set by visiting /{secret}) or the
 * exact `/{secret}` path is served normally. All other requests —
 * including APIs — receive 503.
 */
final class MaintenanceModeMiddleware implements MiddlewareInterface
{
    public const DOWN_FILE_FORMAT = 'json';

    public const SECRET_COOKIE = 'oikaze_maintenance_secret';

    public function __construct(
        public string $downFile = 'runtime/down',
        public ?string $secret = null,
        public int $retryAfter = 60,
        public ?string $message = null,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $payload = $this->downPayload();
        if ($payload === null) {
            return $handler->handle($request);
        }

        // bypass: cookie previously set via the secret path, or the secret path itself
        if ($this->secret !== null && $this->secret !== '') {
            $cookies = $request->getCookieParams();
            $cookieValue = is_string($cookies[self::SECRET_COOKIE] ?? null) ? $cookies[self::SECRET_COOKIE] : '';
            $path = trim($request->getUri()->getPath(), '/');
            if (hash_equals($this->secret, $cookieValue) || hash_equals($this->secret, $path)) {
                return $handler->handle($request);
            }
        }

        $message = $payload['message'] ?? $this->message;
        $retry = is_int($payload['retry'] ?? null) ? $payload['retry'] : $this->retryAfter;

        return $this->respond503(
            is_string($message) ? $message : null,
            max(1, $retry),
            self::acceptsJson($request),
        );
    }

    /**
     * Active down-file contents (null when up): `{message, retry, down_at}`.
     *
     * @return array<string, mixed>|null
     */
    public function downPayload(): ?array
    {
        if (!is_file($this->downFile)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($this->downFile), true);

        return is_array($data) ? $data : [];
    }

    /**
     * `bin/oikaze down` writes this; public so tests can simulate.
     */
    public function isDown(): bool
    {
        return $this->downPayload() !== null;
    }

    /**
     * Writes/unwrites the down file (used by the down/up commands).
     *
     * @param string|null $message
     */
    public static function setDown(string $downFile, ?string $message, int $retryAfter): void
    {
        $dir = dirname($downFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        file_put_contents($downFile, (string) json_encode([
            'message' => $message,
            'retry' => $retryAfter,
            'down_at' => time(),
        ], JSON_UNESCAPED_UNICODE));
    }

    public static function setUp(string $downFile): bool
    {
        if (is_file($downFile)) {
            @unlink($downFile);

            return true;
        }

        return false;
    }

    private function respond503(?string $message, int $retryAfter, bool $asJson): ResponseInterface
    {
        [$template, $data] = $asJson
            ? self::problemDetails($message, $retryAfter)
            : self::htmlPage($message, $retryAfter);
        $response = new \Nyholm\Psr7\Response(503);
        $response->getBody()->write($data);

        $response = $response
            ->withHeader('Content-Type', $template)
            ->withHeader('Retry-After', (string) max(1, $retryAfter));

        if ($message !== null && $message !== '') {
            $response = $response->withHeader('X-Oikaze-Message', $message);
        }

        return $response;
    }

    /** JSON-request detection for the current request (Accept header based). */
    private static function acceptsJson(ServerRequestInterface $request): bool
    {
        return ContentNegotiator::pick($request, ['json'], default: null, useDefaultWhenMissing: false) === 'json';
    }

    /**
     * @return array{0: string, 1: string} content-type + serialized body
     */
    private static function problemDetails(?string $message, int $retryAfter): array
    {
        $body = [
            'type' => 'about:blank',
            'title' => \Oikaze\Base\I18N::translate('error', 'status.503'),
            'status' => 503,
        ];
        if ($message !== null && $message !== '') {
            $body['detail'] = $message;
        }
        $body['retry_after'] = $retryAfter;

        return ['application/problem+json', (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    }

    /**
     * @return array{0: string, 1: string} content-type + serialized body
     */
    private static function htmlPage(?string $message, int $retryAfter): array
    {
        $text = $message !== null && $message !== ''
            ? Html::encode($message)
            : Html::encode(\Oikaze\Base\I18N::translate('error', 'status.503'));
        $html = '<!doctype html><html lang="ja"><head><meta charset="utf-8">'
            . '<title>' . Html::encode(\Oikaze\Base\I18N::translate('error', 'status.503')) . '</title>'
            . '<style>body{font-family:system-ui;display:grid;place-items:center;min-height:100vh;'
            . 'background:#f8fafc;color:#0f172a}</style></head><body>'
            . '<main style="text-align:center"><p style="font-size:56px;font-weight:700;color:#0284c7;margin:0">503</p>'
            . '<p>' . $text . '</p>'
            . '</main></body></html>';

        return ['text/html; charset=UTF-8', $html];
    }
}
