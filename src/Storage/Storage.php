<?php

declare(strict_types=1);

namespace Oikaze\Storage;

/**
 * Storage facade (M46): disk registry + file helpers (local-first PSR-ish).
 *
 *   Storage::configure(['local' => '/path/to/storage']);  // once at boot
 *   Storage::disk('local')->put('reports/a.txt', 'hi');
 *   Storage::url('local', 'public/a.txt');                // '/storage/a.txt'
 *
 * Default disk 'local' → `LocalFilesystemAdapter(dirname($root) . '/storage')`,
 * where $root defaults to the framework view dir parent (web app) or CWD.
 * `UploadedFile::storeAs()` uses the 'local' disk automatically.
 */
final class Storage
{
    /** @var array<string, StorageAdapterInterface> */
    private static array $disks = [];

    private static string $defaultDisk = 'local';

    /** @param array<string, string|null> $config disk name => directory (null = default root) */
    public static function configure(array $config, string $defaultDisk = 'local'): void
    {
        foreach ($config as $name => $directory) {
            if ($name === 'default') {
                self::$defaultDisk = is_string($directory) ? $directory : self::$defaultDisk;

                continue;
            }
            self::setDisk((string) $name, is_string($directory)
                ? new LocalFilesystemAdapter(rtrim($directory, '/'))
                : new LocalFilesystemAdapter(self::defaultRoot()));
        }
    }

    /** Registers an adapter implementation (swap point for cloud drivers). */
    public static function setDisk(string $name, StorageAdapterInterface $adapter): void
    {
        self::$disks[$name] = $adapter;
    }

    /** @param array<string, StorageAdapterInterface> $disks */
    public static function reset(?array $disks = null): void
    {
        self::$disks = $disks ?? [];
        self::$defaultDisk = 'local';
    }

    /** The default storage root: {app}/storage (app = CWD in CLI/tests). */
    public static function defaultRoot(): string
    {
        return rtrim((string) (getcwd() ?: '.'), '/') . '/storage';
    }

    public static function disk(?string $name = null): StorageAdapterInterface
    {
        $name ??= self::$defaultDisk;
        if (isset(self::$disks[$name])) {
            return self::$disks[$name];
        }

        if ($name === 'local') {
            return self::$disks['local'] = new LocalFilesystemAdapter(self::defaultRoot());
        }

        throw new \Oikaze\Base\InvalidConfigException(
            "Storage disk \"$name\" is not configured (see Storage::configure()/setDisk()).",
        );
    }

    // ---- shortcuts on the default disk ----------------------------------------

    public static function put(string $path, string $contents): bool
    {
        return self::disk()->put($path, $contents);
    }

    public static function get(string $path): ?string
    {
        return self::disk()->get($path);
    }

    public static function exists(string $path): bool
    {
        return self::disk()->exists($path);
    }

    public static function missing(string $path): bool
    {
        return !self::exists($path);
    }

    public static function delete(string $path): bool
    {
        return self::disk()->delete($path);
    }

    public static function copy(string $from, string $to): bool
    {
        return self::disk()->copy($from, $to);
    }

    public static function move(string $from, string $to): bool
    {
        return self::disk()->move($from, $to);
    }

    /** Public URL ('storage/public/…' files only); null otherwise. */
    public static function url(string $path, ?string $disk = null): ?string
    {
        return self::disk($disk)->url($path);
    }

    public static function path(string $path, ?string $disk = null): ?string
    {
        return self::disk($disk)->path($path);
    }
}
