<?php

declare(strict_types=1);

namespace Oikaze\Log;

/**
 * File target with size- or date-based rotation (M28).
 *
 *   new FileTarget([
 *       'path' => 'runtime/logs/app.log',  // '{date}' is replaced in date mode
 *       'levels' => ['error', 'warning'],  // null = all levels
 *       'except' => ['sql'],               // category blacklist
 *       'rotateBy' => 'size',              // or 'date'
 *       'maxSize' => 10 * 1024 * 1024,
 *       'maxFiles' => 5,
 *   ])
 */
final class FileTarget implements TargetInterface
{
    public string $path = '';

    /** @var list<string>|null null = every level */
    public ?array $levels = null;

    /** @var list<string> categories to skip */
    public array $except = [];

    /** @var 'size'|'date' */
    public string $rotateBy = 'size';

    public int $maxSize = 10485760;

    public int $maxFiles = 5;

    private const DATE_PLACEHOLDER = '{date}';

    /**
     * @param array<string, mixed> $config property overrides (see class doc)
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    /**
     * Level whitelist + category blacklist filter.
     */
    public function accepts(string $level, string $category): bool
    {
        if ($this->levels !== null
            && !in_array(strtolower($level), array_map('strtolower', $this->levels), true)) {
            return false;
        }
        if (in_array($category, $this->except, true)) {
            return false;
        }

        return true;
    }

    public function collect(string $level, string $category, string $message, array $context): void
    {
        if (!$this->accepts($level, $category)) {
            return;
        }

        $file = $this->filePath();
        $dir = \dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $this->rotateIfNeeded();

        @file_put_contents($file, $this->line($level, $category, $message, $context), FILE_APPEND | LOCK_EX);
    }

    /** @param array<string, mixed> $context */
    private function line(string $level, string $category, string $message, array $context): string
    {
        // 監査修正: メッセージ内の改行はログ偽造に使えるため 1 行化する
        $message = str_replace(["\r\n", "\r", "\n"], ' ', $message);

        return \sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context === [] ? '' : json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    private function filePath(): string
    {
        if ($this->rotateBy === 'date') {
            if (str_contains($this->path, self::DATE_PLACEHOLDER)) {
                return str_replace(self::DATE_PLACEHOLDER, date('Y-m-d'), $this->path);
            }
            $dot = strrpos($this->path, '.');

            return $dot === false
                ? $this->path . '.' . date('Y-m-d')
                : substr($this->path, 0, $dot) . '.' . date('Y-m-d') . substr($this->path, $dot);
        }

        return $this->path;
    }

    private function rotateIfNeeded(): void
    {
        if ($this->rotateBy === 'date') {
            $this->pruneByDate();

            return;
        }

        $file = $this->path;
        if (!is_file($file) || (int) @filesize($file) < $this->maxSize) {
            return;
        }

        for ($i = $this->maxFiles - 1; $i >= 1; $i--) {
            if (is_file("$file.$i")) {
                @rename("$file.$i", "$file." . ($i + 1));
            }
        }
        if ($this->maxFiles >= 1) {
            @rename($file, $file . '.1');
        }
        @unlink($file . '.' . ($this->maxFiles + 1));
    }

    /** deletes date-rotated files older than $maxFiles days (date mode only) */
    private function pruneByDate(): void
    {
        if ($this->maxFiles <= 0) {
            return;
        }

        $pattern = str_contains($this->path, self::DATE_PLACEHOLDER)
            ? str_replace(self::DATE_PLACEHOLDER, '*', $this->path)
            : self::infixDatePattern($this->path);

        $files = @glob($pattern) ?: [];
        $cutoff = time() - $this->maxFiles * 86400;
        foreach ($files as $file) {
            $file = (string) $file;
            if (is_file($file) && (int) @filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }

    /** glob pattern matching date-infix variants (`app.<date>.log`) */
    private static function infixDatePattern(string $path): string
    {
        $dot = strrpos($path, '.');

        return $dot === false
            ? $path . '.*'
            : substr($path, 0, $dot) . '.*' . substr($path, $dot);
    }
}
