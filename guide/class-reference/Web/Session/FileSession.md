# class Oikaze\Web\Session\FileSession

File-backed PHP session storage (one file per session in the given dir)

```php
FileSession implements SessionHandlerInterface
```

```php
namespace Oikaze\Web\Session;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $path)` | — |
| `->close() : bool` | — |
| `->destroy(string $id) : bool` | — |
| `->gc(int $max_lifetime) : int|false` | — |
| `->open(string $path, string $name) : bool` | — |
| `->read(string $id) : string|false` | — |
| `->write(string $id, string $data) : bool` | — |
