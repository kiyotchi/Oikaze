<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Console\Command;
use Oikaze\Soyokaze\GeneratedFile;
use Oikaze\Soyokaze\ModuleGenerator;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * `new <path>`: generates a production-shaped application skeleton:
 *
 *   {path}/
 *   ├─ public/index.php     ← DocumentRoot entry (1-line wrapper; web root = this dir)
 *   ├─ public/.htaccess     ← Apache clean URLs (rewrite to index.php)
 *   ├─ router.php           ← for `php -S` (statics are served from public/)
 *   ├─ index.php            ← front controller (loads .env, boots Application)
 *   ├─ .env
 *   ├─ README.md            ← quickstart + Soyokaze guides
 *   ├─ .gitignore           ← vendor/runtime/.env/db data + OS/IDE entries
 *   ├─ docker-compose.yml   ← dev stack (PHP + MariaDB@./db/data + Mailpit)
 *   ├─ docker/php/Dockerfile  (pdo_mysql enabled dev image)
 *   ├─ controllers/SiteController.php
 *   ├─ views/site/index.php + layouts/main.php
 *   ├─ assets/AppAsset.php + css/app.css
 *   └─ models/ migrations/ jobs/
 *
 * It also registers the PSR-4 mapping in the nearest composer.json.
 */
final class NewCommand extends Command
{
    private TemplateLoader $loader;

    public function __construct(?TemplateLoader $loader = null)
    {
        $this->loader = $loader ?? TemplateLoader::default();
    }
    use \Oikaze\Soyokaze\GeneratedCode;

    public function name(): string
    {
        return 'new';
    }

    public function describe(): string
    {
        return 'Create an application skeleton (`new [path=App] [--namespace=App] [--module=admin] [--force]`)';
    }

    public function run(array $args = []): int
    {
        $path = $this->positionals($args)[0] ?? 'App';
        $namespace = $this->optValue($args, 'namespace') ?? ucfirst(basename($path));
        $force = $this->hasFlag($args, '--force', '-f');

        // --spa / --spa=vite: generate the SPA scaffold alongside the app (M34)
        $spaPreset = null;
        foreach ($args as $arg) {
            if ($arg === '--spa') {
                $spaPreset = 'vanilla';

                break;
            }
            if (str_starts_with($arg, '--spa=')) {
                $spaPreset = substr($arg, 6);

                break;
            }
        }
        if ($spaPreset !== null && !in_array($spaPreset, ['vanilla', 'vite'], true)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'spaInvalidPreset', ['preset' => $spaPreset]) . "\n");

            return 2;
        }

        $modulesRaw = $this->optValue($args, 'module');
        $moduleIds = [];
        if ($modulesRaw !== null) {
            foreach (explode(',', $modulesRaw) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $moduleIds[] = $part;
                }
            }
        }

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $namespace) !== 1) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'newInvalidNamespace', ['namespace' => $namespace]) . "\n");

            return 2;
        }

        $dir = rtrim($path, '/');
        foreach (['index.php', 'public/index.php'] as $sentinel) {
            if (is_file($dir . '/' . $sentinel) && !$force) {
                fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'newAlreadyExists', ['dir' => $dir]) . "\n");

                return 1;
            }
        }

        // Generate shallower modules first so full parents win over ancestor stubs.
        usort($moduleIds, static fn (string $a, string $b): int => substr_count($a, '/') <=> substr_count($b, '/'));
        $moduleGenerator = new ModuleGenerator($this->loader);
        /** @var array<string, GeneratedFile> $moduleFiles */
        $moduleFiles = [];
        try {
            foreach ($moduleIds as $moduleId) {
                foreach ($moduleGenerator->generate($moduleId, ['namespace' => $namespace, 'out' => $dir]) as $file) {
                    if (!isset($moduleFiles[$file->path])) {
                        $moduleFiles[$file->path] = $file;
                    }
                }
            }
        } catch (InvalidConfigException) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'newInvalidModule', ['module' => $modulesRaw ?? '']) . "\n");

            return 2;
        }

        $modulesConfig = '';
        if ($moduleIds !== []) {
            $modulesConfig = "\n" . $moduleGenerator->configSnippet($moduleIds, ['namespace' => $namespace]);
        }

        $spaConfig = '';
        $spaGenerator = new \Oikaze\Soyokaze\SpaGenerator($this->loader);
        if ($spaPreset !== null) {
            try {
                foreach ($spaGenerator->generate([
                    'out' => $dir,
                    'namespace' => $namespace,
                    'preset' => $spaPreset,
                ]) as $spaFile) {
                    $files2[] = $spaFile;
                }
            } catch (\Oikaze\Base\InvalidConfigException $e) {
                fwrite(\STDERR, $e->getMessage() . "\n");

                return 2;
            }
            $spaConfig = "\n        " . $spaGenerator->configSnippet([
                'namespace' => $namespace,
                'preset' => $spaPreset,
            ]);
        }

        $files = $this->skeleton($dir, $namespace, $modulesConfig, $spaConfig);
        foreach ($moduleFiles as $file) {
            $files[] = $file;
        }
        foreach ($files2 ?? [] as $file) {
            $files[] = $file;
        }
        foreach ($files as $file) {
            $this->report($file, $force);
        }

        $this->patchComposerJson($dir, $namespace);

        echo "\n" . \Oikaze\Base\I18N::translate('cli', 'newNextSteps') . "\n";
        echo \Oikaze\Base\I18N::translate('cli', 'newStepDumpAutoload') . "\n";
        echo \Oikaze\Base\I18N::translate('cli', 'newStepServe', ['dir' => $dir, 'php' => \escapeshellarg(\PHP_BINARY)]) . "\n";
        echo \Oikaze\Base\I18N::translate('cli', 'newStepOpen') . "\n";
        foreach ($moduleIds as $moduleId) {
            echo \Oikaze\Base\I18N::translate('cli', 'newModuleReady', ['module' => $moduleId]) . "\n";
        }
        if ($spaPreset !== null) {
            echo \Oikaze\Base\I18N::translate('cli', 'newSpaReady', ['preset' => $spaPreset]) . "\n";
        }

        return 0;
    }

    /**
     * @return list<GeneratedFile>
     */
    private function skeleton(string $dir, string $namespace, string $modulesConfig = '', string $spaConfig = ''): array
    {
        return [
            new GeneratedFile($dir . '/public/index.php', $this->templateLoaderTemplate('new', 'public-index')),
            new GeneratedFile($dir . '/router.php', $this->templateLoaderTemplate('new', 'router')),
            new GeneratedFile($dir . '/index.php', $this->templateLoaderTemplate('new', 'front-controller', [
                '%VENDOR%' => $this->vendorRequirePath($dir),
                '%NS%' => $namespace,
                '%NS_UPPER%' => strtoupper($namespace),
                '%MODULES_CONFIG%' => $modulesConfig,
                '%SPA_CONFIG%' => $spaConfig,
            ])),
            new GeneratedFile($dir . '/.env', $this->templateLoaderTemplate('new', 'env')),
            // M80: README / .gitignore / docker-compose.yml (dev stack sample)
            new GeneratedFile($dir . '/README.md', $this->templateLoaderTemplate('new', 'readme', [
                '%NS%' => $namespace,
                '%OUT%' => basename($dir),
                '%VENDOR_BIN%' => $this->composeVendorBin($dir),
            ])),
            new GeneratedFile($dir . '/.gitignore', $this->templateLoaderTemplate('new', 'gitignore')),
            new GeneratedFile($dir . '/public/.htaccess', $this->templateLoaderTemplate('new', 'htaccess')),
            new GeneratedFile($dir . '/docker-compose.yml', $this->templateLoaderTemplate('new', 'docker-compose', [
                '%CONTAINER_APP_DIR%' => $this->composeContainerAppDir($dir),
                '%WEB_VOLUMES%' => $this->composeWebVolumes($dir),
                '%VENDOR_BIN%' => $this->composeVendorBin($dir),
                '%LAYOUT_NOTE%' => $this->composeLayoutNote($dir),
            ])),
            // pdo_mysql 有効化の開発イメージ(M82: MariaDB をそのまま使えるように)
            new GeneratedFile($dir . '/docker/php/Dockerfile', $this->templateLoaderTemplate('new', 'docker-php-dockerfile')),
            new GeneratedFile($dir . '/controllers/SiteController.php', $this->templateLoaderTemplate('new', 'site-controller', ['%NS%' => $namespace])),
            new GeneratedFile($dir . '/views/site/index.php', $this->templateLoaderTemplate('new', 'home', ['%NAME%' => \Oikaze\Base\I18N::appName()])),
            new GeneratedFile($dir . '/views/layouts/main.php', $this->templateLoaderTemplate('new', 'layout', ['%NS%' => $namespace, '%TITLE%' => \Oikaze\Base\I18N::appName()])),
            new GeneratedFile($dir . '/assets/AppAsset.php', $this->templateLoaderTemplate('new', 'asset-class', ['%NS%' => $namespace])),
            new GeneratedFile($dir . '/assets/css/app.css', $this->templateLoaderTemplate('new', 'tailwind-entry')),
            new GeneratedFile($dir . '/models/.gitkeep', ''),
            new GeneratedFile($dir . '/migrations/.gitkeep', ''),
            new GeneratedFile($dir . '/jobs/.gitkeep', ''),
        ];
    }

    /**
     * Registers "Namespace\ => dir/" in the nearest composer.json (best effort).
     *
     * M82: アプリがプロジェクトルート自身(composer.json と同階層)の場合は
     * PSR-4 パス './' で登録する(従来は basename を付けて壊れることがあった)。
     */
    private function patchComposerJson(string $dir, string $namespace): void
    {
        // アプリ基点で最寄りを探す(アプリルート自身に composer.json がある場合も拾う)
        $composer = $this->findComposerJson($dir);

        if ($composer === null) {
            echo \Oikaze\Base\I18N::translate('cli', 'newPsr4NoComposer', ['namespace' => $namespace, 'dir' => basename($dir)]) . "\n";

            return;
        }

        $composerDir = realpath(dirname($composer)) ?: dirname($composer);
        $appReal = $this->normalizeDir($dir);
        if ($appReal === $composerDir) {
            $appDir = '.';
        } else {
            $appDir = trim(str_replace($composerDir, '', $appReal), '/');
        }

        $json = json_decode((string) file_get_contents($composer), true);
        if (!is_array($json)) {
            echo \Oikaze\Base\I18N::translate('cli', 'newPsr4InvalidJson', ['composer' => $composer]) . "\n";

            return;
        }

        if (isset($json['autoload']['psr-4'][$namespace . '\\'])) {
            echo \Oikaze\Base\I18N::translate('cli', 'newPsr4AlreadyMapped', ['namespace' => $namespace, 'composer' => $composer]) . "\n";

            return;
        }

        $json['autoload']['psr-4'][$namespace . '\\'] = $appDir === '.' ? './' : $appDir . '/';

        $encoded = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($encoded)) {
            echo \Oikaze\Base\I18N::translate('cli', 'newPsr4EncodeFailed', ['composer' => $composer]) . "\n";

            return;
        }
        file_put_contents($composer, $encoded . "\n");
        echo \Oikaze\Base\I18N::translate('cli', 'newPsr4Added', ['namespace' => $namespace, 'dir' => $appDir, 'composer' => $composer]) . "\n";
    }

    private function vendorRequirePath(string $dir): string
    {
        $appRoot = $this->normalizeDir($dir);
        $composer = $this->findComposerJson($appRoot);
        $vendorBase = $composer !== null ? dirname($composer) . '/vendor' : null;
        if ($vendorBase === null) {
            return '../vendor';
        }
        // M82: アプリがプロジェクトルート自身のときは './vendor'(従来は誤って
        // '../vendor' を返し、composer インストール直下の雛形が壊れていた)
        if (str_starts_with($vendorBase, $appRoot . '/')) {
            return rtrim(ltrim(substr($vendorBase, \strlen($appRoot)), '/'), '/') ?: 'vendor';
        }
        return $this->relativePath($appRoot, $vendorBase);
    }

    /**
     * M83: 生成直前でアプリディレクトリがまだ存在しないと `realpath()` が失敗し、
     * `$dir` が相対パスのまま残る。この状態で最寄り composer.json は CWD 相対
     * (`./composer.json`)で発見され、require パスが `'.././vendor'` のようになる
     * (機能上は同一だが、生成物のパスが汚く、テストでも実機でも再現が難しい)。
     * CWD 基点の絶対パスへ正規化してから使う。
     */
    private function normalizeDir(string $path): string
    {
        $real = realpath($path);
        if ($real !== false) {
            return $real;
        }
        $cwd = \getcwd();
        if ($cwd === false) {
            return $path;
        }
        if (str_starts_with($path, '/')) {
            return rtrim($path, '/');
        }

        return rtrim($cwd . '/' . ltrim($path, './'), '/');
    }

    /**
     * M84: docker-compose.yml の web 実行ディレクトリ。
     *
     * サブディレクトリ配置(vendor がアプリ配下にない)では composer ルート全体を
     * `/app` にマウントするため、実行ディレクトリを `/app/<composer ルート基準の
     * アプリ相対パス>` にする。ホストとコンテナで相対レイアウトを一致させることで
     * autoload の相対 PSR-4 パス(vendor 基準の `myapp/` 等)がそのまま成立する。
     */
    private function composeContainerAppDir(string $dir): string
    {
        $appRel = (string) ($this->composerAppRelPath($dir) ?? '');

        return '/app' . ($appRel === '' ? '' : '/' . $appRel);
    }

    private function composeWebVolumes(string $dir): string
    {
        $vendorPath = $this->vendorRequirePath($dir);
        if (str_starts_with($vendorPath, '..')) {
            // composer ルート(composer.json のある階層)を /app へ。段数は vendor パスの
            // `../` 接頭辞から算出(vendor ディレクトリ名は常に `vendor` 固定扱い)。
            $prefix = (string) substr($vendorPath, 0, -\strlen('vendor'));

            return "\n      - {$prefix}:/app";
        }

        return "\n      - .:/app";
    }

    /**
     * コンテナ内 CLI の oikaze バイナリパス。サブディレクトリ配置では
     * `../vendor/bin/oikaze`(ホストの `cd myapp` 後と同一の相対パス)。
     */
    private function composeVendorBin(string $dir): string
    {
        $vendorPath = $this->vendorRequirePath($dir);

        return str_starts_with($vendorPath, '..')
            ? $vendorPath . '/bin/oikaze'
            : 'vendor/bin/oikaze';
    }

    /** compose ヘッダの構成注記(両配置とも 1 行以上を出す)。 */
    private function composeLayoutNote(string $dir): string
    {
        if (!str_starts_with($this->vendorRequirePath($dir), '..')) {
            return '#   ※ アプリ == composer プロジェクトルートの構成です(vendor も /app 配下にあります)。';
        }
        $appRel = (string) ($this->composerAppRelPath($dir) ?? '');

        return '#   ※ composer プロジェクトのサブディレクトリに生成した構成です。\n'
            . '#     composer ルート全体(composer.json のある階層)を /app にマウントし、\n'
            . '#     実行ディレクトリを /app/' . $appRel . ' にしているため、composer autoload の\n'
            . '#     相対 PSR-4 パスがホストどおり成立します。';
    }

    /**
     * composer ルート基準のアプリ相対パス(composer.json が見つからない場合は
     * `../vendor` 仮定どおり親ディレクトリをルートとして basename を返す)。
     */
    private function composerAppRelPath(string $dir): ?string
    {
        $appRoot = $this->normalizeDir($dir);
        $composer = $this->findComposerJson($appRoot);
        if ($composer !== null) {
            $composerRoot = dirname($composer);
            $rel = ltrim(substr($appRoot, \strlen($composerRoot)), '/');

            return $rel === '' ? null : $rel;
        }
        // composer プロジェクト無し: ../vendor を既定とするため親がルート相当
        $parent = dirname($appRoot);

        return $parent === $appRoot ? null : basename($appRoot);
    }

    private function relativePath(string $fromDir, string $to): string
    {
        $fromParts = explode('/', ltrim($fromDir, '/'));
        $toParts = explode('/', ltrim($to, '/'));
        $common = 0;
        $max = min(count($fromParts), count($toParts));
        while ($common < $max && $fromParts[$common] === $toParts[$common]) {
            $common++;
        }
        return str_repeat('../', count($fromParts) - $common) . implode('/', array_slice($toParts, $common));
    }
    private function findComposerJson(string $searchDir): ?string
    {
        $current = $this->normalizeDir($searchDir);

        while (true) {
            $candidate = $current . '/composer.json';
            if (is_file($candidate)) {
                return $candidate;
            }
            $parent = dirname($current);
            if ($parent === $current) {
                return null;
            }
            $current = $parent;
        }
    }

    /**
     * ラッパ: app 上書きがある場合は app テンプレート、なければ既定。
     * home/layout など $params を使うテンプレートと既存メソッドの出力差異を吸収する。
     */
    /**
     * @param array<string, string> $placeholders
     */
    private function templateLoaderTemplate(string $generator, string $name, array $placeholders = []): string
    {
        return $this->loader->render($generator, $name, $placeholders);
    }

    private function report(GeneratedFile $file, bool $force): void
    {
        $written = $file->write($force);

        if ($written) {
            echo \Oikaze\Base\I18N::translate('generator', 'wrote', ['path' => $file->path]) . "\n";
        } else {
            echo \Oikaze\Base\I18N::translate('generator', 'skip', ['path' => $file->path]) . "\n";
        }
    }
}
