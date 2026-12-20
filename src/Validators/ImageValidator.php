<?php

declare(strict_types=1);

namespace Oikaze\Validators;

use Oikaze\Web\UploadedFile;

/**
 * File validator that also checks the image dimensions via `getimagesize()`
 * (no GD required — plain PNG/JPEG/GIF/WebP headers are recognised):
 *
 *   ['photo', 'image', 'maxSize' => 5 * 1024 * 1024, 'minWidth' => 100, 'minHeight' => 100],
 */
final class ImageValidator extends FileValidator
{
    public ?int $minWidth = null;

    public ?int $maxWidth = null;

    public ?int $minHeight = null;

    public ?int $maxHeight = null;

    public string $notImage = '';

    public string $tooNarrow = '';

    public string $tooWide = '';

    public string $tooShortHeight = '';

    public string $tooHigh = '';

    protected function defaultMessages(): array
    {
        return [
            'notImage' => 'image.notImage',
            'tooNarrow' => 'image.tooNarrow',
            'tooWide' => 'image.tooWide',
            'tooShortHeight' => 'image.tooShort',
            'tooHigh' => 'image.tooHigh',
        ];
    }

    /** @return array<string, string> */
    protected function messagePlaceholders(): array
    {
        return [
            '{minWidth}' => (string) $this->minWidth,
            '{maxWidth}' => (string) $this->maxWidth,
            '{minHeight}' => (string) $this->minHeight,
            '{maxHeight}' => (string) $this->maxHeight,
        ];
    }

    protected function validateFile(mixed $file): ?string
    {
        // 監査修正: サイズ上限を先に検査。画像判定(getContents())が全内容を
        // メモリに展開するため、maxSize 指定があれば巨大 POST をメモリに置かない
        $size = $file instanceof UploadedFile
            ? ($file->getError() === \UPLOAD_ERR_OK ? $file->getSize() : -1)
            : (is_string($file) && is_file($file) ? (int) filesize($file) : null);
        if ($size !== null) {
            if ($this->maxSize !== null && $size > $this->maxSize) {
                return $this->tooBig;
            }
            if ($this->minSize !== null && $size >= 0 && $size < $this->minSize) {
                return $this->tooSmall;
            }
        }

        $info = $this->imageInfo($file);
        if ($info === null) {
            return $this->notImage;
        }
        [$width, $height] = $info;

        if ($this->minWidth !== null && $width < $this->minWidth) {
            return $this->tooNarrow;
        }
        if ($this->maxWidth !== null && $width > $this->maxWidth) {
            return $this->tooWide;
        }
        if ($this->minHeight !== null && $height < $this->minHeight) {
            return $this->tooShortHeight;
        }
        if ($this->maxHeight !== null && $height > $this->maxHeight) {
            return $this->tooHigh;
        }

        return parent::validateFile($file);
    }

    /**
     * @return array{0: int, 1: int}|null [width, height]; null when not an image
     */
    private function imageInfo(mixed $file): ?array
    {
        $path = null;

        if ($file instanceof UploadedFile) {
            if ($file->getError() !== \UPLOAD_ERR_OK) {
                return null;
            }
            $stream = $file->getUploadedFile()->getStream();
            $data = $stream->getContents();
            $path = (string) tempnam(sys_get_temp_dir(), 'oikaze-img');
            file_put_contents($path, $data);
        } elseif (is_string($file) && $file !== '' && is_file($file)) {
            $path = $file;
        } else {
            return null;
        }

        try {
            $info = @getimagesize($path);

            return is_array($info) ? [(int) $info[0], (int) $info[1]] : null;
        } finally {
            $cleanup = $file instanceof UploadedFile;
            if ($cleanup && is_string($path) && is_file($path)) {
                @unlink($path);
            }
        }
    }
}
