# interface Oikaze\Storage\StorageAdapterInterface

Storage backend contract (M46). Bundled: LocalFilesystemAdapter; the S3 / other cloud adapters plug in here (future work)

```php
StorageAdapterInterface
```

```php
namespace Oikaze\Storage;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->copy(string $from, string $to) : bool` | — |
| `->delete(string $path) : bool` | — |
| `->exists(string $path) : bool` | — |
| `->get(string $path) : ?string` | Returns the stored bytes; null when missing |
| `->move(string $from, string $to) : bool` | — |
| `->path(string $path) : ?string` | Absolute path of a stored file (local implementations), null otherwise |
| `->put(string $path, string $contents) : bool` | Writes bytes (or a PHP stream) to $path; creates directories |
| `->url(string $path) : ?string` | Public URL of a stored file, or null when the path is not publishable |
| `->writeFrom(string $sourcePath, string $path) : bool` | Appends an uploaded stream/file to $path (from UploadedFile::saveAs) |
