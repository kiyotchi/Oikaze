<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

/**
 * A file produced by a Soyokaze generator.
 */
final class GeneratedFile
{
    /**
     * @param string $path   absolute output path
     * @param string $content file content
     */
    public function __construct(
        public readonly string $path,
        public readonly string $content,
    ) {
    }

    public function existsOnDisk(): bool
    {
        return is_file($this->path);
    }

    /** @return bool true when the file was written (false when it already existed) */
    public function write(bool $overwrite = false): bool
    {
        if (!$overwrite && $this->existsOnDisk()) {
            return false;
        }

        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        return file_put_contents($this->path, $this->content) !== false;
    }
}
