<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * FileHelper (M67), Yii2 `yii\helpers\FileHelper` style: directory, path and
 * MIME type utilities.
 */
final class FileHelper extends BaseFileHelper
{
    /**
     * Normalizes a path: unifies `/` and `\`, collapses `..`/`.` segments.
     */
    public static function normalizePath(string $path, string $ds = '/'): string
    {
        return parent::normalizePath($path, $ds);
    }

    /**
     * Copies a whole directory (recursively).
     *
     * @param array<string, mixed> $options `fileMode`, `dirMode`, `only`/`except` patterns
     * @return int number of copied files
     */
    public static function copyDirectory(string $src, string $dst, array $options = []): int
    {
        return parent::copyDirectory($src, $dst, $options);
    }

    /**
     * Removes a directory recursively.
     *
     * @param array<string, mixed> $options `traverseSymlinks` (default false)
     */
    public static function removeDirectory(string $dir, array $options = []): void
    {
        parent::removeDirectory($dir, $options);
    }

    /**
     * Creates a directory including parents.
     */
    public static function createDirectory(string $path, int $mode = 0775, bool $recursive = true): bool
    {
        return parent::createDirectory($path, $mode, $recursive);
    }

    /**
     * Finds files under a directory (recursive by default), filtered by
     * glob-like `only`/`except` patterns applied to relative paths.
     *
     * @param array<string, mixed> $options `only`/`except` patterns,
     *  `recursive`, `filter` callable `fn(string $relative, string $absolute): bool`
     * @return list<string> absolute file paths
     */
    public static function findFiles(string $dir, array $options = []): array
    {
        return parent::findFiles($dir, $options);
    }

    /**
     * Returns the MIME type of a file, falling back to the extension map.
     */
    public static function getMimeType(string $file, ?string $magicFile = null, bool $checkExtension = true): ?string
    {
        return parent::getMimeType($file, $magicFile, $checkExtension);
    }

    /**
     * Returns the first MIME type matching the given file extension.
     */
    public static function getMimeTypeByExtension(string $file): ?string
    {
        return parent::getMimeTypeByExtension($file);
    }

    /**
     * Returns the known extensions for a MIME type.
     *
     * @return list<string>
     */
    public static function getExtensionsByMimeType(string $type): array
    {
        return parent::getExtensionsByMimeType($type);
    }

    /**
     * Returns the language variant of `$path` when a `$lang` suffixed file exists.
     */
    public static function localize(string $path, string $language, string $sourceLanguage = 'en-US'): string
    {
        return parent::localize($path, $language, $sourceLanguage);
    }
}
