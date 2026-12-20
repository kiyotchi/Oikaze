<?php

declare(strict_types=1);

namespace Oikaze\Web\StaticTemplate;

use Nyholm\Psr7\Response;
use Oikaze\Base\HttpException;
use Oikaze\Db\Connection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Executes a "static template" — a plain PHP file under `public/` — as a
 * fallback when no controller route matched (M17).
 *
 * URL mapping: `/customer` and `/customer.php` → `{publicPath}/customer.php`.
 * Only GET/HEAD are allowed. The template runs with $_GET/$_POST/$_REQUEST/
 * $_SERVER synchronized from the PSR-7 request (restored afterwards), output
 * buffered, and `ModelTemplateRuntime` active for loadModelTemplate() /
 * createModelObject().
 */
final class StaticTemplateHandler
{
    /** @var (\Closure(): ?Connection)|null */
    private readonly ?\Closure $connectionResolver;

    /**
     * @param (\Closure(): ?Connection)|null $connectionResolver lazy DB connection resolver (container lookup)
     */
    public function __construct(
        private readonly string $publicPath,
        private readonly ?Connection $connection = null,
        ?\Closure $connectionResolver = null,
    ) {
        $this->connectionResolver = $connectionResolver;
    }

    public function handle(ServerRequestInterface $request): ?ResponseInterface
    {
        $file = $this->resolveFile($request->getUri()->getPath());
        if ($file === null) {
            return null;
        }

        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            throw new HttpException(405, 'Method "' . $method . '" is not allowed for static templates.');
        }

        $connection = $this->connection;
        if ($connection === null && $this->connectionResolver !== null) {
            $connection = ($this->connectionResolver)();
        }

        $queryParams = $request->getQueryParams();
        $parsedBody = $request->getParsedBody();
        $post = is_array($parsedBody) ? $parsedBody : [];

        $savedGet = $_GET;
        $savedPost = $_POST;
        $savedRequest = $_REQUEST;
        $serverKeys = ['REQUEST_METHOD', 'REQUEST_URI', 'QUERY_STRING'];
        /** @var array<string, array{0: bool, 1: mixed}> $savedServer */
        $savedServer = [];
        foreach ($serverKeys as $key) {
            $savedServer[$key] = [array_key_exists($key, $_SERVER), $_SERVER[$key] ?? null];
        }

        $_GET = $queryParams;
        $_POST = $post;
        $_REQUEST = $_GET + $_POST;
        $uri = $request->getUri();
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri->getPath() . ($uri->getQuery() !== '' ? '?' . $uri->getQuery() : '');
        $_SERVER['QUERY_STRING'] = $uri->getQuery();

        ModelTemplateRuntime::begin($connection, $queryParams);

        $level = ob_get_level();
        $html = '';
        ob_start();
        try {
            (static function (string $__oikazeFile): void {
                include $__oikazeFile;
            })($file);
            $html = (string) ob_get_clean();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            ModelTemplateRuntime::end();
            $_GET = $savedGet;
            $_POST = $savedPost;
            $_REQUEST = $savedRequest;
            foreach ($savedServer as $key => [$existed, $value]) {
                if ($existed) {
                    $_SERVER[$key] = $value;
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }

        return new Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    /**
     * Maps a URL path to a real path inside publicPath, or null when there is
     * no matching template (or the path is invalid / escapes publicPath).
     */
    private function resolveFile(string $path): ?string
    {
        $decoded = rawurldecode($path);
        if ($decoded === '' || str_contains($decoded, "\0") || str_contains($decoded, '\\')) {
            return null;
        }

        $segments = [];
        foreach (explode('/', $decoded) as $segment) {
            if ($segment === '') {
                continue;
            }
            if ($segment === '.' || $segment === '..') {
                return null;
            }
            $segments[] = $segment;
        }
        if ($segments === []) {
            return null;
        }

        $last = array_pop($segments);
        if (str_ends_with(strtolower($last), '.php')) {
            $last = substr($last, 0, -4);
        }
        if (strtolower($last) === 'index') {
            return null; // reserved for the front controller
        }
        if (preg_match('/^[A-Za-z0-9_-]+$/', $last) !== 1) {
            return null;
        }
        foreach ($segments as $segment) {
            if (preg_match('/^[A-Za-z0-9_-]+$/', $segment) !== 1) {
                return null;
            }
        }

        $base = realpath($this->publicPath);
        if ($base === false || !is_dir($base)) {
            return null;
        }

        $candidate = $base . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, [...$segments, $last . '.php']);
        if (!is_file($candidate)) {
            return null;
        }

        $real = realpath($candidate);
        if ($real === false || !str_starts_with($real, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }
}
