# class Oikaze\Web\UploadedFile

Uploaded file wrapper with validation/save helpers (M23)

```php
UploadedFile
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Http\Message\UploadedFileInterface $file)` | — |
| `UploadedFile::fromRequest(Psr\Http\Message\ServerRequestInterface $request, string $name) : ?self` | Extracts an uploaded file from the PSR-7 request (first element when the value is an array of uploaded files) |
| `UploadedFile::fromUploadedFile(Psr\Http\Message\UploadedFileInterface $file) : self` | — |
| `->getError() : int` | — |
| `->getExtension() : string` | — |
| `->getMimeType() : string` | — |
| `->getName() : string` | — |
| `->getSize() : int` | — |
| `->getUploadedFile() : Psr\Http\Message\UploadedFileInterface` | — |
| `->saveAs(string $path) : void` | 指定パスへ移動保存(M23) |
| `->store(string $directory = '', ?string $disk = null) : string` | ユニークなファイル名でアップロードを保存し、パスを返す(M46) |
| `->storeAs(string $path, ?string $disk = null) : string` | アップロードをストレージの指定パスに保存(失败は例外)(M46) |
| `->validate(array $rules = …) : bool` | extensions/mime/size ルールでアップロードを検証する(M23) |
