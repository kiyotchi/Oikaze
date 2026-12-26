# class Oikaze\Web\Application

Oikaze web application: config -> DI container -> middleware pipeline -> controller dispatch

```php
Application implements RequestHandlerInterface
```

```php
namespace Oikaze\Web;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$assets: Oikaze\Assets\AssetManager` |  |
| `$cache: Oikaze\Cache\Cache` |  |
| `$container: Oikaze\Di\Container` |  |
| `$controllerNamespace: string` |  |
| `$debug: bool` |  |
| `$debugToolbar: ?Oikaze\Web\DebugToolbar` |  |
| `$errorHandler: Oikaze\Web\ErrorHandler` |  |
| `$events: Oikaze\Events\EventDispatcher` |  |
| `$layout: ?string` |  |
| `$logger: Oikaze\Log\Logger` |  |
| `$maintenance: ?Oikaze\Web\MaintenanceModeMiddleware` |  |
| `$middlewares: array` |  |
| `$spa: ?Oikaze\Spa\Spa` |  |
| `$staticTemplates: ?Oikaze\Web\StaticTemplate\StaticTemplateHandler` |  |
| `$urlResolver: Oikaze\Web\UrlResolver` |  |
| `$view: Oikaze\Web\View` |  |
| `$viewEngine: string` | app-default template engine ('php' \| 'blade'); controllers/methods may override (M51/M52) |
| `$viewPath: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $controllerNamespace = 'app\controllers', array $config = …)` | Web アプリを構成(config: viewPath / middlewares / components / spa / maintenance / debug) |
| `->createModuleController(string $moduleId, string $controllerId) : ?Oikaze\Web\Controller` | Convenience: resolves and creates a controller within a module |
| `->dispatch(Psr\Http\Message\ServerRequestInterface $request) : Psr\Http\Message\ResponseInterface` | Resolves the request path to a controller action and executes it |
| `->getModule(string $id) : ?Oikaze\Base\Module` | Looks up a module by id; nested ids may use "admin/shop" notation |
| `->getModules() : array` | Returns top-level module instances |
| `->handle(Psr\Http\Message\ServerRequestInterface $request) : Psr\Http\Message\ResponseInterface` | ミドルウェアパイプラインを通してレスポンスを返す(`$app->handle($request)`) |
| `->hasModule(string $id) : bool` | — |
| `->run() : void` | PSR-7 リクエストを処理してレスポンスを出力する(CLI の入口) |
