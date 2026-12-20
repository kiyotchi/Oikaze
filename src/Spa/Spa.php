<?php

declare(strict_types=1);

namespace Oikaze\Spa;

use Oikaze\Auth\User as AuthUser;
use Oikaze\Base\I18N;
use Oikaze\Web\Html;
use Oikaze\Web\Session\SessionStoreInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * SPA server foundation (M32): renders the HTML shell (mount node, boot
 * JSON, asset tags) for deep links like `/items/1`.
 *
 *   $spa = new Spa([
 *       'mountId' => 'oikaze-app',
 *       'manifest' => __DIR__ . '/public/build/manifest.json',
 *       // or in development: 'devServer' => 'http://localhost:5173',
 *   ], $app->assets);
 *   return $spa->render($request, ['item' => $item->toArray()]);
 *
 * The boot payload is embedded as `<script type="application/json">` with
 * JSON_HEX_* escaping (safe against `</script>` breakout) and consumed by
 * the runtime (`assets/spa/oikaze-spa.js`).
 */
final class Spa
{
    /** @var string|null custom PHP shell view (receives $boot/$bootJson/$mountId/…) */
    public ?string $shellView = null;

    public string $mountId = 'oikaze-app';

    public ?string $title = null;

    /** @var list<string> */
    public array $apiPrefixes = ['/api'];

    /** @var list<string> */
    public array $ignoreExtensions = [
        'js', 'css', 'map', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp',
        'woff', 'woff2', 'ttf', 'txt', 'xml', 'json', 'php', 'pdf', 'zip',
    ];

    /** @var list<string> */
    public array $ignorePaths = [];

    /** build manifest JSON path; null = no app assets */
    public ?string $manifest = null;

    /** @var 'oikaze'|'vite' */
    public string $manifestFormat = 'oikaze';

    /** e.g. 'http://localhost:5173' during development (Vite dev server) */
    public ?string $devServer = null;

    public string $devEntry = 'resources/js/app.js';

    /** @var array<string, mixed> route definitions handed to the client */
    public array $routes = [];

    public ?string $cspNonce = null;

    /** @var list<string> user attributes exposed in the boot payload */
    public array $userAttributes = ['id', 'name'];

    /** include the built-in runtime asset */
    public bool $runtime = true;

    /**
     * Extra app asset bundles published through AssetManager (M34 vanilla
     * delivery): their CSS appends to styles and JS to scripts (after any
     * manifest scripts, so module order stays runtime → app).
     *
     * @var list<class-string<\Oikaze\Assets\AssetBundle>>
     */
    public array $bundles = [];

    /** URL prefix for client-side routing (empty = root-relative) */
    public string $basePath = '';

    public ?LoggerInterface $logger = null;

    /** @var array{styles: list<string>, scripts: list<string>, preload: list<string>}|null */
    private ?array $resolvedAssets = null;

    /**
     * @param array<string, mixed> $config property overrides (see class docblock)
     */
    public function __construct(
        array $config = [],
        public ?\Oikaze\Assets\AssetManager $assetsManager = null,
    ) {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    /**
     * Renders the SPA shell as a 200 HTML response.
     *
     * @param array<string, mixed> $initialData page-level initial data (GET)
     */
    public function render(ServerRequestInterface $request, array $initialData = []): ResponseInterface
    {
        $boot = $this->boot($request, $initialData);
        $body = $this->shell($request, $boot);

        $response = new \Nyholm\Psr7\Response(200);
        $response->getBody()->write($body);

        return $response
            ->withHeader('Content-Type', 'text/html; charset=UTF-8')
            ->withHeader('Cache-Control', 'no-cache');
    }

    /**
     * JSON-safe boot payload for the client.
     *
     * @param array<string, mixed> $initialData
     * @return array<string, mixed>
     */
    public function boot(ServerRequestInterface $request, array $initialData = []): array
    {
        $path = $request->getUri()->getPath();
        $query = $request->getUri()->getQuery();

        return [
            'basePath' => $this->basePath,
            'url' => $path . ($query !== '' ? '?' . $query : ''),
            'route' => trim($path, '/'),
            'locale' => I18N::locale(),
            'csrf' => $this->csrf($request),
            'user' => $this->user($request),
            'flash' => $this->flash($request),
            'routes' => $this->routes,
            'initialData' => $initialData,
            'config' => [
                'apiPrefixes' => $this->apiPrefixes,
                'mountId' => $this->mountId,
            ],
        ];
    }

    /**
     * Resolved asset URLs for the shell.
     *
     * @return array{styles: list<string>, scripts: list<string>, runtime: list<string>}
     */
    public function assets(): array
    {
        if ($this->resolvedAssets === null) {
            $resolver = new ManifestResolver(
                $this->manifest,
                $this->manifestFormat,
                $this->devEntry,
                $this->logger,
            );
            $this->resolvedAssets = $resolver->resolve();
        }

        $runtime = [];
        $styles = $this->resolvedAssets['styles'];
        $scripts = $this->resolvedAssets['scripts'];

        if ($this->assetsManager !== null) {
            if ($this->runtime) {
                [$css, $js] = $this->assetsManager->ensure([SpaRuntimeAsset::class]);
                $runtime = array_merge($js, $css);
            }
            if ($this->bundles !== []) {
                [$bundleCss, $bundleJs] = $this->assetsManager->ensure($this->bundles);
                $styles = array_values(array_unique(array_merge($styles, $bundleCss)));
                $scripts = array_values(array_unique(array_merge($scripts, $bundleJs)));
            }
        }

        return [
            'styles' => $styles,
            'scripts' => $scripts,
            'runtime' => $runtime,
        ];
    }

    /**
     * Whether a request may be answered with the shell (used by
     * {@see SpaFallbackMiddleware}).
     */
    public function acceptsAsShell(ServerRequestInterface $request): bool
    {
        $method = strtoupper($request->getMethod());
        if ($method !== 'GET' && !($method === 'HEAD')) {
            return false;
        }

        $path = $request->getUri()->getPath();
        foreach ([...$this->apiPrefixes, ...$this->ignorePaths] as $prefix) {
            if ($prefix !== '' && str_starts_with($path, $prefix)) {
                return false;
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, $this->ignoreExtensions, true)) {
            return false;
        }

        return self::acceptsHtml($request);
    }

    /** Requests with a wildcard or missing Accept header count as HTML-accepting. */
    public static function acceptsHtml(ServerRequestInterface $request): bool
    {
        $accept = trim($request->getHeaderLine('Accept'));
        if ($accept === '' || $accept === '*/*' || $accept === 'text/html,application/xhtml+xml,*/*'
            || str_contains($accept, '/*')) {
            return true;
        }

        foreach (explode(',', $accept) as $part) {
            $type = strtolower(trim(explode(';', $part)[0]));
            if ($type === 'text/html' || $type === 'application/xhtml+xml' || $type === '*/*') {
                return true;
            }
        }

        return false;
    }

    // ---- internals ----------------------------------------------------------------

    /**
     * The full HTML shell (default markup, or the custom shellView).
     *
     * @param array<string, mixed> $boot
     */
    private function shell(ServerRequestInterface $request, array $boot): string
    {
        $assets = $this->assets();
        $tags = $this->assetTags($assets);

        if ($this->shellView !== null) {
            return $this->renderShellView($request, $boot, $assets, $tags);
        }

        $title = Html::encode($this->title ?? 'App');

        $html = '<!DOCTYPE html>' . "\n"
            . '<html lang="' . Html::encode($boot['locale']) . '">' . "\n"
            . '<head>' . "\n"
            . '    <meta charset="UTF-8">' . "\n"
            . '    <meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
            . '    <title>' . $title . '</title>' . "\n"
            . $tags['styles']
            . $tags['preloads']
            . '    ' . $this->bootTag($boot) . "\n"
            . '</head>' . "\n"
            . '<body>' . "\n"
            . '    <div id="' . Html::encode($this->mountId) . '"></div>' . "\n"
            . $tags['scripts']
            . '</body>' . "\n"
            . '</html>' . "\n";

        return $html;
    }

    /**
     * Embeds the boot payload safely: `</script>` and co. never terminate the
     * JSON thanks to JSON_HEX_* flags, and `application/json` script data is
     * not executed by browsers.
     *
     * @param array<string, mixed> $boot
     */
    private function bootTag(array $boot): string
    {
        $json = (string) json_encode(
            $boot,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
        );

        return '<script type="application/json" id="oikaze-boot"' . $this->nonceAttribute() . '>'
            . $json . '</script>';
    }

    /**
     * @param array{styles: list<string>, scripts: list<string>, runtime: list<string>} $assets
     * @return array{styles: string, preloads: string, scripts: string} HTML fragments
     */
    private function assetTags(array $assets): array
    {
        $stylesHtml = '';
        foreach ($assets['styles'] as $style) {
            $stylesHtml .= '    <link rel="stylesheet" href="' . Html::encode($style) . '"' . $this->nonceAttribute() . '>' . "\n";
        }

        $preloadsHtml = '';
        foreach ($this->resolvedAssets['preload'] ?? [] as $preload) {
            $preloadsHtml .= '    <link rel="modulepreload" href="' . Html::encode($preload) . '"' . $this->nonceAttribute() . '>' . "\n";
        }

        $scriptsHtml = '';
        $emit = static function (string $url) use (&$scriptsHtml): void {
            $scriptsHtml .= '    <script type="module" src="' . Html::encode($url) . '"></script>' . "\n";
        };

        foreach ($assets['runtime'] as $url) {
            $emit($url);
        }

        if ($this->devServer !== null) {
            // development: Vite dev server entry (separate origin; adjust CSP accordingly)
            $scriptsHtml .= '    <script type="module" src="' . Html::encode($this->devUrl('/@vite/client')) . '"></script>' . "\n";
            $emit($this->devUrl('/' . ltrim($this->devEntry, '/')));
        }

        foreach ($assets['scripts'] as $url) {
            $emit($url);
        }

        return ['styles' => $stylesHtml, 'preloads' => $preloadsHtml, 'scripts' => $scriptsHtml];
    }

    private function devUrl(string $suffix): string
    {
        return rtrim((string) $this->devServer, '/') . $suffix;
    }

    private function nonceAttribute(): string
    {
        return $this->cspNonce !== null && $this->cspNonce !== ''
            ? ' nonce="' . Html::encode($this->cspNonce) . '"' : '';
    }

    /**
     * @param array<string, mixed> $boot
     * @param array{styles: list<string>, scripts: list<string>, runtime: list<string>} $assets
     * @param array{styles: string, preloads: string, scripts: string} $tags
     */
    private function renderShellView(ServerRequestInterface $request, array $boot, array $assets, array $tags): string
    {
        $view = (string) $this->shellView;
        if (!is_file($view)) {
            throw new \Oikaze\Base\InvalidConfigException("SPA shell view \"$view\" does not exist.");
        }

        $bootJson = (string) json_encode(
            $boot,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
        );

        extract([
            'boot' => $boot,
            'bootJson' => $bootJson,
            'bootTag' => $this->bootTag($boot),
            'mountId' => $this->mountId,
            'title' => $this->title ?? 'App',
            'cspNonce' => $this->cspNonce,
            'styles' => $assets['styles'],
            'scripts' => $assets['scripts'],
            'runtime' => $assets['runtime'],
            'preloads' => $this->resolvedAssets['preload'] ?? [],
            'styleTags' => $tags['styles'],
            'preloadTags' => $tags['preloads'],
            'scriptTags' => $tags['scripts'],
        ], EXTR_SKIP);

        ob_start();
        try {
            require $view;

            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }

    /**
     * @return array{token: string, param: string, header: string}
     */
    private function csrf(ServerRequestInterface $request): array
    {
        $token = (string) ($request->getAttribute('csrf_token') ?? '');

        return ['token' => $token, 'param' => '_csrf', 'header' => 'X-CSRF-Token'];
    }

    /**
     * Safe public attributes of the logged-in identity only.
     *
     * @return array<string, mixed>|null
     */
    private function user(ServerRequestInterface $request): mixed
    {
        $auth = $request->getAttribute('user');
        if (!$auth instanceof AuthUser) {
            $auth = null;
        }
        $identity = $auth?->getIdentity();
        if ($identity === null || !method_exists($identity, 'getAttributeValue')) {
            return null;
        }

        $user = [];
        foreach ($this->userAttributes as $attribute) {
            if (!is_string($attribute) || $attribute === '') {
                continue;
            }
            $value = $identity->getAttributeValue((string) $attribute);
            if (is_scalar($value) || $value === null) {
                $user[(string) $attribute] = $value;
            }
        }

        return $user;
    }

    /**
     * Current (not yet consumed) session flashes.
     *
     * @return array<string, mixed>
     */
    private function flash(ServerRequestInterface $request): array
    {
        $session = $request->getAttribute('session');
        if (!$session instanceof SessionStoreInterface) {
            return [];
        }

        return $session->getAllFlashes(false);
    }
}
