# Oikaze\Events

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [AuthEvent](./AuthEvent.md) | class | Authentication event (M22): action is 'login' or 'logout' |
| [Event](./Event.md) | class | Event object used by {@see \Oikaze\Base\Component::trigger()}. Implements PSR-14 StoppableEventInterface so handlers can stop propagation |
| [EventDispatcher](./EventDispatcher.md) | class | PSR-14 event dispatcher (M22) |
| [ExceptionEvent](./ExceptionEvent.md) | class | Application event dispatched when an uncaught throwable occurs (M22). A listener may set `$response` to override the ErrorHandler output |
| [RequestEvent](./RequestEvent.md) | class | Application event dispatched before the middleware pipeline runs (M22). Listeners may replace `$request` with a new PSR-7 instance |
| [ResponseEvent](./ResponseEvent.md) | class | Application event dispatched after the response has been produced (M22). Listeners may replace `$response` with a new PSR-7 instance |
