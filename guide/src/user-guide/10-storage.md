# ストレージ(M46)

```php
Oikaze\Storage\Storage::configure(['local' => __DIR__ . '/storage']);   // index.php で一度

$path = Oikaze\Storage\Storage::put('uploads/report.txt', $contents);
Oikaze\Storage\Storage::get($path) / exists / delete / copy / move
Oikaze\Storage\Storage::url('public/avatar.png')               // '/storage/avatar.png'
```

- 公開は `storage/public/*` のみ: `StorageMiddleware`(`/storage/*` → traversal ガード+ MIME 別配信)を
  middlewares に追加。
- 私的ファイル(`storage/app` 箇所など)は PHP 経由で読む。
- UploadedFile 連携: `$file->storeAs('public/avatars/u.jpg')` / `$file->store('public')`。
-将来の S3 等は `Storage::setDisk('s3', new S3Adapter(...))` で差し替え。
