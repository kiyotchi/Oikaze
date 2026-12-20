<?php

declare(strict_types=1);

namespace Oikaze\Web\Session;

/**
 * File-backed PHP session storage (one file per session in the given dir).
 *
 * 監査修正: read() から write()/close() までセッションファイルの排他ロックを
 * 保持する(PHP 標準ハンドラ相当)。同一セッション ID の並行リクエストは
 * 後続が read を待つため、認証状態や CSRF の後書き勝ちによる消失が起きない
 */
final class FileSession implements \SessionHandlerInterface
{
    /** @var resource|null handle held exclusively between read() and write()/close() */
    private $lockHandle = null;

    private ?string $lockedId = null;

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
        if ($this->lockHandle !== null) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
            $this->lockedId = null;
        }

        return true;
    }

    public function read(string $id): string|false
    {
        $file = $this->path . '/' . self::safeName($id);
        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            return '';
        }
        // read から write/close まで保持: 並行リクエストはここで直列化される
        flock($handle, LOCK_EX);
        $this->lockHandle = $handle;
        $this->lockedId = $id;
        $content = stream_get_contents($handle);

        return $content === false ? '' : $content;
    }

    public function write(string $id, string $data): bool
    {
        $file = $this->path . '/' . self::safeName($id);
        if ($this->lockHandle !== null && $this->lockedId === $id) {
            rewind($this->lockHandle);
            ftruncate($this->lockHandle, 0);
            fwrite($this->lockHandle, $data);
            fflush($this->lockHandle);
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
            $this->lockedId = null;

            return true;
        }

        // read() を通っていない場合は従来どおり LOCK_EX で書く
        return file_put_contents($file, $data, LOCK_EX) !== false;
    }

    public function destroy(string $id): bool
    {
        if ($this->lockHandle !== null && $this->lockedId === $id) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
            $this->lockedId = null;
        }
        $file = $this->path . '/' . self::safeName($id);

        return !is_file($file) || @unlink($file);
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
