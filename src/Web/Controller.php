<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Base\InvalidRouteException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Base controller. Actions are public `actionXxx()` methods.
 */
abstract class Controller
{
    /** @var string|null layout view name; null falls back to Module layout then Application::$layout */
    public ?string $layout = null;

    /**
     * M101: layout へ引き渡すパンくず(Yii2 相当)。キー=ラベル・値=URL(null=現在地)。
     *
     * @var array<int|string, string|null>
     */
    public array $breadcrumbs = [];

    /** owning module when routed through a Module (M25); null for application controllers */
    public ?\Oikaze\Base\Module $module = null;

    /**
     * Default template engine for this controller: 'php' | 'blade'.
     * null follows Application::$viewEngine; render()/renderAjax() may override per call (M52).
     */
    public ?string $viewEngine = null;

    /**
     * @param string $id controller id as resolved from the URL
     * @param Application $app the owning application
     */
    public function __construct(
        public readonly string $id,
        protected readonly Application $app,
    ) {
    }

    /**
     * Runs an action by binding parameters from: explicit $params (positional),
     * body params (POST), query params.
     *
     * @param array<int|string, mixed> $params positional parameters (int keys) or named route params (string keys)
     */
    public function runAction(string $id, array $params = [], ?ServerRequestInterface $request = null): ResponseInterface
    {
        $method = 'action' . ($id === '' ? 'Index' : ucfirst((string) \Oikaze\Base\Inflector::id2camel($id)));

        if (!method_exists($this, $method)) {
            throw new \Oikaze\Base\InvalidRouteException("Unknown action \"$id\" on controller \"$this->id\".");
        }

        $reflection = new \ReflectionMethod($this, $method);
        $arguments = [];
        $positionalIndex = 0;

        $parsedBody = $request?->getParsedBody();
        $bodyParams = is_array($parsedBody) ? $parsedBody : [];
        $queryParams = $request !== null ? $request->getQueryParams() : [];

        $namedRouteParams = [];
        $positionalParams = [];
        foreach ($params as $key => $value) {
            if (is_int($key)) {
                $positionalParams[] = $value;
            } else {
                $namedRouteParams[(string) $key] = $value;
            }
        }

        foreach ($reflection->getParameters() as $parameter) {
            $name = $parameter->getName();
            $type = $parameter->getType();

            if (array_key_exists($name, $namedRouteParams)) {
                $arguments[] = $this->cast($namedRouteParams[$name], $type);

                continue;
            }

            if ($positionalIndex < \count($positionalParams)) {
                $raw = $positionalParams[$positionalIndex++];
                $arguments[] = $this->cast($raw, $type);

                continue;
            }

            if (array_key_exists($name, $bodyParams)) {
                $arguments[] = $this->cast($bodyParams[$name], $type);

                continue;
            }

            if (array_key_exists($name, $queryParams)) {
                $arguments[] = $this->cast($queryParams[$name], $type);

                continue;
            }

            // route/request objects and container services can be injected
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if ($typeName === ServerRequestInterface::class) {
                    if ($request !== null) {
                        $arguments[] = $request;

                        continue;
                    }
                }
                if ($this->app->container->has($typeName)) {
                    $arguments[] = $this->app->container->get($typeName);

                    continue;
                }
            }

            if ($parameter->isDefaultValueAvailable()) {
                continue;
            }

            if ($parameter->allowsNull()) {
                $arguments[] = null;

                continue;
            }

            throw new \Oikaze\Base\InvalidRouteException("Missing parameter \"$name\" for action \"$this->id/$id\".");
        }

        $result = $this->{$method}(...$arguments);

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        if (is_string($result)) {
            $response = new Response(200);
            $response->getBody()->write($result);

            return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
        }

        // Arrays and scalars are returned as JSON for API-style actions.
        $response = new Response(200);
        $response->getBody()->write((string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    private function cast(mixed $raw, ?\ReflectionType $type): mixed
    {
        if ($type instanceof \ReflectionNamedType && $type->isBuiltin()
            && is_scalar($raw) && $type->getName() !== 'string') {
            return match ($type->getName()) {
                'int' => (int) $raw,
                'float' => (float) $raw,
                'bool' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
                default => $raw,
            };
        }

        return $raw;
    }

    /**
     * Ajax validation early branch (M16, Yii2 `enableAjaxValidation`):
     * returns a 200 JSON response when the request is an Ajax validation
     * request, otherwise null (caller keeps the normal POST flow).
     *
     *   if ($response = $this->validateAjax($request, $item)) {
     *       return $response;
     *   }
     *
     * @param list<string>|null $attributes attributes to validate (null = all)
     */
    public function validateAjax(
        ServerRequestInterface $request,
        \Oikaze\Validators\ValidatesModel $model,
        ?array $attributes = null,
    ): ?ResponseInterface {
        if (!AjaxValidation::requested($request)) {
            return null;
        }

        $response = new Response(200);
        $response->getBody()->write(AjaxValidation::validateRequest($request, $model, $attributes));

        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    /**
     * Renders a view located at {viewPath}/{controllerId}/{view}(.blade.php|.php),
     * optionally wrapped in the layout {viewPath}/layouts/{layout}(.blade.php|.php).
     *
     * The engine is resolved from $engine (method override) > $this->viewEngine
     * (controller override) > Application::$viewEngine (app default) > 'php'.
     * With the blade engine, extensionless names resolve to .blade.php first.
     *
     * @param array<string, mixed> $params
     * @param string|null $engine 'php' | 'blade' | null (inherit)
     */
    public function render(string $view, array $params = [], ?string $engine = null): string
    {
        $resolvedEngine = $this->resolveEngine($engine);
        // isolate blade @section/@push state across top-level render calls (M52)
        $this->app->view->flushBladeState();

        $session = $this->session();
        $params['flash'] = $params['flash'] ?? ($session !== null ? $session->getAllFlashes() : []);
        $params['view'] = $params['view'] ?? $this->app->view;

        $content = $this->app->view->renderFile(
            $this->viewFile($view, $resolvedEngine),
            $params,
        );

        $layout = $this->layout ?? $this->module?->getLayout() ?? $this->app->layout;
        if ($layout === null) {
            return $content;
        }

        // M101: layout ファイルが存在しない構成のときはコンテンツだけを返す
        // (テスト・簡易環境で layout 無しでも 404 にしない — Yii は error だが親切挙動)。
        if (!is_file((string) $this->layoutFile($layout, $resolvedEngine))) {
            return $content;
        }

        return $this->app->view->renderFile(
            $this->layoutFile($layout, $resolvedEngine),
            [
                'content' => $content,
                'view' => $this->app->view,
                'user' => $this->app->container->get(\Oikaze\Auth\User::class),
                'flash' => $params['flash'],
                // M101: コントローラーが持つパンくずを layout へ(render 引数でも上書き可)
                'breadcrumbs' => is_array($params['breadcrumbs'] ?? null)
                    ? $params['breadcrumbs']
                    : $this->breadcrumbs,
                // M101: パンくずの親格納先(レイアウトから Yii1 パラメータ風に参照可)
                'params' => ['breadcrumbs' => is_array($params['breadcrumbs'] ?? null)
                    ? $params['breadcrumbs']
                    : $this->breadcrumbs],
            ],
        );
    }

    /**
     * Renders a controller view without the layout (M24, for Ajax/PJAX responses).
     *
     * @param array<string, mixed> $params
     * @param string|null $engine 'php' | 'blade' | null (inherit)
     */
    public function renderAjax(string $view, array $params = [], ?string $engine = null): string
    {
        $resolvedEngine = $this->resolveEngine($engine);
        // isolate blade @section/@push state across top-level render calls (M52)
        $this->app->view->flushBladeState();

        return $this->app->view->renderAjax(
            $this->viewFile($view, $resolvedEngine),
            $params,
        );
    }

    /**
     * Renders with the blade engine regardless of controller/app defaults (M52 sugar
     * for render($view, $params, 'blade')).
     *
     * @param array<string, mixed> $params
     */
    public function renderBlade(string $view, array $params = []): string
    {
        return $this->render($view, $params, 'blade');
    }

    /**
     * Resolves the engine for a render call: method > controller > app default (M52).
     */
    private function resolveEngine(?string $engine): string
    {
        $resolved = $engine ?? $this->viewEngine ?? $this->app->viewEngine;
        if ($resolved !== 'php' && $resolved !== 'blade') {
            throw new \Oikaze\Base\InvalidConfigException(
                "Unknown viewEngine \"$resolved\" on controller \"$this->id\". Supported values: php, blade.",
            );
        }

        return $resolved;
    }

    /**
     * Resolves an extensionless view name against the engine: blade tries
     * .blade.php first; explicit extensions pass through (M52).
     */
    private function viewFile(string $view, string $engine): string
    {
        $path = $this->viewBasePath() . '/' . $this->id . '/' . $view;
        if (str_ends_with($path, '.php')) {
            return $path; // explicit .php / .blade.php passes through
        }
        if ($engine === 'blade') {
            $blade = $path . '.blade.php';
            if (is_file($blade)) {
                return $blade;
            }
        }

        return $path . '.php';
    }

    /**
     * Base directory for controller views: module viewPath when inside a module.
     */
    private function viewBasePath(): string
    {
        if ($this->module !== null) {
            $moduleViewPath = $this->module->getViewPath();
            if ($moduleViewPath !== '') {
                return $moduleViewPath;
            }
        }

        return rtrim($this->app->viewPath, '/');
    }

    /**
     * Locates a layout file: module viewPath/layouts first (walking up the
     * module chain), then application viewPath/layouts. With the blade engine,
     * .blade.php layouts are tried first (M52).
     */
    private function layoutFile(string $layout, string $engine = 'php'): string
    {
        $module = $this->module;
        $exts = $engine === 'blade' ? ['.blade.php', '.php'] : ['.php'];
        while ($module !== null) {
            $moduleViewPath = $module->getViewPath();
            if ($moduleViewPath !== '') {
                foreach ($exts as $ext) {
                    $candidate = $moduleViewPath . '/layouts/' . $layout . $ext;
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
            $module = $module->parent;
        }

        foreach ($exts as $ext) {
            $candidate = rtrim($this->app->viewPath, '/') . '/layouts/' . $layout . $ext;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return rtrim($this->app->viewPath, '/') . '/layouts/' . $layout . '.php';
    }

    /**
     * Session store configured on the application, if any (M23 flash support).
     */
    private function session(): ?\Oikaze\Web\Session\SessionStoreInterface
    {
        $container = $this->app->container;
        foreach ([\Oikaze\Web\Session\Session::class, \Oikaze\Web\Session\SessionStoreInterface::class] as $id) {
            if ($container->hasDefinition($id)) {
                $session = $container->get($id);
                if ($session instanceof \Oikaze\Web\Session\SessionStoreInterface) {
                    return $session;
                }
            }
        }

        return null;
    }

    /**
     * Gets or sets a flash message (M23).
     * With a non-null $value it stores the flash and returns it; otherwise returns the flash value.
     */
    public function flash(string $key, mixed $value = null): mixed
    {
        $session = $this->session();
        if ($session === null) {
            return $value;
        }
        if ($value !== null) {
            $session->setFlash($key, $value);

            return $value;
        }

        return $session->getFlash($key);
    }

    /**
     * Sets a flash message and returns a redirect response (M23).
     */
    public function redirectWithFlash(string $url, string $key, mixed $value, int $status = 302): ResponseInterface
    {
        $session = $this->session();
        $session?->setFlash($key, $value);

        return $this->redirect($url, $status);
    }

    /**
     * Returns a JSON response.
     */
    public function asJson(mixed $data, int $status = 200): ResponseInterface
    {
        $response = new Response($status);
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    /**
     * Returns a plain text response (yaml/docs and friends).
     */
    public function asText(string $text, string $contentType = 'text/plain; charset=UTF-8'): ResponseInterface
    {
        $response = new Response(200);
        $response->getBody()->write($text);

        return $response->withHeader('Content-Type', $contentType);
    }

    /**
     * Returns a redirect response.
     */
    public function redirect(string $url, int $status = 302): ResponseInterface
    {
        $response = new Response($status);

        return $response->withHeader('Location', $url);
    }

    /**
     * Generates a URL for a route using the application's UrlResolver (M21).
     *
     * @param array<string, mixed> $params
     */
    public function createUrl(string $route, array $params = [], bool $absolute = false): string
    {
        return $this->app->urlResolver->createUrl($route, $params, $absolute);
    }

    /**
     * Redirects to a route (convenience wrapper around createUrl + redirect).
     *
     * @param array<string, mixed> $params
     */
    public function redirectTo(string $route, array $params = [], int $status = 302): ResponseInterface
    {
        return $this->redirect($this->createUrl($route, $params), $status);
    }

    /**
     * Content negotiation on the current request's Accept header (M29).
     * Returns the first supported format when nothing matches.
     *
     * @param list<string> $supported e.g. ['json', 'html']
     */
    public function negotiate(array $supported = ['json', 'html'], ?string $default = null): string
    {
        $request = Request::getCurrent();
        $default ??= $supported[0] ?? 'json';

        return ContentNegotiator::pick($request ?? (new \Nyholm\Psr7\ServerRequest('GET', '/')), $supported, $default)
            ?? $default;
    }

    /**
     * Adds pagination headers (M29): `X-Total-Count` and an RFC 8288 `Link`
     * header with first/prev/next/last rels derived from the current request
     * URL and page/per-page query params.
     */
    public function withPagingHeaders(
        ResponseInterface $response,
        ServerRequestInterface $request,
        int $page,
        int $perPage,
        int $total,
    ): ResponseInterface {
        $response = $response->withHeader('X-Total-Count', (string) $total);

        $pageCount = max(1, (int) ceil($total / max(1, $perPage)));
        $links = [];
        foreach (['first' => 1, 'prev' => max(1, $page - 1), 'next' => min($pageCount, $page + 1), 'last' => $pageCount] as $rel => $relPage) {
            if (($rel === 'prev' && $page <= 1) || ($rel === 'next' && $page >= $pageCount)) {
                continue;
            }
            $links[] = '<' . $this->pagingUrl($request, $relPage, $perPage) . '>; rel="' . $rel . '"';
        }
        if ($links !== []) {
            $response = $response->withHeader('Link', implode(', ', $links));
        }

        return $response;
    }

    /** Current request URL with page/per-page rewritten. */
    private function pagingUrl(ServerRequestInterface $request, int $page, int $perPage): string
    {
        $params = $request->getQueryParams();
        $params['page'] = $page;
        $params['per-page'] = $perPage;

        return $request->getUri()->getPath() . '?' . http_build_query($params);
    }
}
