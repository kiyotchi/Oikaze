# Oikaze\Events

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| AuthEvent | class | Authentication event (M22): action is 'login' or 'logout' |
| Event | class | Event object used by {@see \Oikaze\Base\Component::trigger()}. Implements PSR-14 StoppableEventInterface so handlers can stop propagation |
| EventDispatcher | class | PSR-14 event dispatcher (M22) |
| ExceptionEvent | class | Application event dispatched when an uncaught throwable occurs (M22). A listener may set `$response` to override the ErrorHandler output |
| RequestEvent | class | Application event dispatched before the middleware pipeline runs (M22). Listeners may replace `$request` with a new PSR-7 instance |
| ResponseEvent | class | Application event dispatched after the response has been produced (M22). Listeners may replace `$response` with a new PSR-7 instance |
