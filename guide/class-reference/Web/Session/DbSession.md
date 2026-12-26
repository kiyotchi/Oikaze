# class Oikaze\Web\Session\DbSession

Database-backed PHP session storage

```php
DbSession implements SessionHandlerInterface
```

```php
namespace Oikaze\Web\Session;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Oikaze\Db\Connection $connection, string $table = 'session')` | — |
| `->close() : bool` | — |
| `->destroy(string $id) : bool` | — |
| `->gc(int $max_lifetime) : int|false` | — |
| `->open(string $path, string $name) : bool` | — |
| `->read(string $id) : string|false` | — |
| `->write(string $id, string $data) : bool` | — |
