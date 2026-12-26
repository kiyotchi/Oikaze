# class Oikaze\Helpers\FileHelper

FileHelper (M67), Yii2 `yii\helpers\FileHelper` style: directory, path and MIME type utilities

```php
FileHelper extends BaseFileHelper
```

```php
namespace Oikaze\Helpers;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `FileHelper::copyDirectory(string $src, string $dst, array $options = …) : int` | ディレクトリを再帰コピー(only/except 可)(M67) |
| `FileHelper::createDirectory(string $path, int $mode = 509, bool $recursive = true) : bool` | 親ディレクトリごと作成(既存は許容)(M67) |
| `FileHelper::findFiles(string $dir, array $options = …) : array` | 再帰的にファイルを検索(only/except/filter 可)(M67) |
| `FileHelper::getExtensionsByMimeType(string $type) : array` | Returns the known extensions for a MIME type |
| `FileHelper::getMimeType(string $file, ?string $magicFile = null, bool $checkExtension = true) : ?string` | finfo+拡張子フォールバックで MIME 判定(M67) |
| `FileHelper::getMimeTypeByExtension(string $file) : ?string` | Returns the first MIME type matching the given file extension |
| `FileHelper::localize(string $path, string $language, string $sourceLanguage = 'en-US') : string` | 言語サフィックス版ファイルがあれば切り替える(M67) |
| `FileHelper::normalizePath(string $path, string $ds = '/') : string` | パス区切り統一・.. 消化で正規化(M67) |
| `FileHelper::removeDirectory(string $dir, array $options = …) : void` | ディレクトリを再帰削除(M67) |
