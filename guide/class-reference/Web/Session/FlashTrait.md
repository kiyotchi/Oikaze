# trait Oikaze\Web\Session\FlashTrait

Flash message storage shared by SessionStoreInterface implementations (M23)

```php
FlashTrait
```

```php
namespace Oikaze\Web\Session;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->advanceFlashes() : void` | Advances the flash lifecycle; call once at the start of every request |
| `->get(string $key, mixed $default = null) : mixed` | — |
| `->getAllFlashes(bool $delete = false) : array` | — |
| `->getFlash(string $key, mixed $default = null, bool $delete = false) : mixed` | — |
| `->hasFlash(string $key) : bool` | — |
| `->remove(string $key) : void` | — |
| `->removeFlash(string $key) : void` | — |
| `->set(string $key, mixed $value) : void` | — |
| `->setFlash(string $key, mixed $value) : void` | — |
