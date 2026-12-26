<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\InvalidConfigException;

/**
 * Template resolution + rendering for the Soyokaze generators.
 *
 * Resolution order (first match wins):
 *   1. app templates  — e.g. `{app}/templates/soyokaze/{generator}/{name}.tpl`
 *   2. framework default — `{framework}/templates/soyokaze/{generator}/{name}.tpl`
 *
 * Templates contain `%TOKEN%` placeholders replaced at render() time; dynamic
 * logic (schema-derived column blocks etc.) is computed by the generator and
 * passed in as placeholders. Overriding is therefore purely file-based.
 */
final class TemplateLoader
{
    /** @var list<string> absolute directories, first match wins */
    private array $searchDirs;

    /**
     * @param list<string>|null $searchDirs trailing-slash trimmed directories。
     * `null`(未指定)は {@see default()} と同じ解決(CWD/templates → framework 既定)。
     * 空配列は「どこも検索しない」なのでテスト等の限定用途向け。
     */
    public function __construct(?array $searchDirs = null)
    {
        if ($searchDirs === null) {
            $this->searchDirs = (static function (): array {
                $dirs = [];
                $cwd = \getcwd();
                if (is_string($cwd) && is_dir($cwd . '/templates')) {
                    $dirs[] = $cwd . '/templates';
                }
                $dirs[] = self::frameworkTemplatesDir();

                return $dirs;
            })();
        } else {
            $this->searchDirs = array_values(array_map(
                static fn (string $dir): string => rtrim($dir, '/'),
                $searchDirs,
            ));
        }
    }

    /** app `templates/` (when present in CWD) → framework defaults */
    public static function default(): self
    {
        $dirs = [];
        $cwd = \getcwd();
        if (is_string($cwd) && is_dir($cwd . '/templates')) {
            $dirs[] = $cwd . '/templates';
        }
        $dirs[] = self::frameworkTemplatesDir();

        return new self($dirs);
    }

    public static function frameworkTemplatesDir(): string
    {
        return dirname(__DIR__, 2) . '/templates';
    }

    /**
     * Resolves a template file path.
     */
    public function path(string $generator, string $name): string
    {
        $relative = 'soyokaze/' . $generator . '/' . $name . '.tpl';

        foreach ($this->searchDirs as $dir) {
            $file = $dir . '/' . $relative;
            if (is_file($file)) {
                return $file;
            }
        }

        throw new InvalidConfigException(
            "Template not found: \"$relative\". Searched: " . implode(', ', $this->searchDirs) . '.',
        );
    }

    public function has(string $generator, string $name): bool
    {
        try {
            $this->path($generator, $name);

            return true;
        } catch (InvalidConfigException) {
            return false;
        }
    }

    /**
     * @param array<string, string> $placeholders %TOKEN% => value
     */
    public function render(string $generator, string $name, array $placeholders = []): string
    {
        $content = (string) file_get_contents($this->path($generator, $name));

        return $placeholders === [] ? $content : strtr($content, $placeholders);
    }
}
