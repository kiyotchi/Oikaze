<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Web\UploadedFile;

/**
 * Validates an attribute holding an {@see UploadedFile}, a list of them, or a
 * local file path (string):
 *
 *   ['avatar', 'file', 'extensions' => ['jpg', 'png'], 'maxSize' => 2 * 1024 * 1024],
 *
 * Empty values are skipped by default (combine with 'required' when a file
 * must be provided).
 */
class FileValidator extends Validator
{
    /** multiple-uploaded-files attributes (maxFiles) carry array values */
    protected bool $acceptsArrays = true;

    /** @var list<string> allowed extensions, case-insensitive, without leading dot */
    public array $extensions = [];

    /** @var list<string> allowed client MIME types, supports 'image/*' */
    public array $mimeTypes = [];

    /** minimum file size in bytes (inclusive) */
    public ?int $minSize = null;

    /** maximum file size in bytes (inclusive) */
    public ?int $maxSize = null;

    /** when the value is an array of uploads: maximum number of files */
    public int $maxFiles = 1;

    public string $message = '';

    public string $tooSmall = '';

    public string $tooBig = '';

    public string $wrongExtension = '';

    public string $wrongMimeType = '';

    public string $tooMany = '';

    protected function defaultMessages(): array
    {
        return [
            'message' => 'file.invalid',
            'tooSmall' => 'file.tooSmall',
            'tooBig' => 'file.tooBig',
            'wrongExtension' => 'file.wrongExtension',
            'wrongMimeType' => 'file.wrongMimeType',
            'tooMany' => 'file.tooMany',
        ];
    }

    /** @return array<string, string> */
    protected function messagePlaceholders(): array
    {
        return [
            '{extensions}' => implode(', ', $this->extensions),
            '{mimeTypes}' => implode(', ', $this->mimeTypes),
            '{min}' => (string) $this->minSize,
            '{max}' => (string) $this->maxSize,
            '{limit}' => (string) $this->maxFiles,
        ];
    }

    protected function validateAttribute(ValidatesModel $model, string $attribute, mixed $value): ?string
    {
        if (is_array($value)) {
            $count = \count($value);
            if ($count > $this->maxFiles) {
                return $this->tooMany;
            }
            foreach ($value as $file) {
                $message = $this->validateFile($file);
                if ($message !== null) {
                    return $message;
                }
            }

            return null;
        }

        return $this->validateFile($value);
    }

    /** @inheritDoc */
    public function clientAttributes(): array
    {
        if ($this->extensions === []) {
            return [];
        }

        return ['accept' => implode(',', array_map(
            static fn (string $ext): string => '.' . ltrim($ext, '.'),
            $this->extensions,
        ))];
    }

    /**
     * Overridable per-file check (ImageValidator chains to this).
     *
     * @param mixed $file UploadedFile, array element thereof, or a path string
     */
    protected function validateFile(mixed $file): ?string
    {
        if ($file instanceof UploadedFile) {
            if ($file->getError() !== \UPLOAD_ERR_OK) {
                return $this->message;
            }
            if ($this->extensions !== [] && !in_array($file->getExtension(), $this->lowerExtensions(), true)) {
                return $this->wrongExtension;
            }
            if ($this->mimeTypes !== [] && !$this->mimeMatches($file->getMimeType())) {
                return $this->wrongMimeType;
            }
            $size = $file->getSize();
        } elseif (is_string($file) && $file !== '' && is_file($file)) {
            if ($this->extensions !== [] && !in_array($this->extensionOf($file), $this->lowerExtensions(), true)) {
                return $this->wrongExtension;
            }
            if ($this->mimeTypes !== [] && !$this->mimeMatches($this->mimeTypeOf($file))) {
                return $this->wrongMimeType;
            }
            $size = (int) filesize($file);
        } else {
            return $this->message;
        }

        if ($this->minSize !== null && $size < $this->minSize) {
            return $this->tooSmall;
        }
        if ($this->maxSize !== null && $size > $this->maxSize) {
            return $this->tooBig;
        }

        return null;
    }

    /** @return list<string> */
    protected function lowerExtensions(): array
    {
        return array_map(
            static fn (mixed $ext): string => strtolower(ltrim((string) $ext, '.')),
            $this->extensions,
        );
    }

    private function mimeMatches(string $clientMime): bool
    {
        $mime = strtolower($clientMime);
        foreach ($this->mimeTypes as $pattern) {
            $pattern = strtolower((string) $pattern);
            if ($pattern === '*' || $pattern === $mime) {
                return true;
            }
            if (str_ends_with($pattern, '/*') && str_starts_with($mime, substr($pattern, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    protected function extensionOf(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    protected function mimeTypeOf(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return strtolower((string) ($finfo->file($path) ?: ''));
    }
}
