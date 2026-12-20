<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Base\I18N;
use Oikaze\Base\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Converts uncaught exceptions into responses:
 * HTML error pages (debug shows a trace) or RFC 9457 Problem Details for JSON clients.
 */
final class ErrorHandler
{
    public function __construct(
        private readonly bool $debug = false,
        private readonly LoggerInterface $logger = new \Psr\Log\NullLogger(),
    ) {
    }

    public function render(\Throwable $e, ServerRequestInterface $request): ResponseInterface
    {
        [$status, $title] = self::statusFor($e);
        $requestId = (string) ($request->getAttribute('request_id') ?? RequestIdMiddleware::generate());

        $this->logger->error($e::class . ': ' . $e->getMessage(), [
            'request_id' => $requestId,
            'path' => $request->getUri()->getPath(),
            'status' => $status,
        ]);

        if (self::wantsJson($request)) {
            return $this->jsonResponse($e, $status, $title, $request, $requestId);
        }

        $body = $this->debug
            ? $this->debugBody($e, $status, $title, $request, $requestId)
            : $this->plainBody($e, $status, $title, $requestId);

        return new Response($status, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Request-Id' => $requestId,
        ], $body);
    }

    /**
     * @return array{0: int, 1: string} HTTP status and reason title
     */
    public static function statusFor(\Throwable $e): array
    {
        if ($e instanceof \Oikaze\Base\HttpException) {
            return [$e->statusCode, self::statusTitle($e->statusCode)];
        }
        if ($e instanceof NotFoundException) {
            return [404, self::statusTitle(404)];
        }

        return [500, self::statusTitle(500)];
    }

    public static function statusTitle(int $status): string
    {
        return match ($status) {
            400, 401, 403, 404, 405, 422, 429, 500 => I18N::translate('error', 'status.' . $status),
            default => $status >= 500
                ? I18N::translate('error', 'status.500')
                : I18N::translate('error', 'status.generic'),
        };
    }

    public static function wantsJson(ServerRequestInterface $request): bool
    {
        $accept = $request->getHeaderLine('Accept');
        $path = $request->getUri()->getPath();

        return str_contains($accept, 'application/json')
            || str_starts_with($path, '/api/');
    }

    private function jsonResponse(\Throwable $e, int $status, string $title, ServerRequestInterface $request, string $requestId): ResponseInterface
    {
        $body = [
            'type' => 'about:blank',
            'title' => "$status $title",
            'status' => $status,
            'instance' => $request->getUri()->getPath(),
        ];
        if ($this->debug) {
            $body['detail'] = $e->getMessage();
            $body['exception'] = $e::class;
            $body['trace'] = explode("\n", (string) $e->getTraceAsString());
        }
        $body['request_id'] = $requestId;

        return new Response($status, [
            'Content-Type' => 'application/problem+json; charset=UTF-8',
            'X-Request-Id' => $requestId,
        ], (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function plainBody(\Throwable $e, int $status, string $title, string $requestId): string
    {
        $message = in_array($status, [401, 403, 404, 500], true)
            ? $title
            : htmlspecialchars($e->getMessage(), \ENT_QUOTES);
        $appName = htmlspecialchars(I18N::appName(), \ENT_QUOTES);
        $lang = htmlspecialchars(I18N::locale(), \ENT_QUOTES);

        return "<!doctype html>\n<html lang=\"{$lang}\"><head><meta charset=\"utf-8\">"
            . "<title>{$status} {$title} — {$appName}</title>"
            . '<style>body{font-family:system-ui;display:grid;place-items:center;min-height:100vh;background:#f8fafc;color:#0f172a}'
            . '.c{text-align:center}.h{font-size:56px;font-weight:700;color:#0284c7}</style></head>'
            . '<body><main class="c"><p class="h">' . $status . '</p><p>' . $message . '</p></main></body></html>';
    }

    private function debugBody(\Throwable $e, int $status, string $title, ServerRequestInterface $request, string $requestId): string
    {
        $esc = static fn (string $s): string => htmlspecialchars($s, \ENT_QUOTES);

        $trace = '';
        $frameNo = 0;
        foreach ($e->getTrace() as $frame) {
            $frameNo++;
            $file = isset($frame['file']) ? $frame['file'] . ':' . ($frame['line'] ?? '?') : '[internal]';
            $trace .= '<li class="py-2 border-b border-slate-100 font-mono text-xs text-slate-600">'
                . $esc($file) . '<br><span class="text-sky-700">' . $esc((string) ($frame['class'] ?? '') . (string) ($frame['type'] ?? '') . (string) $frame['function']) . '</span></li>';
        }

        $appName = $esc(I18N::appName());
        $lang = $esc(I18N::locale());

        return '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $status . ' ' . $esc($title) . ' — ' . $appName . '</title>'
            . '<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script></head>'
            . '<body class="bg-slate-50 text-slate-900">'
            . '<main class="max-w-3xl mx-auto px-6 py-16">'
            . '<p class="text-xs uppercase tracking-widest text-red-500 mb-2">Oikaze ErrorHandler (debug)</p>'
            . '<h1 class="text-4xl font-bold mb-1">' . $status . ' <span class="text-red-600">' . $esc($title) . '</span></h1>'
            . '<p class="font-mono text-red-700 mb-6 break-words">' . $esc($e->getMessage()) . '</p>'
            . '<p class="text-sm text-slate-500 mb-6">request_id: <code>' . $esc($requestId) . '</code> · ' . $esc($request->getMethod()) . ' ' . $esc($request->getUri()->getPath()) . '</p>'
            . '<section class="bg-white rounded-xl border border-slate-200 p-6 mb-6"><h2 class="font-semibold mb-3">' . $esc($e::class) . '</h2><pre class="text-xs text-slate-600 overflow-x-auto">' . $esc((string) $e->getTraceAsString()) . '</pre></section>'
            . '<section class="bg-white rounded-xl border border-slate-200 p-6"><h2 class="font-semibold mb-3">Trace (' . \count($e->getTrace()) . ')</h2><ul>' . $trace . '</ul></section>'
            . '</main></body></html>';
    }
}
