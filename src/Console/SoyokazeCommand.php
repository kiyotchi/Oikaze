<?php

declare(strict_types=1);

namespace Oikaze\Console;

use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\Connection;
use Oikaze\Base\Inflector;
use Oikaze\Soyokaze\ApiGenerator;
use Oikaze\Soyokaze\CrudGenerator;
use Oikaze\Soyokaze\GeneratedFile;
use Oikaze\Soyokaze\ModelGenerator;
use Oikaze\Soyokaze\ModuleGenerator;

/**
 * `soyokaze <generator>` — code generation subcommand.
 *
 *   soyokaze model --table=users --namespace=app\\models --out=app/models
 *   soyokaze crud  --model=app\\models\\User --out=app
 *   soyokaze api   --model=app\\models\\User --out=app --prefix=/api/v1
 *   soyokaze auth  --out=app (users/session migration + Auth scaffolding)
 *
 * M14 generator options:
 *   model: --i18n / --base-class=FQCN / --labels-from-comments=false / --no-relations
 *   crud:  --no-relations / --no-date-filter
 */
final class SoyokazeCommand extends Command
{
    public function name(): string
    {
        return 'soyokaze';
    }

    public function describe(): string
    {
        return 'Code generators (`soyokaze model|crud|api|auth|form|view|controller|module|migration|spa --table=/--model=/--id=...`)';
    }

    public function run(array $args = []): int
    {
        $generator = $this->positionals($args)[0] ?? null;

        if ($generator === null || !in_array($generator, ['model', 'crud', 'api', 'auth', 'form', 'view', 'controller', 'module', 'migration', 'spa', 'seed', 'job', 'middleware', 'command'], true)) {
            fwrite(\STDERR, \Oikaze\Base\I18N::translate('cli', 'soyokazeUsage') . "\n");

            return 2;
        }

        $force = $this->hasFlag($args, '--force', '-f');
        $needsDb = in_array($generator, ['model', 'crud', 'api', 'auth', 'form'], true);
        $connection = $needsDb ? $this->connectionFromArgs($args) : null;

        $out = $this->optValue($args, 'out', 'app') ?? 'app';
        $appNamespace = $this->optValue($args, 'namespace', $this->namespaceFromDir($out)) ?? $this->namespaceFromDir($out);

        try {
            $files = $this->generatorFiles($generator, $connection, $args, $out, $appNamespace);
        } catch (InvalidConfigException|\InvalidArgumentException $e) {
            if ($generator === 'module' || $generator === 'spa') {
                fwrite(\STDERR, $e->getMessage() . "\n");

                return 2;
            }
            throw $e;
        }

        foreach ($files as $file) {
            $this->report($file, $force);
        }

        if ($generator === 'api') {
            $prefix = $this->optValue($args, 'prefix', '/api/v1') ?? '/api/v1';
            echo "\n" . \Oikaze\Base\I18N::translate('cli', 'soyokazeUrlConfig', [
                'prefix' => $prefix,
                'namespace' => $appNamespace . '\\controllers\\api',
            ]) . "\n";
            echo "\n" . \Oikaze\Base\I18N::translate('cli', 'soyokazeApiSecurity') . "\n";
        }

        if ($generator === 'module') {
            $moduleId = $this->moduleIdFromArgs($args);
            $snippet = (new ModuleGenerator())->configSnippet($moduleId, ['namespace' => $appNamespace]);
            echo "\n" . \Oikaze\Base\I18N::translate('cli', 'soyokazeModuleConfig', ['snippet' => $snippet]) . "\n";
        }

        if ($generator === 'spa') {
            $snippet = (new \Oikaze\Soyokaze\SpaGenerator())->configSnippet([
                'namespace' => $appNamespace,
                'preset' => $this->optValue($args, 'preset', 'vanilla') ?? 'vanilla',
            ]);
            echo "\n" . \Oikaze\Base\I18N::translate('cli', 'soyokazeSpaConfig', ['snippet' => $snippet]) . "\n";
        }

        return 0;
    }

    /**
     * @param list<string> $args
     */
    private function moduleIdFromArgs(array $args): string
    {
        $id = $this->optValue($args, 'id');
        if ($id === null || $id === '') {
            $id = $this->positionals($args)[1] ?? '';
        }
        if ($id === '') {
            throw new \InvalidArgumentException('soyokaze module requires --id=admin (or admin/shop).');
        }

        return $id;
    }

    /**
     * @param list<string> $args
     * @return list<GeneratedFile>
     */
    private function generatorFiles(string $generator, ?Connection $connection, array $args, string $out, string $appNamespace): array
    {
        if ($generator === 'module') {
            $layoutRaw = $this->optValue($args, 'layout');
            $layout = $layoutRaw === null ? 'main' : ($layoutRaw === '' || $layoutRaw === 'null' ? null : $layoutRaw);

            return (new ModuleGenerator())->generate($this->moduleIdFromArgs($args), [
                'namespace' => $appNamespace,
                'out' => $out,
                'layout' => $layout,
            ]);
        }

        if (in_array($generator, ['seed', 'job', 'middleware', 'command'], true)) {
            $name = $this->optValue($args, 'name') ?? $this->positionals($args)[1] ?? '';
            $files4 = (new \Oikaze\Soyokaze\MakeGenerator())->generate($generator, [
                'name' => $name,
                'out' => $out,
                'namespace' => $appNamespace,
                'queue' => $this->optValue($args, 'queue', 'default') ?? 'default',
            ]);

            return $files4;
        }

        if ($generator === 'spa') {
            $preset = $this->optValue($args, 'preset', 'vanilla') ?? 'vanilla';
            if (!in_array($preset, ['vanilla', 'vite'], true)) {
                throw new \Oikaze\Base\InvalidConfigException(
                    "Invalid SPA preset \"$preset\" (use vanilla or vite).",
                );
            }
            $mountId = $this->optValue(args: $args, option: 'mount-id', default: 'oikaze-app') ?? 'oikaze-app';

            $files3 = [];
            foreach ((new \Oikaze\Soyokaze\SpaGenerator())->generate([
                'out' => $out,
                'namespace' => $appNamespace,
                'apiPrefix' => $this->optValue($args, 'api-prefix', '/api/v1') ?? '/api/v1',
                'preset' => $preset,
                'mountId' => $mountId,
            ]) as $spaFile) {
                $files3[] = $spaFile;
            }

            return $files3;
        }

        if (in_array($generator, ['seed', 'job', 'middleware', 'command'], true)) {
            $name = $this->optValue($args, 'name') ?? $this->positionals($args)[1] ?? '';
            $files4 = (new \Oikaze\Soyokaze\MakeGenerator())->generate($generator, [
                'name' => $name,
                'out' => $out,
                'namespace' => $appNamespace,
                'queue' => $this->optValue($args, 'queue', 'default') ?? 'default',
            ]);

            return $files4;
        }

        if ($generator === 'migration') {
            $name = $this->optValue($args, 'name') ?? $this->positionals($args)[1] ?? '';
            $dir = $this->optValue($args, 'migrations', 'migrations') ?? 'migrations';

            $file = (new \Oikaze\Soyokaze\MigrationGenerator($dir))->generate($name);

            return [$file];
        }

        if ($generator === 'view') {
            $controllerId = $this->optValue($args, 'controller', 'site') ?? 'site';
            $actionId = $this->optValue($args, 'action', 'index') ?? 'index';
            $viewsDirArg = $this->optValue($args, 'views', $out . '/views') ?? $out . '/views';

            $generatorView = new \Oikaze\Soyokaze\ViewGenerator($viewsDirArg);
            $files3 = [];
            foreach ($generatorView->generate($controllerId, $actionId) as $file) {
                $files3[] = $file;
            }

            return $files3;
        }

        if ($generator === 'controller') {
            $name = $this->positionals($args)[1] ?? '' ;
            $controllerName = $this->optValue($args, 'name', $name) ?? $name;
            $actionsRaw = $this->optValue($args, 'actions', '') ?? '';
            $actions = array_values(array_filter(
                array_map('trim', explode(',', trim((string) ($actionsRaw !== '' ? $actionsRaw : 'index')))),
                static fn (string $a): bool => $a !== '',
            ));
            $controllersDirArg = $this->optValue($args, 'controllers', $out . '/controllers') ?? $out . '/controllers';

            $generatorController = new \Oikaze\Soyokaze\ControllerGenerator(
                $controllersDirArg,
                $out . '/views',
                $appNamespace . '\\controllers',
            );

            $files4 = [];
            foreach ($generatorController->generate($controllerName, $actions) as $file) {
                $files4[] = $file;
            }

            return $files4;
        }

        if ($connection === null) {
            throw new \RuntimeException('Database configuration is required for generator "' . $generator . '".');
        }

        if ($generator === 'model') {
            $table = $this->optValue($args, 'table')
                ?? throw new \InvalidArgumentException('soyokaze model requires --table=');

            $generatorModel = new ModelGenerator(
                $connection,
                $this->optValue($args, 'model-namespace', $appNamespace . '\\models') ?? '',
                $out . '/models',
                i18n: $this->flagOption($args, 'i18n'),
                baseClass: $this->optValue($args, 'base-class', \Oikaze\Db\ActiveRecord::class) ?? \Oikaze\Db\ActiveRecord::class,
                labelsFromComments: $this->flagOption($args, 'labels-from-comments', true),
                withRelations: $this->flagOption($args, 'relations', true),
            );

            return [$generatorModel->generate($table)];
        }

        if ($generator === 'crud') {
            $model = $this->modelClass($args);

            $generatorCrud = new CrudGenerator(
                $connection,
                $out . '/controllers',
                $out . '/views',
                $appNamespace . '\\controllers',
                withGrid: !$this->hasFlag($args, '--basic'),
                withRelations: $this->flagOption($args, 'relations', true),
                dateFilter: $this->flagOption($args, 'date-filter', true),
                i18n: $this->flagOption($args, 'i18n'),
            );

            // M105: --controller=admin/items など(M96 相当)を generator へ渡す
            $controllerName = (string) ($this->optValue($args, 'controller') ?? '');

            return $generatorCrud->generate($model, $controllerName !== '' ? $controllerName : null);
        }

        if ($generator === 'api') {
            $model = $this->modelClass($args);
            $prefix = $this->optValue($args, 'prefix', '/api/v1') ?? '/api/v1';

            $generatorApi = new ApiGenerator(
                $connection,
                $out . '/controllers/api',
                $out . '/docs',
                $appNamespace . '\\controllers\\api',
                $prefix,
                allFields: $this->hasFlag($args, '--all-fields'),
                noAuth: $this->hasFlag($args, '--no-auth'),
            );

            return $generatorApi->generate($model);
        }

        if ($generator === 'form') {
            $model = $this->modelClass($args);

            $generatorForm = new \Oikaze\Soyokaze\FormGenerator(
                $connection,
                $out . '/models',
                $out . '/views',
                $appNamespace . '\\models',
                i18n: $this->flagOption($args, 'i18n'),
            );

            $files2 = [];
            foreach ($generatorForm->generate($model) as $file) {
                $files2[] = $file;
            }

            return $files2;
        }

        // 'auth'
        $authFiles = (new \Oikaze\Soyokaze\AuthGenerator(
            $out,
            $appNamespace . '\\models',
            withPasswordReset: $this->flagOption($args, 'with-password-reset'),
            withEmailVerification: $this->flagOption($args, 'with-email-verification'),
            withTwoFactor: $this->flagOption($args, 'with-two-factor'),
            i18n: $this->flagOption($args, 'i18n'),
        ))->generate();

        // 監査修正: 2FA は生成物+ミドルウェア配線が揃って初めて有効になるため
        // 配線漏れ(黙示的無効化)を CLI で明示する
        if ($this->flagOption($args, 'with-two-factor')) {
            echo "\n" . \Oikaze\Base\I18N::translate('cli', 'soyokazeTwoFactorNote') . "\n";
        }

        return $authFiles;
    }

    /**
     * @param list<string> $args
     */
    /**
     * @param list<string> $args
     * @return class-string<\Oikaze\Db\ActiveRecord>
     */
    private function modelClass(array $args): string
    {
        $out = (string) ($this->optValue($args, 'out', 'app') ?? 'app');
        $base = rtrim($out, '/\\');
        $cwdName = ucfirst(basename(((string) \getcwd()) ?: 'App'));
        $nsRoot = (string) ($this->optValue($args, 'namespace', null)
            ?? ($out === '.' ? $cwdName : ucfirst(basename($base))));
        $modelNs = (string) ($this->optValue($args, 'model-namespace', null) ?? ($nsRoot . '\\models'));

        $modelArg = $this->optValue($args, 'model');
        if (is_string($modelArg) && $modelArg !== '') {
            $candidate = str_contains($modelArg, '\\')
                ? ltrim($modelArg, '\\')
                : $modelNs . '\\' . $modelArg;
        } else {
            $table = (string) ($this->optValue($args, 'table') ?? '');
            if ($table === '') {
                throw new \InvalidArgumentException('--model=Class (or --table=) is required');
            }
            $candidate = $modelNs . '\\' . Inflector::modelClass($table);
        }
        $candidate = ltrim($candidate, '\\');

        if (!class_exists($candidate)) {
            // M105: dump-autoload 前でも model-namespace 慣用所在の実在ファイルを require
            $short = substr($candidate, (int) strrpos($candidate, '\\') + 1);
            foreach ([$base === '' ? './models/' . $short . '.php' : $base . '/models/' . $short . '.php'] as $file) {
                if (is_file($file)) {
                    require_once $file;
                }
            }
        }

        if (!is_subclass_of($candidate, \Oikaze\Db\ActiveRecord::class)) {
            throw new \InvalidArgumentException("Model class \"$candidate\" is not a loadable ActiveRecord. Run composer dump-autoload after generating.");
        }

        return $candidate;
    }

    /** 'app' -> 'App' (best effort PSR-4 guess) */
    private function namespaceFromDir(string $out): string
    {
        return ucfirst(basename($out));
    }

    /**
     * Boolean option accepting `--name`, `--no-name`, `--name=true|false|1|0`.
     *
     * @param list<string> $args
     */
    private function flagOption(array $args, string $name, bool $default = false): bool
    {
        if ($this->hasFlag($args, '--' . $name)) {
            return true;
        }
        if ($this->hasFlag($args, '--no-' . $name)) {
            return false;
        }
        $value = $this->optValue($args, $name);
        if ($value === null) {
            return $default;
        }
        $parsed = filter_var($value, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE);

        return $parsed ?? $default;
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
