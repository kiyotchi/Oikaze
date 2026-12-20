# モジュールと拡張

## Module(M25)
```php
final class AdminModule extends \Oikaze\Base\Module
{
    public string $controllerNamespace = 'Admin\\controllers';
}
// Application config:
'modules' => ['admin' => ['class' => AdminModule::class]],
// /admin/foo → AdminModule 内の FooController
```
ネストモジュール・モジュール内 layout/viewPath 対応。

## Middleware(PSR-15)
```php
final class TraceMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    { return $handler->handle($request->withAttribute('trace_id', uniqid())); }
}
// 登録: 'middlewares' => [TraceMiddleware::class] または ['class' => ..., プロパティ]
```
組み込み: Session / Csrf / RequestId / BearerToken / AccessControl / AjaxValidation 連携 /
Cors / RateLimiter / SecurityHeaders / ApiVersion / Maintenance / SpaFallback / StorageMiddleware。

## Behaviors(M22)
```php
$this->attachBehavior('sluggable', new \Oikaze\Behaviors\SluggableBehavior());
```
Component は `behaviors()`/`as` 記法、イベントフック(`beforeSave` 等)と併用。
