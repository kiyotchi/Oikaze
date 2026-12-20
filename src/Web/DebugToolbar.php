<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Db\Connection;
use Oikaze\Web\Session\SessionStoreInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Debug footer toolbar (M42). Registerable only while debugging:
 *
 *   if ($debug) { $app middlewares: [new DebugToolbar($this), ...] }
 *   // Web\Application auto-attaches it when 'debug' => true
 *
 * HTML responses get an inline `<details>` footer (internal CSS, no
 * framework classes, `nonce`-aware); other responses get `X-Debug-*` headers.
 *
 * Panels: SQL (count + total time), route (controller::action or `unresolved`),
 * peak memory, dispatched events, session/flash overview, OIKAZE_* env summary.
 */
final class DebugToolbar implements MiddlewareInterface
{
    public const HEADER_PREFIX = 'X-Debug-';

    public function __construct(
        private readonly Application $app,
        public ?string $cspNonce = null,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $startedAt = microtime(true);

        $response = $handler->handle($request);

        $stats = $this->stats($request, microtime(true) - $startedAt);

        if (str_contains(strtolower($response->getHeaderLine('Content-Type')), 'text/html')) {
            return $this->inject($response, $stats);
        }

        foreach ($stats as $name => $value) {
            $response = $response->withHeader(
                self::HEADER_PREFIX . str_replace(' ', '-', ucwords($name)),
                (string) $value, // stats values are string|int already
            );
        }

        return $response;
    }

    /**
     * @return array<string, string|int>
     */
    private function stats(ServerRequestInterface $request, float $elapsed): array
    {
        $route = 'unresolved';
        try {
            $resolved = $this->app->urlResolver->resolve($request->getUri()->getPath(), $request->getMethod());
            $route = $this->shortClass((string) $resolved['class']) . '::' . $resolved['action'];
        } catch (\Throwable) {
            // SPA fallback, static templates or genuinely unmatched paths
        }

        [$queryCount, $queryTime, $queries] = [0, 0.0, []];
        if ($this->app->container->hasDefinition(Connection::class)
            || $this->app->container->has(Connection::class)) {
            try {
                $connection = $this->app->container->get(Connection::class);
                $queryCount = $connection->getQueryCount();
                $queryTime = $connection->getQueryTime();
            } catch (\Throwable) {
                // no db wired
            }
        }

        $env = [];
        foreach (getenv() as $name => $value) {
            if (str_starts_with((string) $name, 'OIKAZE_')) {
                $env[] = (string) $name;
            }
        }
        sort($env);

        $flashes = [];
        $session = $request->getAttribute('session');
        if ($session instanceof SessionStoreInterface) {
            $flashes = array_keys($session->getAllFlashes(false));
        }

        $events = isset($this->app->events)
            ? $this->app->events->dispatchCount
            : 0;

        return [
            'route' => $route,
            'sql' => $queryCount . ' queries / ' . number_format($queryTime * 1000, 1) . ' ms',
            'query_time_ms' => number_format($queryTime * 1000, 1),
            'elapsed_ms' => number_format($elapsed * 1000, 1),
            'memory' => number_format(memory_get_peak_usage(true) / 1048576, 2) . ' MB',
            'events' => $events,
            'session_flashes' => implode(', ', $flashes),
            'env' => implode(', ', $env),
        ];
    }

    /**
     * @param array<string, string|int> $stats
     */
    private function inject(ResponseInterface $response, array $stats): ResponseInterface
    {
        $body = (string) $response->getBody();
        $html = $this->render($stats);
        $pos = strripos($body, '</body>');

        // </body> missing: append to the end of the HTML body
        $newBody = $pos !== false
            ? substr_replace($body, $html, $pos, 0)
            : $body . $html;


        return $response->withBody(
            (new \Nyholm\Psr7\Factory\Psr17Factory())->createStream($newBody),
        );
    }

    /**
     * @param array<string, string|int> $stats
     */
    private function render(array $stats): string
    {
        $nonce = $this->cspNonce !== null && $this->cspNonce !== ''
            ? ' nonce="' . Html::encode($this->cspNonce) . '"' : '';

        $rows = '';
        foreach ($stats as $name => $value) {
            $rows .= '<tr><th>' . Html::encode(ucwords((string) $name))
                . '</th><td>' . Html::encode((string) $value) . '</td></tr>';
        }

        return <<<HTML
<details id="oikaze-debug-toolbar" style="all:revert;position:fixed;left:8px;bottom:8px;z-index:99999;font-family:ui-monospace,monospace;font-size:12px;background:#0f172a;color:#e2e8f0;border-radius:10px;padding:10px 14px;box-shadow:0 8px 24px rgba(0,0,0,.35);opacity:.9">
    <summary style="cursor:pointer;user-select:none">Oikaze debug &mdash; {$stats['elapsed_ms']} ms &middot; {$stats['sql']}</summary>
    <table style="all:revert;border-collapse:collapse;margin-top:8px">
        $rows
    </table>
</details>
HTML;
    }

    private function shortClass(string $class): string
    {
        return substr($class, (int) strrpos($class, '\\') + 1);
    }
}
