<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

/**
 * `soyokaze spa` / `new --spa`: generates the SPA scaffold that runs on the
 * M32/M33 server + runtime foundation (M34):
 *
 *   app/
 *   ├─ views/spa/app.php                    # customizable shell (shellView)
 *   ├─ resources/js/app.js + pages/*.js     # vanilla ES modules (no build step)
 *   ├─ controllers/api/HealthController.php # GET /api/v1/health
 *   └─ assets/{SpaAsset.php,css/spa.css}    # AssetBundle delivery + Tailwind entry
 *
 * `preset: 'vite'` adds package.json / vite.config.js and a manifestFormat:
 * vite config snippet. DB connection is not required.
 */
final class SpaGenerator
{
    private TemplateLoader $loader;

    public function __construct(?TemplateLoader $loader = null)
    {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * @param array<string, mixed> $options out / namespace / apiPrefix / preset / mountId
     * @return list<GeneratedFile>
     */
    public function generate(array $options = []): array
    {
        $out = rtrim((string) ($options['out'] ?? 'app'), '/');
        $namespace = (string) ($options['namespace'] ?? 'App');
        $apiPrefix = (string) ($options['apiPrefix'] ?? '/api/v1');
        $preset = (string) ($options['preset'] ?? 'vanilla');
        $mountId = (string) ($options['mountId'] ?? 'oikaze-app');

        if (!in_array($preset, ['vanilla', 'vite'], true)) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Invalid SPA preset \"$preset\" (use \"vanilla\" or \"vite\").",
            );
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $namespace) !== 1) {
            throw new \Oikaze\Base\InvalidConfigException("Invalid namespace \"$namespace\".");
        }

        $files = [
            new GeneratedFile($out . '/views/spa/app.php', $this->loader->render('spa', 'shell')),
            new GeneratedFile($out . '/resources/js/app.js', $this->loader->render('spa', 'app-js', [
                '%API_PREFIX%' => $apiPrefix,
            ])),
            new GeneratedFile($out . '/resources/js/pages/home.js', $this->loader->render('spa', 'page-home')),
            new GeneratedFile($out . '/resources/js/pages/about.js', $this->loader->render('spa', 'page-about')),
            new GeneratedFile($out . '/resources/js/pages/not-found.js', $this->loader->render('spa', 'page-not-found')),
            new GeneratedFile($out . '/controllers/api/HealthController.php', $this->loader->render('spa', 'health-controller', [
                '%NS%' => $namespace,
                '%API_PREFIX%' => $apiPrefix,
            ])),
            new GeneratedFile($out . '/assets/css/spa.css', $this->loader->render('spa', 'spa-css', [
                '%NS%' => $namespace,
            ])),
            new GeneratedFile($out . '/assets/SpaAsset.php', $this->loader->render('spa', 'spa-asset-class', [
                '%NS%' => $namespace,
            ])),
        ];

        if ($preset === 'vite') {
            $files[] = new GeneratedFile($out . '/package.json', $this->loader->render('spa', 'package-json', [
                '%NS_LOWER%' => strtolower($namespace),
            ]));
            $files[] = new GeneratedFile($out . '/vite.config.js', $this->loader->render('spa', 'vite-config'));
        }

        return $files;
    }

    /**
     * The `'spa' => [...]` config to paste into the front controller (or
     * `new` embeds it). Also hints at the UrlResolver pathPrefixes entry.
     *
     * @param array<string, mixed> $options namespace/apiPrefix/preset/mountId
     */
    public function configSnippet(array $options = []): string
    {
        $namespace = (string) ($options['namespace'] ?? 'App');
        $apiPrefix = (string) ($options['apiPrefix'] ?? '/api/v1');
        $preset = (string) ($options['preset'] ?? 'vanilla');
        $mountId = (string) ($options['mountId'] ?? 'oikaze-app');

        $manifest = '';
        if ($preset === 'vite') {
            $manifest = "            'manifest' => __DIR__ . '/public/build/manifest.json',\n"
                . "            'manifestFormat' => 'vite',\n";
        }

        $lines = [
            "'spa' => [",
            "            'mountId' => '" . $mountId . "',",
            "            'shellView' => __DIR__ . '/views/spa/app.php',",
            "            'bundles' => [" . ($namespace === '' ? '' : '\\') . $namespace . '\assets\SpaAsset::class],',
        ];
        if ($manifest !== '') {
            $lines[] = trim($manifest);
        }
        $lines[] = '        ],';
        $lines[] = '';
        $lines[] = "// UrlResolver settings (same prefix for SPA apiPrefixes):";
        $lines[] = "// 'pathPrefixes' => ['" . $apiPrefix . "' => " . ($namespace === '' ? '' : '\\') . $namespace . '\controllers\api],';

        return implode("\n", $lines);
    }
}
