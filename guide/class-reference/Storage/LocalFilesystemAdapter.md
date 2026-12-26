# class Oikaze\Storage\LocalFilesystemAdapter

Local-disk adapter rooted at a base directory (default `storage/app`, the framework's official storage root; `storage/public/…` maps to `Storage::url()` = `/storage/…` via StorageMiddleware). (M46)

```php
LocalFilesystemAdapter implements StorageAdapterInterface
```

```php
namespace Oikaze\Storage;
```

## 定数

| 定数 | 概要 |
|---|---|

| `const PUBLIC_DIR` | directory relative to $baseDir that is publicly served |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(string $baseDir, string $publicUrlPrefix = '/storage/')` | — |
| `->copy(string $from, string $to) : bool` | — |
| `->delete(string $path) : bool` | — |
| `->exists(string $path) : bool` | — |
| `->get(string $path) : ?string` | — |
| `->move(string $from, string $to) : bool` | — |
| `->path(string $path) : ?string` | — |
| `->put(string $path, string $contents) : bool` | — |
| `->url(string $path) : ?string` | `/storage/<path>` for files under storage/public; anything else → null |
| `->writeFrom(string $sourcePath, string $path) : bool` | — |
