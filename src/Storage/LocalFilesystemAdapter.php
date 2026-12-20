<?php

declare(strict_types=1);

namespace Oikaze\Storage;

/**
 * Local-disk adapter rooted at a base directory (default `storage/app`,
 * the framework's official storage root; `storage/public/…` maps to
 * `Storage::url()` = `/storage/…` via StorageMiddleware). (M46)
 */
final class LocalFilesystemAdapter implements StorageAdapterInterface
{
    /** directory relative to $baseDir that is publicly served */
    public const PUBLIC_DIR = 'public';

    /** @param string $baseDir absolute storage root */
    public function __construct(
        private readonly string $baseDir,
        private readonly string $publicUrlPrefix = '/storage/',
    ) {
    }

    private function absolute(string $path): string
    {
        if ($path === '' || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            throw new \InvalidArgumentException("Invalid storage path \"$path\": empty/absolute paths are not allowed.");
        }
        $path = str_replace('\\', '/', $path);
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, "\0")) {
                throw new \InvalidArgumentException(
                    "Invalid storage path \"$path\": \".\" / \"..\" / empty segments are not allowed.",
                );
            }
        }

        return rtrim($this->baseDir, '/') . '/' . $path;
    }

    public function put(string $path, string $contents): bool
    {
        $file = $this->absolute($path);
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        return file_put_contents($file, $contents) !== false;
    }

    public function get(string $path): ?string
    {
        $file = $this->absolute($path);

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    public function exists(string $path): bool
    {
        return is_file($this->absolute($path));
    }

    public function delete(string $path): bool
    {
        $file = $this->absolute($path);

        return is_file($file) && @unlink($file);
    }

    public function copy(string $from, string $to): bool
    {
        $source = $this->absolute($from);
        if (!is_file($source)) {
            return false;
        }

        return $this->put($to, (string) file_get_contents($source));
    }

    public function move(string $from, string $to): bool
    {
        if (!$this->copy($from, $to)) {
            return false;
        }

        return $this->delete($from);
    }

    public function writeFrom(string $sourcePath, string $path): bool
    {
        if (!is_file($sourcePath)) {
            return false;
        }

        return $this->put($path, (string) file_get_contents($sourcePath));
    }

    /** `/storage/<path>` for files under storage/public; anything else → null. */
    public function url(string $path): ?string
    {
        $prefix = self::PUBLIC_DIR . '/';

        return str_starts_with($path, $prefix)
            ? $this->publicUrlPrefix . substr($path, strlen($prefix))
            : null;
    }

    public function path(string $path): ?string
    {
        $file = $this->absolute($path);

        return is_file($file) ? $file : null;
    }
}
