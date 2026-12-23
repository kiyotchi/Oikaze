<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use DirectoryIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Base class for FileHelper (M67), Yii2 `BaseFileHelper` style.
 */
class BaseFileHelper
{
    /**
     * Built-in extension => MIME type map, consulted when `finfo` cannot
     * resolve or when extension checks are enabled.
     *
     * @var array<string, string>
     */
    protected static array $mimeTypes = [
        'css' => 'text/css',
        'csv' => 'text/csv',
        'gif' => 'image/gif',
        'htm' => 'text/html',
        'html' => 'text/html',
        'ics' => 'text/calendar',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'js' => 'text/javascript',
        'json' => 'application/json',
        'md' => 'text/markdown',
        'pdf' => 'application/pdf',
        'php' => 'application/x-httpd-php',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'txt' => 'text/plain',
        'webp' => 'image/webp',
        'xml' => 'application/xml',
        'yaml' => 'application/yaml',
        'yml' => 'application/yaml',
        'zip' => 'application/zip',
    ];

    /**
     * Normalizes a path: unifies `/` and `\`, collapses `..`/`.` segments.
     *
     * Relative paths stay relative; `..` above the root is dropped.
     */
    protected static function normalizePath(string $path, string $ds = '/'): string
    {
        $path = str_replace(['\\', '//', '///'], ['/', '/', '/'], $path);
        $isAbsolute = str_starts_with($path, '/');
        $parts = explode('/', str_replace('\\', '/', $path));
        $result = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if (!$isAbsolute) {
                    if ($result === []) {
                        $result[] = '..';
                    } else {
                        array_pop($result);
                    }

                    continue;
                }
                if ($result !== []) {
                    array_pop($result);
                }

                continue;
            }
            $result[] = $part;
        }
        $normalized = implode($ds, $result);

        return ($isAbsolute ? $ds : '') . $normalized;
    }

    /**
     * Copies a whole directory (recursively), by file or directory patterns.
     *
     * @param array<string, mixed> $options `fileMode`, `dirMode`, `only`/`except` patterns
     */
    protected static function copyDirectory(string $src, string $dst, array $options = []): int
    {
        $entries = static::findFiles($src, $options);
        $copied = 0;
        static::createDirectory($dst, $options['dirMode'] ?? 0775);
        foreach ($entries as $srcFile) {
            $basename = substr($srcFile, strlen($src) + 1);
            $target = rtrim($dst, '/') . '/' . $basename;
            static::createDirectory(dirname($target), $options['dirMode'] ?? 0775);
            copy($srcFile, $target);
            if (isset($options['fileMode']) && is_int($options['fileMode'])) {
                chmod($target, $options['fileMode']);
            }
            ++$copied;
        }

        return $copied;
    }

    /**
     * Removes a directory recursively.
     *
     * @param array<string, mixed> $options `traverseSymlinks` (default false)
     */
    protected static function removeDirectory(string $dir, array $options = []): void
    {
        if (!is_dir($dir) || is_link($dir)) {
            if (is_file($dir) || is_link($dir)) {
                @unlink($dir);
            }

            return;
        }
        $iterator = new \FilesystemIterator($dir, \FilesystemIterator::CURRENT_AS_FILEINFO | \FilesystemIterator::SKIP_DOTS);
        foreach ($iterator as $file) {
            assert($file instanceof SplFileInfo);
            if ($file->isDir()) {
                static::removeDirectory($file->getPathname(), $options);
                continue;
            }
            @unlink($file->getPathname());
        }
        @rmdir($dir);
    }

    /**
     * Creates a directory including parents, tolerating an existing entry.
     */
    protected static function createDirectory(string $path, int $mode = 0775, bool $recursive = true): bool
    {
        if (is_dir($path)) {
            return true;
        }
        $parent = dirname($path);
        if ($recursive && !is_dir($parent) && !static::createDirectory($parent, $mode, true)) {
            return false;
        }

        return mkdir($path, $mode) || is_dir($path);
    }

    /**
     * Finds files under a directory (recursive by default), filtered by
     * glob-like `only`/`except` patterns applied to relative paths.
     *
     * @param array<string, mixed> $options `only`/`except` pattern lists,
     *  `caseSensitive`, `recursive`, `filter` callable `fn(string $relative, string $absolute): bool`
     * @return list<string> absolute file paths
     */
    protected static function findFiles(string $dir, array $options = []): array
    {
        $dir = static::normalizePath($dir);
        $recursive = $options['recursive'] ?? true;
        $filter = $options['filter'] ?? null;
        $result = [];
        if (!$recursive) {
            $iterator = new DirectoryIterator($dir);
            foreach ($iterator as $file) {
                if ($file->isDot() || $file->isDir()) {
                    continue;
                }
                $absolute = $dir . '/' . $file->getFilename();
                if (!static::matchesFilters($file->getFilename(), $options)) {
                    continue;
                }
                if ($filter !== null && is_callable($filter) && !$filter($file->getFilename(), $absolute)) {
                    continue;
                }
                $result[] = $absolute;
            }
            sort($result);

            return $result;
        }
        $inner = new RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
        $filtered = new RecursiveCallbackFilterIterator($inner, static function (SplFileInfo $file): bool {
            return $file->getFilename() !== '.' && $file->getFilename() !== '..';
        });
        $iterator = new RecursiveIteratorIterator($filtered, RecursiveIteratorIterator::LEAVES_ONLY);

        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || $file->isDir()) {
                continue;
            }
            $absolute = static::normalizePath((string) $file->getPathname());
            $relative = mb_substr($absolute, strlen($dir) + 1);
            if (!static::matchesFilters($relative, $options)) {
                continue;
            }
            if ($filter !== null && is_callable($filter) && !$filter($relative, $absolute)) {
                continue;
            }
            $result[] = $absolute;
        }
        sort($result);

        return $result;
    }

    /**
     * Returns the MIME type of a file via `finfo`, falling back to the
     * extension map. Returns `null` for unknown and unreadable files.
     */
    protected static function getMimeType(string $file, ?string $magicFile = null, bool $checkExtension = true): ?string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE, $magicFile);
        $mime = $finfo->file($file);
        if (is_string($mime) && $mime !== 'application/octet-stream') {
            return $mime;
        }
        if ($checkExtension) {
            return static::getMimeTypeByExtension($file);
        }

        return null;
    }

    /**
     * Returns the first MIME type matching the given file extension.
     */
    protected static function getMimeTypeByExtension(string $file): ?string
    {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        return static::$mimeTypes[$extension] ?? null;
    }

    /**
     * Returns the first known extension for a MIME type.
     *
     * @return list<string>
     */
    protected static function getExtensionsByMimeType(string $type): array
    {
        $exts = [];
        foreach (static::$mimeTypes as $extension => $mime) {
            if ($mime === $type) {
                $exts[] = $extension;
            }
        }

        return $exts;
    }

    /**
     * Returns the path prefix for a language variant of `$path`, e.g.
     * `file.php` -> `file-fr.php` when `file-fr.php` exists
     * (`$sourceLanguage` variants are skipped so the original is preferred).
     */
    protected static function localize(string $path, string $language, string $sourceLanguage = 'en-US'): string
    {
        unset($sourceLanguage);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $file = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);

        $candidates = [];
        $candidates[] = $file . '-' . $language . ($extension !== '' ? '.' . $extension : '');
        $langParts = explode('-', $language, 2);
        if (count($langParts) === 2 && $langParts[0] !== $language) {
            $candidates[] = $file . '-' . $langParts[0] . ($extension !== '' ? '.' . $extension : '');
        }

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return $path;
    }

    /**
     * Matches a relative path against the `only`/`except` options.
     *
     * @param array<string, mixed> $options
     */
    protected static function matchesFilters(string $relative, array $options): bool
    {
        $only = is_array($options['only'] ?? null) ? $options['only'] : [];
        $except = is_array($options['except'] ?? null) ? $options['except'] : [];
        if ($only === [] && $except === []) {
            return true;
        }
        foreach ($except as $pattern) {
            if (static::matchesPattern($relative, is_string($pattern) ? $pattern : '')) {
                return false;
            }
        }
        foreach ($only as $pattern) {
            if (static::matchesPattern($relative, is_string($pattern) ? $pattern : '')) {
                return true;
            }
        }

        return $only === [];
    }

    /**
     * Glob-like pattern match against a relative path (`*` and `?`).
     */
    protected static function matchesPattern(string $relative, string $pattern): bool
    {
        if (str_starts_with($pattern, 'base.')) {
            $pattern = '*/' . $pattern;
        }

        return fnmatch($pattern, $relative) || fnmatch($pattern, basename($relative));
    }
}
