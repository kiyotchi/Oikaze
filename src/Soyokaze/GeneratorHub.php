<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * Soyokaze UI 用のジェネレータ実行ハブ。
 *
 * - `tables()` — 接続先 DB のテーブル候補一覧
 * - `dryRun(generator, args)` — write せず GeneratedFile 一覧を返す（副作用なし）
 * - `apply(files, force)` — 選択されたファイルのみ書き込み
 */
final class GeneratorHub
{
    public function __construct(
        private readonly Connection $connection,
        ?TemplateLoader $loader = null,
        /** @var array<string, mixed>|null app-side generator config (namespaces/dirs) */
        public readonly ?array $config = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    private TemplateLoader $loader;

    /** @return list<string> テーブル名一覧（schema から） */
    public function tables(): array
    {
        return $this->connection->getSchema()->getTableNames();
    }

    /**
     * generator name + args → GeneratedFile の一覧（write は行わない）。
     *
     * @param string $generator 'model' | 'crud' | 'api' | 'auth' | 'form' | 'view' | 'controller'
     * @param array<string, mixed> $args CLI と同じオプション群（table/model/out 等）
     * @return list<GeneratedFile>
     */
    public function dryRun(string $generator, array $args = []): array
    {
        $outDir = $this->conf($args, 'out', 'app') ?? 'app';
        $appNamespace = $this->appNamespaceFromArgs($args); // M99: '.' 対応を共有
        $modelNs = $this->conf($args, 'model-namespace', $appNamespace . '\\models') ?? ($appNamespace . '\\models');
        $controllerNs = $this->conf($args, 'controller-namespace', $appNamespace . '\\controllers') ?? ($appNamespace . '\\controllers');
        $prefix = $this->conf($args, 'prefix', '/api/v1') ?? '/api/v1';

        return match ($generator) {
            'model' => [(new ModelGenerator(
                $this->connection,
                $modelNs,
                $outDir . '/models',
                $this->loader,
                i18n: $this->boolConf($args, 'i18n', false),
                baseClass: $this->conf($args, 'base-class', ActiveRecord::class) ?? ActiveRecord::class,
                labelsFromComments: $this->boolConf($args, 'labels-from-comments', true),
                withRelations: $this->boolConf($args, 'relations', true),
            ))->generate((string) $this->required($args, 'table'), is_scalar($args['model'] ?? null) ? (string) $args['model'] : null)],
            'crud' => (new CrudGenerator(
                $this->connection,
                $outDir . '/controllers',
                $outDir . '/views',
                $controllerNs,
                withGrid: !($args['basic'] ?? false),
                loader: $this->loader,
                withRelations: $this->boolConf($args, 'relations', true),
                dateFilter: $this->boolConf($args, 'date-filter', true),
                i18n: $this->boolConf($args, 'i18n', false),
            ))->generate(
                $this->resolveModel($args),
                // M95: コントローラー名(=URL 生成)を明示指定できる。空欄は従来どおり
                // テーブル名由来(例: /posts)
                is_scalar($args['controller'] ?? null) && ((string) $args['controller']) !== ''
                    ? (string) $args['controller']
                    : null,
            ),
            'api' => (new ApiGenerator(
                $this->connection,
                $outDir . '/controllers/api',
                $outDir . '/docs',
                $controllerNs . '\\api',
                $prefix,
                noAuth: $this->boolConf($args, 'no-auth', false),
                loader: $this->loader,
            ))->generate($this->resolveModel($args)),
            'form' => (new FormGenerator(
                $this->connection,
                $outDir . '/models',
                $outDir . '/views',
                $modelNs,
                $this->loader,
            ))->generate($this->resolveModel($args)),
            'view' => (new ViewGenerator($outDir . '/views', $this->loader))
                ->generate(
                    $this->conf($args, 'controller', 'site') ?? 'site',
                    $this->conf($args, 'action', 'index') ?? 'index',
                ),
            'controller' => (new ControllerGenerator(
                $outDir . '/controllers',
                $outDir . '/views',
                $controllerNs,
                $this->loader,
            ))->generate(
                $this->conf($args, 'name', 'app') ?? 'app',
                (array) ($args['actions'] ?? ['index']),
            ),
            default => throw new \Oikaze\Base\InvalidConfigException("Unknown generator \"$generator\"."),
        };
    }

    /**
     * dryRun の結果から選ばれたファイルだけ書き込む。
     *
     * @param list<GeneratedFile> $files
     * @param list<string> $selectedPaths
     */
    public function apply(array $files, array $selectedPaths = [], bool $force = false): int
    {
        $written = 0;
        foreach ($files as $file) {
            if ($selectedPaths !== [] && !in_array($file->path, $selectedPaths, true)) {
                continue;
            }
            if ($file->write($force)) {
                $written++;
            }
        }

        return $written;
    }

    /**
     * @param array<string, mixed> $args
     */
    private function conf(array $args, string $key, ?string $default = null): ?string
    {
        $value = $args[$key] ?? $this->config[$key] ?? null;
        if ($value === null) {
            return $default;
        }
        // 配列値（actions 等）は string コンテキストの conf では不可
        if (is_array($value)) {
            throw new \Oikaze\Base\InvalidConfigException("Option \"$key\" must be a string.");
        }

        $string = (string) $value;
        // 監査修正: out / namespace / prefix は生成物のパス・PHP ソースに直接
        // 展開されるため、ここで厳格に検証する(コード注入/パス逸脱の入口を塞ぐ)
        return match ($key) {
            'out' => $this->assertOut($string),
            'namespace', 'model-namespace', 'controller-namespace' => $this->assertNamespace($string, $key),
            'prefix' => $this->assertPrefix($string),
            default => $string,
        };
    }

    private function assertOut(string $out): string
    {
        // '.' と '..' セグメントだけは拒否(相対パス/絶対パスの両方を許容する)
        if (preg_match('#^([A-Za-z]:)?[A-Za-z0-9_./-]*$#', $out) !== 1
            || str_contains($out, '..')
            || str_contains($out, "\0")
            || $out === ''
        ) {
            throw new \Oikaze\Base\InvalidConfigException("Invalid \"out\" directory \"$out\" (a-z0-9_/.- only, no '..').");
        }

        return $out;
    }

    private function assertNamespace(string $namespace, string $key): string
    {
        $pattern = '/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/';
        if (preg_match($pattern, $namespace) !== 1) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Invalid \"$key\" namespace \"$namespace\" (must be a plain PHP namespace).",
            );
        }

        return $namespace;
    }

    private function assertPrefix(string $prefix): string
    {
        if (preg_match('#^/[A-Za-z0-9_/-]*$#', $prefix) !== 1 || str_contains($prefix, '..')) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Invalid API prefix \"$prefix\" (must start with '/', a-z0-9_/- only).",
            );
        }

        return $prefix;
    }

    /**
     * Boolean option from args/config. Accepts bool, 'true'/'false'/'1'/'0',
     * and the `no-{key}` form (e.g. `no-relations => true`).
     *
     * @param array<string, mixed> $args
     */
    private function boolConf(array $args, string $key, bool $default): bool
    {
        $value = $args[$key] ?? $this->config[$key] ?? null;
        if ($value === null) {
            $negated = $args['no-' . $key] ?? $this->config['no-' . $key] ?? null;
            if ($negated !== null) {
                $parsedNegated = filter_var($negated, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE);

                return $parsedNegated === true ? false : $default;
            }

            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value) || is_int($value)) {
            $parsed = filter_var($value, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE);

            return $parsed ?? $default;
        }

        throw new \Oikaze\Base\InvalidConfigException("Option \"$key\" must be a boolean.");
    }

    /**
     * @param array<string, mixed> $args
     */
    private function required(array $args, string $key): string
    {
        $value = $args[$key] ?? $this->config[$key] ?? null;
        if (!is_string($value) || $value === '') {
            throw new \Oikaze\Base\InvalidConfigException("\"$key\" is required.");
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $args
     * @return class-string<ActiveRecord>
     */
    /** M95: args から appNamespace を推定(out の basename → ucfirst・--namespace 優先)。 */
    /**
     * @param array<string, mixed> $args
     */
    /** @param array<string, mixed> $args */
    private function appNamespaceFromArgs(array $args): string
    {
        $explicit = $this->conf($args, 'namespace', null);
        if (is_string($explicit) && $explicit !== '') {
            return $explicit;
        }

        // M99: out='.'(CWD = アプリルート)は basename にできないため CWD の名前を使う
        $outDir = (string) ($this->conf($args, 'out', 'app') ?? 'app');
        $base = basename(rtrim($outDir, '/\\'));
        if ($outDir === '.' || $outDir === './' || $outDir === '' || $base === '.' || $base === '..') {
            $cwd = (string) \getcwd();

            return ucfirst(basename($cwd === '' ? 'App' : $cwd));
        }

        return ucfirst($base);
    }

    /** M95: model-namespace の標準解決(未指定は appNamespace/models)。 */
    /**
     * @param array<string, mixed> $args
     */
    private function modelNamespaceFromArgs(array $args): string
    {
        return $this->conf($args, 'model-namespace', null)
            ?? $this->appNamespaceFromArgs($args) . '\\models';
    }

    /**
     * @param array<string, mixed> $args
     * @return class-string<\Oikaze\Db\ActiveRecord>
     */
    private function resolveModel(array $args): string
    {
        $model = $args['model'] ?? null;

        if (is_string($model) && $model !== '') {
            // 短いクラス名(バックスラッシュ無し)は model-namespace 配下で解決(M91)
            if (!str_contains($model, '\\')) {
                $model = $this->modelNamespaceFromArgs($args) . '\\' . $model;
            }
            $model = ltrim($model, '\\');

            if (!class_exists($model)) {
                // M94: 生成直後で composer autoload に未反映でも、
                // モデルファイルがディスク上にあれば直接 require して続行
                $this->requireModelFile($model, $args);
            }
            if (class_exists($model)) {
                \assert(is_subclass_of($model, ActiveRecord::class));

                return $model;
            }

            throw new \Oikaze\Base\InvalidConfigException(
                "Model class \"$model\" is not loadable.\n"
                . '先にモデルを生成してください: soyokaze model --table=<テーブル> --out=<out> --namespace=<ns>'
                . "(作成後は composer dump-autoload。",
            );
        }

        // table → モデル命名規約で解決
        $table = $args['table'] ?? throw new \Oikaze\Base\InvalidConfigException('table or model is required.');
        $class = $this->modelNamespaceFromArgs($args) . '\\' . Inflector::modelClass((string) $table);

        if (!class_exists($class)) {
            $this->requireModelFile($class, $args);
        }
        if (!class_exists($class)) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Model class \"$class\" is not loadable.\n"
                . "先にモデルを生成してください: soyokaze model --table=$table --out=<out> --namespace=<ns>"
            );
        }
        \assert(is_subclass_of($class, ActiveRecord::class));

        return $class;
    }

    /**
     * M94: モデルクラスが autoload に未登録でも、model-namespace の慣用的な所在
     * (./models・<out>/models など)にファイルが在れば直接 require_once する
     * (生成直後に dump-autoload しなくても crud 等が続行できる)。
     */
    /** @param array<string, mixed> $args */
    private function requireModelFile(string $class, array $args): void
    {
        if (!str_contains($class, '\\')) {
            return;
        }
        $short = substr($class, (int) strrpos($class, '\\') + 1);
        $outDir = $this->conf($args, 'out', 'app') ?? 'app';
        $candidates = ['./models', rtrim((string) $outDir, '/') . '/models'];

        foreach ($candidates as $dir) {
            $file = $dir . '/' . $short . '.php';
            if (is_file($file)) {
                try {
                    require_once realpath($file);
                } catch (\Throwable) {
                    continue;
                }
                if (class_exists($class)) {
                    return;
                }
            }
        }
    }
}
