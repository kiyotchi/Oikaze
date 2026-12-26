<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Assets\AssetManager;
use Oikaze\Base\HttpException;
use Oikaze\Base\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Oikaze web application: config -> DI container -> middleware pipeline -> controller dispatch.
 *
 * @phpstan-type Config array{controllerNamespace?: string, viewPath?: string, layout?: string|null,
 *        debug?: bool, locale?: string,
 *        viewEngine?: string, bladePaths?: list<string>, bladeCachePath?: string,
 *        staticTemplates?: array{enabled?: bool, publicPath?: string},
 *        middlewares?: list<MiddlewareInterface|callable|string|array>,
 *        components?: array<string, mixed>,
 *        modules?: array<string, \Oikaze\Base\Module|array<string, mixed>|string>}
 */
final class Application implements RequestHandlerInterface
{
    public \Oikaze\Di\Container $container;
    public UrlResolver $urlResolver;
    public View $view;
    public \Oikaze\Log\Logger $logger;
    public AssetManager $assets;
    public ErrorHandler $errorHandler;

    /** @var list<MiddlewareInterface|callable|string|array<string, mixed>> */
    public array $middlewares = [];

    public string $viewPath;
    public ?string $layout = null;
    public bool $debug = false;

    /** app-default template engine ('php' | 'blade'); controllers/methods may override (M51/M52) */
    public string $viewEngine = 'php';
    public ?\Oikaze\Web\StaticTemplate\StaticTemplateHandler $staticTemplates = null;
    public \Oikaze\Cache\Cache $cache;
    public \Oikaze\Events\EventDispatcher $events;
    public ?\Oikaze\Spa\Spa $spa = null;
    public ?\Oikaze\Web\DebugToolbar $debugToolbar = null;
    public ?\Oikaze\Web\MaintenanceModeMiddleware $maintenance = null;

    /** @var array<string, \Oikaze\Base\Module> */
    private array $moduleInstances = [];

    /**
     * @param array<string, mixed> $config @phpstan-type Config
     */
    public function __construct(
        public string $controllerNamespace = 'app\\controllers',
        array $config = [],
    ) {
        // .env: loaded from CWD by default; customize with envPath, disable with false
        $envPath = $config['envPath'] ?? (\getcwd() ? \getcwd() . '/.env' : null);
        if (is_string($envPath) && $envPath !== '') {
            \Oikaze\Support\Env::load($envPath);
        }

        // M15: locale from config or `.env OIKAZE_LANG` (default ja)
        $locale = $config['locale'] ?? \Oikaze\Support\Env::get('OIKAZE_LANG');
        \Oikaze\Base\I18N::setLocale(is_string($locale) ? $locale : null);

        $this->controllerNamespace = $config['controllerNamespace'] ?? $this->controllerNamespace;
        $this->viewPath = $config['viewPath'] ?? \dirname(__DIR__, 2) . '/views';
        $this->layout = $config['layout'] ?? null;
        $this->debug = (bool) ($config['debug'] ?? false);

        // M51: blade engine option (app default; per-controller/method switches come in M52)
        $viewEngine = $config['viewEngine'] ?? 'php';
        if ($viewEngine !== 'php' && $viewEngine !== 'blade') {
            throw new \Oikaze\Base\InvalidConfigException(
                "Unknown viewEngine \"$viewEngine\". Supported values: php, blade.",
            );
        }
        $this->viewEngine = $viewEngine;
        /** @var list<MiddlewareInterface|callable|string|array<string, mixed>> $middlewares */
        $middlewares = $config['middlewares'] ?? [];
        $this->middlewares = $middlewares;

        $definitions = $config['components'] ?? [];
        $definitions[UrlResolver::class] ??= [
            'class' => UrlResolver::class,
            'controllerNamespace' => $this->controllerNamespace,
        ];
        $definitions[View::class] ??= View::class;
        $definitions[\Oikaze\Log\Logger::class] ??= \Oikaze\Log\Logger::class;
        $definitions[\Oikaze\Mail\MailerInterface::class] ??= ['class' => \Oikaze\Mail\LogMailer::class,
            'logger' => ['class' => \Oikaze\Log\Logger::class]];
        $definitions[AssetManager::class] ??= [
            'class' => AssetManager::class,
            'basePath' => \dirname($this->viewPath) . '/runtime/assets',
        ];
        $definitions[\Oikaze\Cache\Cache::class] ??= [
            'class' => \Oikaze\Cache\Cache::class,
            'pool' => [
                'class' => \Oikaze\Cache\FileCache::class,
                'path' => \dirname($this->viewPath) . '/runtime/cache',
            ],
        ];
        $definitions[\Oikaze\Events\EventDispatcher::class] ??= \Oikaze\Events\EventDispatcher::class;

        $this->container = new \Oikaze\Di\Container($definitions);
        $this->urlResolver = $this->container->get(UrlResolver::class);
        Url::setResolver($this->urlResolver);
        $this->view = $this->container->get(View::class);
        $this->logger = $this->container->get(\Oikaze\Log\Logger::class);
        $this->assets = $this->container->get(AssetManager::class);
        $this->cache = $this->container->get(\Oikaze\Cache\Cache::class);
        $this->events = $this->container->get(\Oikaze\Events\EventDispatcher::class);
        $this->view->cache = $this->cache;
        $this->view->events = $this->events;

        // M51: blade search paths + compiled cache directory
        /** @var list<string>|string|null $bladePaths */
        $bladePaths = $config['bladePaths'] ?? null;
        $this->view->bladePaths = is_array($bladePaths) ? array_values($bladePaths) : (is_string($bladePaths) ? [$bladePaths] : []);
        if ($this->view->bladePaths === []) {
            $this->view->bladePaths = [$this->viewPath];
        }
        $this->view->bladeCachePath = is_string($config['bladeCachePath'] ?? null)
            ? $config['bladeCachePath']
            : null;

        // M100: attach the cache component to an explicitly registered Connection
        // (Query::cache / schema cache)
        if ($this->container->hasDefinition(\Oikaze\Db\Connection::class)) {
            $connection = $this->container->get(\Oikaze\Db\Connection::class);
            if ($connection instanceof \Oikaze\Db\Connection && $connection->cache === null) {
                $connection->cache = $this->cache;
            }

            // M100: ActiveRecord 共有接続へ自動配線(Yii2 の db コンポーネント相当)。
            // 生成モデル/ActiveRecord 系の find() が container の Connection を
            // 追跡できるようになる(setDb() 明示呼び出しは不要)。既に呼ぶ実装は変更しない。
            \Oikaze\Db\ActiveRecord::setDb($connection);
        }
        $this->view->assetManager = $this->assets;
        $this->errorHandler = new ErrorHandler($this->debug, $this->logger);

        $this->container->set(self::class, $this);
        $this->container->set('application', $this);

        // M25: modules configured via `modules` => [id => class|config|Module]
        $moduleDefinitions = $config['modules'] ?? [];
        if (is_array($moduleDefinitions)) {
            foreach ($moduleDefinitions as $moduleId => $definition) {
                if (!is_string($definition) && !is_array($definition)
                    && !$definition instanceof \Oikaze\Base\Module
                ) {
                    continue;
                }
                $this->moduleInstances[(string) $moduleId] = \Oikaze\Base\Module::instantiate(
                    (string) $moduleId,
                    $definition,
                    $this->container,
                );
            }
        }
        if ($this->moduleInstances !== []) {
            $this->urlResolver->modules = self::toModuleConfig($this->moduleInstances);
        }

        // M44: maintenance mode guard (front of the pipeline, 'maintenance' => false disables)
        $maintenanceConfig = $config['maintenance'] ?? null;
        if ($maintenanceConfig !== false) {
            $cfg = is_array($maintenanceConfig) ? $maintenanceConfig : [];
            $this->maintenance = new \Oikaze\Web\MaintenanceModeMiddleware(
                downFile: (string) ($cfg['downFile'] ?? 'runtime/down'),
                secret: is_string($cfg['secret'] ?? null) ? $cfg['secret'] : null,
            );
            array_unshift($this->middlewares, $this->maintenance);
        }
        if ($this->debug) {
            $this->debugToolbar = new \Oikaze\Web\DebugToolbar($this);
            $this->middlewares[] = $this->debugToolbar;
        }

        // M32: SPA server foundation — registers the Spa component and pushes the
        // shell fallback middleware to the end of the pipeline ('spa' => false disables)
        $spaConfig = $config['spa'] ?? null;
        if (is_array($spaConfig) || $spaConfig === true) {
            /** @var \Oikaze\Assets\AssetManager $assetManager */
            $assetManager = $this->container->get(\Oikaze\Assets\AssetManager::class);
            $this->spa = new \Oikaze\Spa\Spa(is_array($spaConfig) ? $spaConfig : [], $assetManager);
            $this->middlewares[] = new \Oikaze\Spa\SpaFallbackMiddleware($this->spa);
        }

        // M17: static templates (public/*.php fallback when no controller route matched)
        $staticConfig = $config['staticTemplates'] ?? [];
        if (is_array($staticConfig) && ($staticConfig['enabled'] ?? true) !== false) {
            $publicPath = $staticConfig['publicPath'] ?? (\dirname($this->viewPath) . '/public');
            if (is_string($publicPath) && $publicPath !== '' && is_dir($publicPath)) {
                $this->staticTemplates = new \Oikaze\Web\StaticTemplate\StaticTemplateHandler(
                    $publicPath,
                    connectionResolver: function (): ?\Oikaze\Db\Connection {
                        if (!$this->container->hasDefinition(\Oikaze\Db\Connection::class)) {
                            return null;
                        }
                        $connection = $this->container->get(\Oikaze\Db\Connection::class);

                        return $connection instanceof \Oikaze\Db\Connection && $connection->dsn !== ''
                            ? $connection
                            : null;
                    },
                );
            }
        }
    }

    /**
     * Looks up a module by id; nested ids may use "admin/shop" notation.
     */
    public function getModule(string $id): ?\Oikaze\Base\Module
    {
        $parts = explode('/', trim($id, '/'));
        $instances = $this->moduleInstances;
        $found = null;
        foreach ($parts as $part) {
            $found = $instances[$part] ?? null;
            if ($found === null) {
                return null;
            }
            $instances = $found->getModules();
        }

        return $found;
    }

    public function hasModule(string $id): bool
    {
        return $this->getModule($id) !== null;
    }

    /**
     * Returns top-level module instances.
     *
     * @return array<string, \Oikaze\Base\Module>
     */
    public function getModules(): array
    {
        return $this->moduleInstances;
    }

    /**
     * Convenience: resolves and creates a controller within a module.
     */
    public function createModuleController(string $moduleId, string $controllerId): ?Controller
    {
        return $this->getModule($moduleId)?->createController($controllerId);
    }

    /**
     * Converts Module instances into the nested map consumed by UrlResolver.
     *
     * @param array<string, \Oikaze\Base\Module> $modules
     * @return array<string, array<string, mixed>>
     */
    private static function toModuleConfig(array $modules): array
    {
        $map = [];
        foreach ($modules as $id => $module) {
            $map[$id] = [
                'controllerNamespace' => $module->controllerNamespace,
                'defaultController' => $module->defaultController,
                'modules' => self::toModuleConfig($module->getModules()),
            ];
        }

        return $map;
    }

    /**
     * Runs the application using PHP super-globals and emits the response.
     */
    public function run(): void
    {
        try {
            $response = $this->handle(RequestFactory::fromGlobals());
        } catch (\Throwable $e) {
            // body 解析などパイプライン前の失敗はここで統一レスポンス化する
            $bareRequest = new \Nyholm\Psr7\ServerRequest('GET', '/');
            $response = $this->errorHandler->render($e, $bareRequest);
        }
        (new ResponseEmitter())->emit($response);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $pipeline = new MiddlewarePipeline(
            $this->container,
            new class ($this) implements RequestHandlerInterface {
                public function __construct(private readonly Application $app)
                {
                }

                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return $this->app->dispatch($request);
                }
            },
        );

        foreach ($this->middlewares as $middleware) {
            $pipeline->pipe($middleware);
        }

        $requestEvent = new \Oikaze\Events\RequestEvent($request);
        $this->events->dispatch($requestEvent);
        $request = $requestEvent->request;

        $previousRequest = Request::setCurrent($request);
        try {
            try {
                $response = $pipeline->handle($request);
            } catch (\Throwable $e) {
                $exceptionEvent = new \Oikaze\Events\ExceptionEvent($e, $request);
                $this->events->dispatch($exceptionEvent);
                $response = $exceptionEvent->response ?? $this->errorHandler->render($e, $request);
            }

            $responseEvent = new \Oikaze\Events\ResponseEvent($request, $response);
            $this->events->dispatch($responseEvent);

            return $responseEvent->response;
        } finally {
            Request::setCurrent($previousRequest);
        }
    }

    /**
     * Resolves the request path to a controller action and executes it.
     */
    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        try {
            $resolved = $this->urlResolver->resolveRequest($request);
        } catch (NotFoundException $e) {
            // M17: fall back to public/*.php static templates only when no controller route matched
            $response = $this->staticTemplates?->handle($request);
            if ($response !== null) {
                return $response;
            }
            throw $e;
        }

        $controller = $this->container->create($resolved['class'], ['id' => $resolved['id']]);
        \assert($controller instanceof Controller);

        // Publish the resolved action so pipeline middleware / behaviors that run
        // after (or inspect) the request see the real action id.
        $request = $request->withAttribute('action', $resolved['action']);

        if ($resolved['module'] !== null) {
            $controller->module = $this->getModule($resolved['module']);
        }

        return $controller->runAction(
            $resolved['action'],
            $resolved['params'],
            $request,
        );
    }
}

/**
 * Sends a PSR-7 response to the current PHP output layer.
 */
final class ResponseEmitter
{
    public function emit(ResponseInterface $response): void
    {
        http_response_code($response->getStatusCode());

        foreach ($response->getHeaders() as $name => $values) {
            foreach ($values as $index => $value) {
                header($name . ': ' . $value, $index === 0);
            }
        }

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        // streamed bodies flush progressively (SSE)
        while (!$body->eof()) {
            echo $body->read(8192);
            \flush();
        }
    }
}
