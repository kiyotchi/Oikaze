<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Base\HttpException;
use Oikaze\Base\Inflector;
use Oikaze\Base\NotFoundException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Resolves a URL path into controller class / action / parameters and builds
 * URLs from routes (M21: rules / suffix / createUrl / parseRequest).
 *
 * Default convention:
 *   /{controller}                    -> SiteController::actionIndex
 *   /{controller}/{action}           -> Controller::actionCamelCase(action)
 *   /{controller}/{action}/{id}...   -> action with positional parameters
 *   /{controller}/{id}...            -> actionIndex with positional parameters
 *
 * Path prefixes map URL namespaces onto controller namespaces:
 *   ['/api/v1/' => 'app\\controllers\\api']
 *
 * URL rules (Yii2 style, checked before the convention):
 *   ['post/<id:\d+>' => 'post/view']
 *
 * Controllers implementing {@see RestController} get verb-based routing:
 * GET/POST /c, GET/PUT/DELETE /c/{id}.
 */
final class UrlResolver
{
    /**
     * @param array<int|string, mixed> $rules URL rules: pattern => route strings,
     *        config arrays `['pattern'=>..., 'route'=>..., 'defaults'=>[...]]`, or UrlRule instances
     * @param bool $enablePrettyUrl false = `index.php?r=route&...` form
     * @param string|null $suffix optional pretty URL suffix (e.g. '.html')
     * @param string $scriptName script entry used when enablePrettyUrl is false
     * @param string $baseUrl base URL for absolute URL generation (e.g. 'https://example.com')
     */
    public function __construct(
        public string $controllerNamespace = 'app\\controllers',
        public string $defaultController = 'site',
        /** @var array<string, string> URL prefix => controller namespace */
        public array $pathPrefixes = [],
        /** @var array<string, class-string> explicit route id => controller class */
        public array $classMap = [],
        public array $rules = [],
        public bool $enablePrettyUrl = true,
        public ?string $suffix = null,
        public string $scriptName = '/index.php',
        public string $baseUrl = '',
        /**
         * Module map (populated by Application from configured Module instances):
         * [id => ['controllerNamespace' => string, 'defaultController' => string, 'modules' => [...]]]
         *
         * @var array<string, array<string, mixed>>
         */
        public array $modules = [],
    ) {
    }

    /**
     * Resolves a path using rules first, then the convention.
     *
     * @param string $path the URL path (without query string)
     * @param string|null $method effective HTTP method (null = GET)
     *
     * @return array{class: class-string, id: string, action: string, params: array<int|string, string>, module: ?string}
     *
     * @throws NotFoundException when the controller class does not exist
     * @throws HttpException     when a REST verb is not allowed
     */
    public function resolve(string $path, ?string $method = null): array
    {
        $method = strtoupper($method ?? 'GET');

        if ($this->enablePrettyUrl) {
            $normalized = $this->normalizePath($path);
            $match = $this->matchRules($normalized);
            if ($match !== null) {
                return $this->resolveRoute($match['route'], $match['params'], $method);
            }
            $path = $normalized;
        }

        return $this->resolveConvention($path, $method);
    }

    /**
     * Resolves a PSR-7 request (supports `?r=route` when enablePrettyUrl is false).
     *
     * @return array{class: class-string, id: string, action: string, params: array<int|string, string>, module: ?string}
     */
    public function resolveRequest(ServerRequestInterface $request): array
    {
        $method = strtoupper($request->getMethod());

        if (!$this->enablePrettyUrl) {
            $query = $request->getQueryParams();
            $route = $query['r'] ?? null;
            if (is_string($route) && trim($route, '/') !== '') {
                unset($query['r']);
                /** @var array<int|string, string> $params */
                $params = array_filter($query, static fn (mixed $v): bool => is_scalar($v));
                $params = array_map(static fn (mixed $v): string => (string) $v, $params);

                return $this->resolveRoute($route, $params, $method);
            }
        }

        return $this->resolve($request->getUri()->getPath(), $method);
    }

    /**
     * Parses a path or PSR-7 request into a route + named params.
     *
     * @return array{route: string, params: array<int|string, mixed>}
     */
    public function parseRequest(ServerRequestInterface|string $pathOrRequest, string $method = 'GET'): array
    {
        $query = [];
        if ($pathOrRequest instanceof ServerRequestInterface) {
            $path = $pathOrRequest->getUri()->getPath();
            $query = $pathOrRequest->getQueryParams();
            $method = $pathOrRequest->getMethod();
        } else {
            $path = $pathOrRequest;
            $pos = strpos($path, '?');
            if ($pos !== false) {
                $queryString = substr($path, $pos + 1);
                $path = substr($path, 0, $pos);
                parse_str($queryString, $query);
            }
        }
        $method = strtoupper($method);

        if (!$this->enablePrettyUrl) {
            $route = $query['r'] ?? null;
            if (is_string($route) && trim($route, '/') !== '') {
                unset($query['r']);

                return ['route' => trim($route, '/'), 'params' => $query];
            }
        }

        $normalized = $this->enablePrettyUrl ? $this->normalizePath($path) : ('/' . trim($path, '/'));
        if ($this->enablePrettyUrl) {
            $match = $this->matchRules($normalized);
            if ($match !== null) {
                return $match;
            }
        }

        $resolved = $this->resolveConvention($normalized, $method);
        $route = ($resolved['module'] !== null ? $resolved['module'] . '/' : '')
            . $resolved['id'] . '/' . $resolved['action'];

        return [
            'route' => $route,
            'params' => $resolved['params'],
        ];
    }

    /**
     * Generates a URL from a route and params.
     *
     * @param array<string, mixed> $params
     */
    public function createUrl(string $route, array $params = [], bool $absolute = false): string
    {
        $route = trim($route, '/');

        if ($route === '') {
            $url = $this->enablePrettyUrl ? '/' : '/' . ltrim($this->scriptName, '/');
        } elseif (!$this->enablePrettyUrl) {
            $script = '/' . ltrim($this->scriptName, '/');
            $url = $script . '?r=' . str_replace('%2F', '/', rawurlencode($route));
            $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            if ($query !== '') {
                $url .= '&' . $query;
            }
        } else {
            $url = null;
            foreach ($this->compiledRules() as $rule) {
                $candidate = $rule->createUrl($route, $params);
                if ($candidate !== null) {
                    $url = $this->applySuffix($candidate);
                    break;
                }
            }
            if ($url === null) {
                $path = implode('/', array_map('rawurlencode', explode('/', $route)));
                $url = '/' . $path;
                if ($this->suffix !== null && $this->suffix !== '') {
                    $url .= $this->suffix;
                }
                $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
                if ($query !== '') {
                    $url .= '?' . $query;
                }
            }
        }

        if ($absolute) {
            $base = $this->resolveBaseUrl();
            if ($base !== '') {
                return rtrim($base, '/') . $url;
            }
        }

        return $url;
    }

    /**
     * @return list<UrlRule>
     */
    private function compiledRules(): array
    {
        $rules = [];
        foreach ($this->rules as $key => $value) {
            if ($value instanceof UrlRule) {
                $rules[] = $value;
            } elseif (is_string($key) && is_string($value)) {
                $rules[] = new UrlRule($key, $value);
            } elseif (is_array($value) && isset($value['pattern'], $value['route'])
                && is_string($value['pattern']) && is_string($value['route'])
            ) {
                $defaults = isset($value['defaults']) && is_array($value['defaults']) ? $value['defaults'] : [];
                $rules[] = new UrlRule($value['pattern'], $value['route'], $defaults);
            }
        }

        return $rules;
    }

    /**
     * @return array{route: string, params: array<int|string, mixed>}|null
     */
    private function matchRules(string $normalizedPath): ?array
    {
        $path = trim($normalizedPath, '/');
        foreach ($this->compiledRules() as $rule) {
            $match = $rule->parseRequest($path);
            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array{class: class-string, id: string, action: string, params: array<int|string, string>, module: ?string}
     */
    private function resolveRoute(string $route, array $params, string $method): array
    {
        $route = trim($route, '/');
        $segments = $route === '' ? [] : explode('/', $route);

        $module = $this->walkModules($segments);
        $modulePath = $module['modulePath'];
        $moduleName = $modulePath === [] ? null : implode('/', $modulePath);
        $rest = $module['rest'];

        if ($moduleName !== null) {
            $config = $module['config'] ?? [];
            $controllerId = $rest[0] ?? (string) ($config['defaultController'] ?? 'default');
            $action = $rest[1] ?? 'index';
            $prefix = $moduleName . '/' . $controllerId;
            $class = $this->classMap[$route] ?? $this->classMap[$prefix] ?? $this->classMap[$controllerId] ?? null;
            if ($class === null) {
                $moduleNamespace = isset($config['controllerNamespace']) && is_string($config['controllerNamespace'])
                    ? $config['controllerNamespace']
                    : $this->controllerNamespace;
                $class = ($moduleNamespace === '' ? '' : $moduleNamespace . '\\')
                    . Inflector::id2Pascal($controllerId) . 'Controller';
                if (!class_exists($class)) {
                    throw new NotFoundException("Unable to resolve controller for route \"$route\".");
                }
            }
        } else {
            $controllerId = $segments[0] ?? $this->defaultController;
            $action = $segments[1] ?? 'index';
            $class = $this->classMap[$route] ?? $this->classMap[$controllerId] ?? null;
            if ($class === null) {
                $class = ($this->controllerNamespace === '' ? '' : $this->controllerNamespace . '\\')
                    . Inflector::id2Pascal($controllerId) . 'Controller';
                if (!class_exists($class)) {
                    throw new NotFoundException("Unable to resolve controller for route \"$route\".");
                }
            }
        }

        $possibleAction = 'action' . ucfirst(Inflector::id2camel($action));
        if (!method_exists($class, $possibleAction)) {
            throw new NotFoundException("Unable to resolve action for route \"$route\".");
        }

        $stringParams = [];
        foreach ($params as $key => $value) {
            if (is_scalar($value)) {
                $stringParams[$key] = (string) $value;
            }
        }

        return ['class' => $class, 'id' => $controllerId, 'action' => $action, 'params' => $stringParams, 'module' => $moduleName];
    }

    /**
     * Convention-based resolution (M1) with module-aware routing (M25).
     *
     * @return array{class: class-string, id: string, action: string, params: array<int|string, string>, module: ?string}
     */
    private function resolveConvention(string $path, string $method): array
    {
        $path = '/' . trim($path, '/');

        $namespace = $this->controllerNamespace;
        foreach ($this->pathPrefixes as $prefix => $prefixNamespace) {
            if (str_starts_with($path, $prefix)) {
                $path = '/' . trim(substr($path, \strlen($prefix)), '/');
                $namespace = $prefixNamespace;
                break;
            }
        }

        $segments = trim($path, '/') === '' ? [] : explode('/', trim($path, '/'));
        $segments = array_values(array_filter($segments, static fn (string $s): bool => $s !== ''));

        $module = $this->walkModules($segments);
        $modulePath = $module['modulePath'];
        $moduleName = $modulePath === [] ? null : implode('/', $modulePath);

        if ($moduleName !== null) {
            $config = $module['config'] ?? [];
            $rest = $module['rest'];
            if ($rest === []) {
                $controllerId = (string) ($config['defaultController'] ?? 'default');
                $arguments = [];
            } else {
                $controllerId = $rest[0];
                $arguments = array_slice($rest, 1);
            }
            $moduleNamespace = isset($config['controllerNamespace']) && is_string($config['controllerNamespace'])
                ? $config['controllerNamespace']
                : $namespace;
            $class = $this->classMap[$moduleName . '/' . $controllerId] ?? $this->classMap[$controllerId] ?? null;
            if ($class === null) {
                $class = ($moduleNamespace === '' ? '' : $moduleNamespace . '\\')
                    . Inflector::id2Pascal($controllerId) . 'Controller';
                if (!class_exists($class)) {
                    throw new NotFoundException("Unable to resolve controller for path \"$path\".");
                }
            }
        } else {
            if ($segments === []) {
                $segments = [$this->defaultController];
            }
            $controllerId = $segments[0];
            $arguments = array_slice($segments, 1);
            $class = $this->classMap[trim($path, '/')] ?? $this->classMap[$controllerId] ?? null;

            // M96: サブディレクトリ配置コントローラー(/admin/posts → controllers/admin/PostsController)。
            // クラスが実在する区分のみで解決(既存の flat ルートを壊さない)。
            $nested = null;
            if ($class === null && \count($segments) >= 2) {
                $nested = $this->resolveNestedController((string) $namespace, $segments);
                if ($nested !== null) {
                    [$class, $controllerId, $consumed] = $nested;
                    $arguments = array_slice($segments, $consumed); // 残り = action/引数(従来と同様)
                }
            }

            if ($class === null) {
                $class = ($namespace === '' ? '' : $namespace . '\\')
                    . Inflector::id2Pascal($controllerId) . 'Controller';

                if (!class_exists($class)) {
                    throw new NotFoundException("Unable to resolve controller for path \"$path\".");
                }
            }
        }

        // REST controllers get verb-based action selection
        if (is_subclass_of($class, RestController::class)) {
            return $this->resolveRest($class, $arguments, $controllerId, $method, $path, $moduleName);
        }

        if ($arguments === []) {
            return ['class' => $class, 'id' => $controllerId, 'action' => 'index', 'params' => [], 'module' => $moduleName];
        }

        $possibleAction = 'action' . ucfirst(Inflector::id2camel($arguments[0]));
        if (method_exists($class, $possibleAction)) {
            return [
                'class' => $class,
                'id' => $controllerId,
                'action' => $arguments[0],
                'params' => array_slice($arguments, 1),
                'module' => $moduleName,
            ];
        }

        // No matching action: treat the rest as positional parameters of the default action.
        return ['class' => $class, 'id' => $controllerId, 'action' => 'index', 'params' => $arguments, 'module' => $moduleName];
    }

    /**
     * M96: サブディレクトリ コントローラー解決。先頭 k 個をディレクトリ、次を
     * コントローラーとみなし、実在する最も深い区分を返す。
     * 例: [admin, posts, view, 3] → controllers/admin/PostsController・controllerId admin/posts
     *
     * @param list<string> $segments
     * @return array{0: class-string, 1: string, 2: int}|null [class, controllerId, consumed]
     */
    private function resolveNestedController(string $namespace, array $segments): ?array
    {
        $max = \count($segments);
        for ($dirs = $max - 1; $dirs >= 1; $dirs--) {
            $head = array_slice($segments, 0, $dirs);
            $tail = $segments[$dirs];
            $class = ($namespace === '' ? '' : $namespace . '\\');
            foreach ($head as $dir) {
                $class .= Inflector::id2Pascal($dir) . '\\';
            }
            $class .= Inflector::id2Pascal($tail) . 'Controller';
            if (class_exists($class)) {
                return [
                    $class,
                    implode('/', [...$head, $tail]), // controllerId は kebab 連結('admin/posts')
                    $dirs + 1,
                ];
            }
        }

        return null;
    }

    /**
     * Walks leading path segments through the module map.
     *
     * @param list<string> $segments
     * @return array{modulePath: list<string>, config: array<string, mixed>|null, rest: list<string>}
     */
    private function walkModules(array $segments): array
    {
        $modulePath = [];
        $config = null;
        $modules = $this->modules;
        $rest = $segments;

        while ($rest !== []) {
            $id = $rest[0];
            $entry = $modules[$id] ?? null;
            if (!is_array($entry)) {
                break;
            }
            $modulePath[] = $id;
            $config = $entry;
            array_shift($rest);
            $children = $entry['modules'] ?? null;
            $modules = is_array($children) ? $children : [];
        }

        return ['modulePath' => $modulePath, 'config' => $config, 'rest' => $rest];
    }

    /**
     * @param class-string $class
     * @param list<string> $rest
     * @return array{class: class-string, id: string, action: string, params: array<int|string, string>, module: ?string}
     */
    private function resolveRest(string $class, array $rest, string $controllerId, string $method, string $path, ?string $module = null): array
    {
        if ($rest === []) {
            return match (true) {
                $method === 'GET' => ['class' => $class, 'id' => $controllerId, 'action' => 'index', 'params' => [], 'module' => $module],
                $method === 'POST' => ['class' => $class, 'id' => $controllerId, 'action' => 'create', 'params' => [], 'module' => $module],
                default => throw new HttpException(405, "Method \"$method\" not allowed on this collection."),
            };
        }

        if (ctype_digit((string) $rest[0])) {
            $params = [(string) $rest[0]];

            return match (true) {
                $method === 'GET' => ['class' => $class, 'id' => $controllerId, 'action' => 'view', 'params' => $params, 'module' => $module],
                $method === 'PUT' || $method === 'PATCH' => ['class' => $class, 'id' => $controllerId, 'action' => 'update', 'params' => $params, 'module' => $module],
                $method === 'DELETE' => ['class' => $class, 'id' => $controllerId, 'action' => 'delete', 'params' => $params, 'module' => $module],
                default => throw new HttpException(405, "Method \"$method\" not allowed for resources."),
            };
        }

        // non-numeric segment: fall back to explicit actions (e.g. /docs, /search)
        $action = Inflector::id2camel($rest[0]);
        if (method_exists($class, 'action' . ucfirst($action))) {
            return [
                'class' => $class,
                'id' => $controllerId,
                'action' => $rest[0],
                'params' => array_slice($rest, 1),
                'module' => $module,
            ];
        }

        throw new NotFoundException("Unable to resolve REST route \"$path\".");
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        if ($this->suffix !== null && $this->suffix !== '' && str_ends_with($path, $this->suffix)) {
            $path = substr($path, 0, -\strlen($this->suffix));
            $path = '/' . trim($path, '/');
        }

        return $path;
    }

    private function applySuffix(string $url): string
    {
        if ($this->suffix === null || $this->suffix === '') {
            return $url;
        }
        $queryPos = strpos($url, '?');
        $path = $queryPos === false ? $url : substr($url, 0, $queryPos);
        $query = $queryPos === false ? '' : substr($url, $queryPos);
        if (!str_ends_with($path, $this->suffix)) {
            $path .= $this->suffix;
        }

        return $path . $query;
    }

    private function resolveBaseUrl(): string
    {
        if ($this->baseUrl !== '') {
            return $this->baseUrl;
        }
        if (\PHP_SAPI !== 'cli' && isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
            $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

            return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        }

        return '';
    }
}
