# interface Oikaze\Web\Session\SessionStoreInterface

Session-like storage used by the framework (backed by PHP sessions, files, arrays or the DB)

```php
SessionStoreInterface
```

```php
namespace Oikaze\Web\Session;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->advanceFlashes() : void` | Advances the flash lifecycle at the start of each request |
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
| `->remove(string $key) : void` | — |
| `->removeFlash(string $key) : void` | — |
| `->set(string $key, mixed $value) : void` | — |
| `->setFlash(string $key, mixed $value) : void` | — |
| `->start() : void` | — |
