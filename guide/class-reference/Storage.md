# Oikaze\Storage

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [LocalFilesystemAdapter](./Storage/LocalFilesystemAdapter.md) | class | Local-disk adapter rooted at a base directory (default `storage/app`, the framework's official storage root; `storage/public/…` maps to `Storage::url()` = `/storage/…` via StorageMiddleware). (M46) |
| [Storage](./Storage/Storage.md) | class | Storage facade (M46): disk registry + file helpers (local-first PSR-ish) |
| [StorageAdapterInterface](./Storage/StorageAdapterInterface.md) | interface | Storage backend contract (M46). Bundled: LocalFilesystemAdapter; the S3 / other cloud adapters plug in here (future work) |
| [StorageMiddleware](./Storage/StorageMiddleware.md) | class | Serves the public subtree of the storage root (`/storage/*` → `storage/public/*`), matching AssetsMiddleware's traversal guards (M46) |
