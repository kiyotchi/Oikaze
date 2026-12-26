# class Oikaze\Web\Session\ArraySession

In-memory session store for tests and CLI usage; no PHP session involved

```php
ArraySession implements SessionStoreInterface
```

```php
namespace Oikaze\Web\Session;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$sessionName: string` |  |
| `$started: bool` |  |
| `$values: array` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $sessionName = 'OIKAZETEST')` | — |
| `->advanceFlashes() : void` | Advances the flash lifecycle; call once at the start of every request |
| `->clear() : void` | — |
| `->destroy() : void` | — |
| `->get(string $key, mixed $default = null) : mixed` | — |
| `->getAllFlashes(bool $delete = false) : array` | — |
| `->getFlash(string $key, mixed $default = null, bool $delete = false) : mixed` | — |
| `->has(string $key) : bool` | — |
| `->hasFlash(string $key) : bool` | — |
| `->id() : string` | — |
| `->isStarted() : bool` | — |
| `->name() : string` | — |
| `->regenerate(bool $deleteOldSession = true) : bool` | — |
| `->regenerated() : bool` | — |
| `->remove(string $key) : void` | — |
| `->removeFlash(string $key) : void` | — |
| `->set(string $key, mixed $value) : void` | — |
| `->setFlash(string $key, mixed $value) : void` | — |
| `->start() : void` | — |
