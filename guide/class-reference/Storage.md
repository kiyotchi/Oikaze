# Oikaze\Storage

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| LocalFilesystemAdapter | class | Local-disk adapter rooted at a base directory (default `storage/app`, the framework's official storage root; `storage/public/…` maps to `Storage::url()` = `/storage/…` via StorageMiddleware). (M46) |
| Storage | class | Storage facade (M46): disk registry + file helpers (local-first PSR-ish) |
| StorageAdapterInterface | interface | Storage backend contract (M46). Bundled: LocalFilesystemAdapter; the S3 / other cloud adapters plug in here (future work) |
| StorageMiddleware | class | Serves the public subtree of the storage root (`/storage/*` → `storage/public/*`), matching AssetsMiddleware's traversal guards (M46) |
