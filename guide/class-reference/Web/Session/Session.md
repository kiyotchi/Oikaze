# class Oikaze\Web\Session\Session

PHP-session wrapper with a pluggable {@see \SessionHandlerInterface} (DbSession / FileSession / …). Cookies are SameSite=Lax, strict mode on

```php
Session implements SessionStoreInterface
```

```php
namespace Oikaze\Web\Session;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$cookieParams: array` |  |
| `$handler: ?SessionHandlerInterface` |  |
| `$lifetime: int` |  |
| `$name: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $name = 'OIKAZESESSID', ?SessionHandlerInterface $handler = null, int $lifetime = 0, array $cookieParams = …)` | — |
| `->advanceFlashes() : void` | Advances the flash lifecycle; call once at the start of every request |
| `->clear() : void` | — |
| `->destroy() : void` | — |
| `->get(string $key, mixed $default = null) : mixed` | セッション値を取得(既定値付き) |
| `->getAllFlashes(bool $delete = false) : array` | 未読フラッシュを一括取得(M23) |
| `->getFlash(string $key, mixed $default = null, bool $delete = false) : mixed` | — |
| `->has(string $key) : bool` | — |
| `->hasFlash(string $key) : bool` | — |
| `->id() : string` | — |
| `->isStarted() : bool` | — |
| `->name() : string` | — |
| `->regenerate(bool $deleteOldSession = true) : bool` | セッション ID を再生成(ログイン時必須) |
| `->remove(string $key) : void` | — |
| `->removeFlash(string $key) : void` | — |
| `->set(string $key, mixed $value) : void` | — |
| `->setFlash(string $key, mixed $value) : void` | 一回だけ表示のフラッシュメッセージを設定(M23) |
| `->start() : void` | セッションを開始(DB/File ハンドラ対応・Cookie SameSite=Lax) |
