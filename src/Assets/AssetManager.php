<?php

declare(strict_types=1);

namespace Oikaze\Assets;

use Oikaze\Di\InvalidConfigException;

/**
 * Publishes asset bundle files to a runtime directory with content-hashed
 * URLs, and builds Tailwind CSS via the Tailwind CLI (npx @tailwindcss/cli).
 */
final class AssetManager
{
    /** @var array<class-string, array{0: list<string>, 1: list<string>}> bundle => [css urls, js urls] */
    private array $resolved = [];

    public function __construct(
        public string $basePath = 'runtime/assets',
        public string $urlPrefix = '/assets/',
        public ?\Oikaze\Log\Logger $logger = null,
        public string $npxBinary = 'npx',
    ) {
    }

    /**
     * Ensures the bundles (and their dependencies) are published and returns
     * the asset URLs in dependency order.
     *
     * @param list<class-string<AssetBundle>> $bundleClasses
     * @return array{0: list<string>, 1: list<string>} CSS and JS URLs in dependency order
     */
    public function ensure(array $bundleClasses): array
    {
        $css = [];
        $js = [];

        foreach ($bundleClasses as $class) {
            [$bundleCss, $bundleJs] = $this->publishBundle($class, []);
            $css = array_merge($css, $bundleCss);
            $js = array_merge($js, $bundleJs);
        }

        return [array_values(array_unique($css)), array_values(array_unique($js))];
    }

    /**
     * @param list<class-string> $visiting
     * @return array{0: list<string>, 1: list<string>}
     */
    private function publishBundle(string $class, array $visiting): array
    {
        if (isset($this->resolved[$class])) {
            return $this->resolved[$class];
        }

        if (in_array($class, $visiting, true)) {
            throw new InvalidConfigException("Circular asset bundle dependency involving \"$class\".");
        }

        if (!class_exists($class) || !is_subclass_of($class, AssetBundle::class)) {
            throw new InvalidConfigException("\"$class\" must extend " . AssetBundle::class . '.');
        }

        /** @var AssetBundle $bundle */
        $bundle = new $class();
        $bundle->init();

        $cssUrls = [];
        $jsUrls = [];

        foreach ($bundle->depends as $dependency) {
            [$depCss, $depJs] = $this->publishBundle($dependency, [...$visiting, $class]);
            $cssUrls = array_merge($cssUrls, $depCss);
            $jsUrls = array_merge($jsUrls, $depJs);
        }

        $baseDir = $bundle->basePath;

        if ($bundle->tailwindEntry !== null) {
            $cssUrls = array_merge($cssUrls, $this->publishTailwind($bundle, $class));
        }

        foreach ($bundle->css as $relative) {
            if ($relative === $bundle->tailwindEntry) {
                continue; // consumed by the Tailwind build
            }
            $cssUrls[] = $this->publishFile($baseDir, $relative, 'css');
        }

        foreach ($bundle->js as $relative) {
            $jsUrls[] = $this->publishFile($baseDir, $relative, 'js');
        }

        return $this->resolved[$class] = [$cssUrls, $jsUrls];
    }

    private function publishFile(string $baseDir, string $relative, string $kind): string
    {
        $source = $baseDir . '/' . $relative;
        if (!is_file($source)) {
            throw new InvalidConfigException("Asset source \"$source\" does not exist.");
        }

        $hash = substr(sha1_file($source) ?: '0', 0, 10);
        $name = preg_replace('/\W+/', '_', basename($relative, '.' . $kind)) ?? 'file';
        $target = $this->basePath . '/' . $name . '-' . $hash . '.' . $kind;

        if (!is_file($target)) {
            $this->ensureBasePath();
            copy($source, $target);
        }

        return $this->urlPrefix . basename($target);
    }

    /**
     * Builds the bundle's Tailwind entry (input contains `@import "tailwindcss"`)
     * and publishes the compiled CSS.
     *
     * @return list<string>
     */
    private function publishTailwind(AssetBundle $bundle, string $class): array
    {
        $entry = $bundle->basePath . '/' . $bundle->tailwindEntry;
        if (!is_file($entry)) {
            throw new InvalidConfigException("Tailwind entry \"$entry\" does not exist.");
        }

        $inputHash = substr(sha1_file($entry) ?: '0', 0, 10);
        // bundle hash covers the scan configuration too — changing sourceDirs
        // must invalidate the previously compiled output (stale-cache fix, M63)
        $bundleHash = substr(sha1($class . '|' . implode(',', $bundle->sourceDirs)), 0, 8);
        $target = $this->basePath . '/' . $bundleHash . '-' . $inputHash . '.css';

        if (!is_file($target)) {
            $this->ensureBasePath();

            $ok = $this->runTailwind($bundle, $entry, $target);
            if (!$ok) {
                // graceful fallback: publish the raw entry (unstyled page instead of crash)
                copy($entry, $target);
            }
        }

        return [$this->urlPrefix . basename($target)];
    }

    private function runTailwind(AssetBundle $bundle, string $entry, string $target): bool
    {
        $baseDir = $bundle->basePath;

        // Build a temp input that pulls in the entry and the scan sources.
        // Paths inside the temp input are relative to the bundle basePath;
        // Tailwind resolves @import relative to the importing file.
        $tempInput = './.tw-input-' . substr(sha1($entry . microtime()), 0, 8) . '.css';
        $entryPath = (string) $bundle->tailwindEntry;
        if (!str_starts_with($entryPath, './')) {
            $entryPath = './' . ltrim($entryPath, './');
        }
        $lines = ['@import ' . json_encode($entryPath, JSON_UNESCAPED_SLASHES) . ';'];
        foreach ($bundle->sourceDirs as $dir) {
            $lines[] = '@source ' . json_encode($dir, JSON_UNESCAPED_SLASHES) . ';';
        }
        file_put_contents($baseDir . '/' . substr($tempInput, 2), implode("\n", $lines) . "\n");

        // 監査修正: exec 内の cd ($baseDir) 後に相対パスで -o を渡すと書き出し先が
        // シェル側 cwd に依存して PHP の is_file($target) に hit しない
        // (ビルド成功が raw CSS フォールバックに隠蔽される)。絶対パスに固定する
        $targetAbsolute = $this->absolutize($target);
        $baseDirAbsolute = $this->absolutize($baseDir);

        $cmd = escapeshellarg($this->npxBinary)
            . ' --no-install @tailwindcss/cli'
            . ' -i ' . escapeshellarg($tempInput)
            . ' -o ' . escapeshellarg($targetAbsolute);

        $this->logger?->info('tailwind build', ['bundle' => $bundle::class]);

        $out = [];
        $exit = 1;

        exec('cd ' . escapeshellarg($baseDirAbsolute) . ' && ' . $cmd . ' 2>&1', $out, $exit);

        @unlink($baseDir . '/' . substr($tempInput, 2));

        if ($exit !== 0) {
            $this->logger?->warning('tailwind build failed, serving raw css', [
                'exit' => $exit,
                'output' => implode("\n", array_slice($out, -5)),
            ]);

            return false;
        }

        return is_file($target);
    }

    /** 相対パスを CWD(= フレームワールート)基準の絶対パスに正規化する。 */
    private function absolutize(string $path): string
    {
        $resolved = $path;
        if ($this->isRelative($resolved)) {
            $resolved = getcwd() . '/' . $resolved;
        }

        return (string) (realpath($resolved) ?: $resolved);
    }

    private function isRelative(string $path): bool
    {
        return $path !== '' && !str_starts_with($path, '/') && !preg_match('#^[A-Za-z]:\\\\#', $path);
    }

    private function ensureBasePath(): void
    {
        if (!is_dir($this->basePath)) {
            @mkdir($this->basePath, 0777, true);
        }
    }
}
