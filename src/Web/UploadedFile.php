<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Uploaded file wrapper with validation/save helpers (M23).
 *
 *   $file = UploadedFile::fromRequest($request, 'avatar');   // ?UploadedFile
 *   if ($file !== null && $file->validate([
 *       'extensions' => ['jpg', 'png'],
 *       'mimeTypes'  => ['image/*'],
 *       'maxSize'    => 2 * 1024 * 1024,
 *   ])) {
 *       $file->saveAs('/path/to/upload');
 *   }
 */
final class UploadedFile
{
    public function __construct(private readonly UploadedFileInterface $file)
    {
    }

    public static function fromUploadedFile(UploadedFileInterface $file): self
    {
        return new self($file);
    }

    /**
     * Extracts an uploaded file from the PSR-7 request (first element when the
     * value is an array of uploaded files).
     */
    public static function fromRequest(ServerRequestInterface $request, string $name): ?self
    {
        $files = $request->getUploadedFiles();
        if (!isset($files[$name])) {
            return null;
        }
        $file = $files[$name];
        if ($file instanceof UploadedFileInterface) {
            return new self($file);
        }
        if (is_array($file)) {
            foreach ($file as $item) {
                if ($item instanceof UploadedFileInterface) {
                    return new self($item);
                }
            }
        }

        return null;
    }

    public function getUploadedFile(): UploadedFileInterface
    {
        return $this->file;
    }

    public function getError(): int
    {
        return $this->file->getError();
    }

    public function getName(): string
    {
        return (string) ($this->file->getClientFilename() ?? '');
    }

    public function getExtension(): string
    {
        $name = $this->getName();
        $ext = pathinfo($name, PATHINFO_EXTENSION);

        return strtolower($ext);
    }

    public function getSize(): int
    {
        return (int) ($this->file->getSize() ?? 0);
    }

    public function getMimeType(): string
    {
        return (string) ($this->file->getClientMediaType() ?? '');
    }

    /**
     * Moves the uploaded file to a destination path (creates the parent dir).
     *
     * @throws \RuntimeException when the upload failed or the move fails
     */
    public function saveAs(string $path): void
    {
        $this->assertOk();
        $dir = dirname($path);
        if ($dir !== '' && $dir !== '.' && !is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $this->file->moveTo($path);
    }

    /**
     * Stores the upload on a Storage disk (M46):
     *
     *   $file->storeAs('avatars/user-1.jpg');            // storage/app/avatars/…
     *   $file->storeAs('public/avatars/user-1.jpg');     // → URL /storage/avatars/user-1.jpg
     *   $path = $file->store('public');                  // auto filename, e.g. public/uXy3Ab.jpeg
     *
     * @param string $path target path on the disk (default disk 'local')
     * @param string|null $disk disk name (default: Storage default = 'local')
     * @return string the path passed (for chaining); throws on failure
     */
    public function storeAs(string $path, ?string $disk = null): string
    {
        $this->assertOk();

        $adapter = \Oikaze\Storage\Storage::disk($disk);
        $tempPath = (string) tempnam(sys_get_temp_dir(), 'oikaze-store');
        try {
            $this->file->moveTo($tempPath);
            if (!$adapter->writeFrom($tempPath, $path)) {
                throw new \RuntimeException("Cannot store the upload at \"$path\".");
            }
        } finally {
            @unlink($tempPath);
        }

        return $path;
    }

    /** `storeAs($directory . '/' . uniqid() . '.' . ext)` — returns the stored path. */
    public function store(string $directory = '', ?string $disk = null): string
    {
        $this->assertOk();
        // 監査修正: クライアント由来の拡張子は英数のみに限定(.php 等の保存を防ぐ)
        $extension = strtolower($this->getExtension());
        $extension = preg_match('/^[a-z0-9]{1,12}$/', $extension) === 1 ? '.' . $extension : '';
        $filename = uniqid('u', false) . $extension;

        return $this->storeAs(rtrim($directory, '/') . '/' . $filename, $disk);
    }

    private function assertOk(): void
    {
        if ($this->file->getError() !== \UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed (error code ' . $this->file->getError() . ').');
        }
    }

    /**
     * Validates the upload.
     *
     * Supported rules:
     *   extensions: list<string> allowed extensions (case-insensitive, no leading dot)
     *   mimeTypes:  list<string> allowed client media types; supports 'image/*'
     *   minSize:    int minimum size in bytes (inclusive)
     *   maxSize:    int maximum size in bytes (inclusive)
     *
     * @param array<string, mixed> $rules
     */
    public function validate(array $rules = []): bool
    {
        if ($this->file->getError() !== \UPLOAD_ERR_OK) {
            return false;
        }

        $extensions = $rules['extensions'] ?? null;
        if (is_array($extensions)) {
            $allowed = array_map(
                static fn (mixed $ext): string => strtolower(ltrim((string) $ext, '.')),
                $extensions,
            );
            if ($allowed !== [] && !in_array($this->getExtension(), $allowed, true)) {
                return false;
            }
        }

        $mimeTypes = $rules['mimeTypes'] ?? null;
        if (is_array($mimeTypes)) {
            $mime = strtolower($this->getMimeType());
            $matched = false;
            foreach ($mimeTypes as $pattern) {
                $pattern = strtolower((string) $pattern);
                if ($pattern === '*' || $pattern === $mime) {
                    $matched = true;
                    break;
                }
                if (str_ends_with($pattern, '/*') && str_starts_with($mime, substr($pattern, 0, -1))) {
                    $matched = true;
                    break;
                }
            }
            if ($mimeTypes !== [] && !$matched) {
                return false;
            }
        }

        $size = $this->getSize();
        if (isset($rules['minSize']) && is_numeric($rules['minSize']) && $size < (int) $rules['minSize']) {
            return false;
        }
        if (isset($rules['maxSize']) && is_numeric($rules['maxSize']) && $size > (int) $rules['maxSize']) {
            return false;
        }

        return true;
    }
}
