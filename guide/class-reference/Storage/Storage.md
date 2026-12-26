# class Oikaze\Storage\Storage

Storage facade (M46): disk registry + file helpers (local-first PSR-ish)

```php
Storage
```

```php
namespace Oikaze\Storage;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Storage::configure(array $config, string $defaultDisk = 'local') : void` | — |
| `Storage::copy(string $from, string $to) : bool` | パスを複製する |
| `Storage::defaultRoot() : string` | The default storage root: {app}/storage (app = CWD in CLI/tests) |
| `Storage::delete(string $path) : bool` | パスを削除する(M46) |
| `Storage::disk(?string $name = null) : Oikaze\Storage\StorageAdapterInterface` | 名前付きディスクのアダプタを取得(local 既定)(M46) |
| `Storage::exists(string $path) : bool` | — |
| `Storage::get(string $path) : ?string` | パスから内容を読む(なければ null) |
| `Storage::missing(string $path) : bool` | — |
| `Storage::move(string $from, string $to) : bool` | パスを移動する |
| `Storage::path(string $path, ?string $disk = null) : ?string` | — |
| `Storage::put(string $path, string $contents) : bool` | 内容をパスに保存する(M46) |
| `Storage::reset(?array $disks = null) : void` | — |
| `Storage::setDisk(string $name, Oikaze\Storage\StorageAdapterInterface $adapter) : void` | Registers an adapter implementation (swap point for cloud drivers) |
| `Storage::url(string $path, ?string $disk = null) : ?string` | public 配下のパスを /storage/* の公開 URL に変換(M46) |
