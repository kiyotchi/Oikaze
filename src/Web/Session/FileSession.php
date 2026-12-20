<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * File-backed PHP session storage (one file per session in the given dir).
 */
final class FileSession implements \SessionHandlerInterface
{
    public function __construct(
        private readonly string $path,
    ) {
    }

    public function open(string $path, string $name): bool
    {
        if (!is_dir($this->path)) {
            // 監査修正: セッションファイルは他ユーザーから読めない程度に(0777→0700)
            @mkdir($this->path, 0700, true);
        }

        return is_dir($this->path);
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $file = $this->path . '/' . self::safeName($id);

        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    public function write(string $id, string $data): bool
    {
        return file_put_contents($this->path . '/' . self::safeName($id), $data, LOCK_EX) !== false;
    }

    public function destroy(string $id): bool
    {
        $file = $this->path . '/' . self::safeName($id);

        return is_file($file) ? @unlink($file) : true;
    }

    public function gc(int $max_lifetime): int|false
    {
        if (!is_dir($this->path)) {
            return false;
        }

        $removed = 0;
        foreach (glob($this->path . '/*') ?: [] as $file) {
            if (is_file((string) $file) && filemtime((string) $file) + $max_lifetime < time()
                && @unlink((string) $file)) {
                $removed++;
            }
        }

        return $removed;
    }

    /** session id may contain characters unsafe for file names */
    private static function safeName(string $id): string
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '_', $id) ?? 'session';
    }
}
