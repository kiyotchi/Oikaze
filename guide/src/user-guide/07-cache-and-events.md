# キャッシュとイベント

## キャッシュ(PSR-6/16)
```php
$cache = new Oikaze\Cache\Cache(new Oikaze\Cache\FileCache('runtime/cache'));
$cache->getOrSet('key', fn () => expensive(), ttl: 300);   // PSR-6 pool wrapper
$adapter = $cache->simple();                    // PSR-16 風
// Query キャッシュ: $query->cache(300) + Connection::$cache を設定
```
プール: File / Array / Db / APCu。スキーマ・メタデータのキャッシュは `Connection::$schemaCacheDuration`。

## イベント(PSR-14, M22)
```php
$app->events->attach(SomeEvent::class, fn ($e) => doSomething(), priority: 0);
$dispatcher->dispatch($event);   // EventDispatcher::$dispatchCount は Debug Toolbar(M42)にも使用
```
フレームワーク内蔵イベント: Request/Response/Exception/Auth。

## Behaviors
```php
$behavior = new Oikaze\Behaviors\TimestampBehavior();
$this->attachBehavior('timestamps', $behavior);   // または behaviors() 定義
```

## 関連
`EventDispatcher` / `Cache` / `Behavior`
