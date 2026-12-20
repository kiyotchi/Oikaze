<?php

declare(strict_types=1);

namespace Oikaze\Storage;

/**
 * Storage backend contract (M46). Bundled: LocalFilesystemAdapter; the S3 /
 * other cloud adapters plug in here (future work).
 */
interface StorageAdapterInterface
{
    /** Writes bytes (or a PHP stream) to $path; creates directories. */
    public function put(string $path, string $contents): bool;

    /** Returns the stored bytes; null when missing. */
    public function get(string $path): ?string;

    public function exists(string $path): bool;

    public function delete(string $path): bool;

    public function copy(string $from, string $to): bool;

    public function move(string $from, string $to): bool;

    /** Appends an uploaded stream/file to $path (from UploadedFile::saveAs). */
    public function writeFrom(string $sourcePath, string $path): bool;

    /** Public URL of a stored file, or null when the path is not publishable. */
    public function url(string $path): ?string;

    /** Absolute path of a stored file (local implementations), null otherwise. */
    public function path(string $path): ?string;
}
