<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\HttpException;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Soyokaze Web UI（Gii 相当）。classMap で 'soyokaze' → このコントローラを設定して使用する。
 *
 *   GET  /soyokaze                  生成器一覧
 *   GET  /soyokaze/form/{generator} 生成フォーム
 *   POST /soyokaze/preview/{generator} 生成プレビュー（write なし）
 *   POST /soyokaze/apply/{generator}  選択ファイルの適用（write）
 *
 * 有効化は OIKAZE_ENABLE_UI=true + OIKAZE_DEBUG=true（UiAccess middleware）。
 */
final class UiController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    private const GENERATORS = ['model', 'crud', 'api', 'auth', 'form', 'view', 'controller'];

    public function actionIndex(): ResponseInterface
    {
        $html = $this->app->view->renderFile(
            $this->tpl('index'),
            ['generators' => self::GENERATORS],
        );

        return $this->asText($html, 'text/html; charset=UTF-8');
    }

    /** GET /soyokaze/form/{generator} — オプション入力フォーム(監査修正: 404 になっていた) */
    public function actionForm(string $generator, ?ServerRequestInterface $request = null): ResponseInterface
    {
        if (!in_array($generator, self::GENERATORS, true)) {
            throw new HttpException(404, "Generator \"$generator\" not found.");
        }

        $fields = match ($generator) {
            'view' => [
                ['name' => 'controller', 'label' => 'Controller id (kebab-case)', 'value' => '', 'type' => 'text'],
                ['name' => 'action', 'label' => 'Action id (kebab-case)', 'value' => '', 'type' => 'text'],
                ['name' => 'out', 'label' => 'out directory', 'value' => "{$this->defaultOut()}", 'type' => 'text'],
            ],
            // M91: crud はモデルクラス名を明示指定できる(同じテーブルで複数モデル運用向け)。
            // 空欄なら table → 命名規約で解決。
            'crud' => [$this->tableField(), ...$this->modelField(), ...$this->controllerField(), ...$this->outField(), ['name' => 'i18n', 'label' => 'i18n labels', 'value' => '', 'type' => 'checkbox']],
            // M93: model 生成もクラス名を指定できる(空欄なら table から命名規約)。
            'model' => [$this->tableField(), ...$this->modelField(), ...$this->outField(), ['name' => 'i18n', 'label' => 'i18n labels', 'value' => '', 'type' => 'checkbox']],
            'controller' => [
                ['name' => 'name', 'label' => 'Controller name (kebab-case)', 'value' => '', 'type' => 'text'],
                ['name' => 'actions', 'label' => 'Actions (comma separated kebab-case)', 'value' => 'index, view', 'type' => 'textarea'],
                ...$this->outField(),
            ],
            default => [$this->tableField(), ...$this->outField(), ['name' => 'i18n', 'label' => 'i18n labels', 'value' => '', 'type' => 'checkbox']],
        };

        $html = $this->app->view->renderFile(
            $this->tpl('form'),
            [
                'generator' => $generator,
                'fields' => $fields,
                'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
            ],
        );

        return $this->asText($html, 'text/html; charset=UTF-8');
    }

    /**
     * M91: table フィールド(DB introspection・取得不可ならテキスト入力)。
     *
     * @return array<string, mixed>
     */
    private function tableField(): array
    {
        $tables = $this->dbTables();

        return $tables === []
            ? ['name' => 'table', 'label' => 'Table name', 'value' => '', 'type' => 'text']
            : ['name' => 'table', 'label' => 'Table name (from DB)', 'value' => '', 'type' => 'select', 'options' => $tables];
    }

    /**
     * M91: crud 用のモデルクラス指定フィールド(空欄なら命名規約で解決)。
     *
     * @return list<array<string, mixed>>
     */
    private function modelField(): array
    {
        return [['name' => 'model', 'label' => 'Model class (optional; e.g. Message)', 'value' => '', 'type' => 'text']];
    }

    /**
     * M95: crud のコントローラー名(=URL /<name>)指定フィールド。
     * 空欄ならテーブル名由来(posts → /posts)。
     *
     * @return list<array<string, mixed>>
     */
    private function controllerField(): array
    {
        return [['name' => 'controller', 'label' => 'Controller name / URL (optional; e.g. posts → /posts)', 'value' => '', 'type' => 'text']];
    }

    /**
     * M91: out フィールド(共通形)。
     *
     * @return list<array<string, mixed>>
     */
    private function outField(): array
    {
        return [['name' => 'out', 'label' => 'out directory', 'value' => $this->defaultOut(), 'type' => 'text']];
    }

    /**
     * M89/M98: 出力先ディレクトリの自動判定。雛形構成(controllerNamespace + viewPath)から
     * アプリルートを推定する。M98 より **CWD と同階層のときは `.` を返す**
     * (out は CWD 相対で解決されるため雛形名を返すと `myapp/myapp/...` と二重になっていた)。
     * 一致しない簡易環境(テスト・ビルド時)は従来どおり 'app' を返す。
     */
    private function defaultOut(): string
    {
        $appRoot = (string) dirname($this->app->viewPath);
        $candidate = basename($appRoot);
        if ($candidate !== '' && $this->namespaceRootMatches($candidate)) {
            return $this->relativeOut($appRoot);
        }

        return 'app';
    }

    /** controllerNamespace のルートが指定名(小文字比較)と一致するか。 */
    private function namespaceRootMatches(string $name): bool
    {
        $nsRoot = preg_replace('/\\\\?controllers$/i', '', $this->app->controllerNamespace) ?? $this->app->controllerNamespace;
        $nsBase = strtolower((string) (str_contains((string) $nsRoot, '\\')
            ? substr((string) $nsRoot, (int) strrpos((string) $nsRoot, '\\') + 1)
            : $nsRoot));

        return $name !== '' && strcasecmp($name, $nsBase) === 0;
    }

    /** CWD からアプリルートへの相対パス(同階層なら '.')。 */
    private function relativeOut(string $appRoot): string
    {
        $cwd = \getcwd();
        if ($cwd === $appRoot) {
            return '.';
        }
        if (is_string($cwd) && $cwd !== '' && str_starts_with($appRoot, $cwd . '/')) {
            return substr($appRoot, \strlen($cwd) + 1);
        }

        return basename($appRoot);
    }

        /**
     * M89: DB 上のテーブル一覧(Connection が配線されている場合のみ)。
     * 取得できない環境(RBAC のみ・例外)では空配列 = フォームは従来のテキスト入力。
     */
    /** @return list<string> sorted table names */
    private function dbTables(): array
    {
        try {
            if (!$this->app->container->hasDefinition(\Oikaze\Db\Connection::class)) {
                return [];
            }
            $connection = $this->app->container->get(\Oikaze\Db\Connection::class);
            $tables = $connection->getSchema()->getTableNames();
            // RBAC / migration 履歴などのフレームワーク管理テーブルは生成対象から除外(M91)
            $tables = array_values(array_filter(
                $tables,
                static fn (string $table): bool => !str_starts_with($table, 'auth_')
                    && !in_array($table, ['migration', 'queue_job', 'session'], true),
            ));
            sort($tables, SORT_NATURAL | SORT_FLAG_CASE);

            return $tables;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * M91: 生成フローの事前チェック失敗(テーブル不在・モデル未生成・テンプレート欠落等)
     * を、コマンドヒント付きの 400 に変換して 500 を防ぐ。
     */
    private function preflight(\Throwable $e): HttpException
    {
        if ($e instanceof HttpException) {
            return $e;
        }

        return new HttpException(400, $e->getMessage());
    }

    private function tpl(string $name, string $generator = ''): string
    {
        $file = TemplateLoader::default()->path('ui', $name);

        return $file; // render 経由は action 内
    }

    /** POST /soyokaze/preview/{generator} — write せずに生成ファイル一覧＋差分情報を返す */
    public function actionPreview(string $generator, ?ServerRequestInterface $request = null): ResponseInterface
    {
        $hub = $this->hub();
        $body = (array) ($request?->getParsedBody() ?? []);
        // both form styles are accepted: the UI form posts `args[key]` entries,
        // the JSON API posts a flat args map — merge top-level keys as fallback
        $args = array_merge(
            array_diff_key($body, ['args' => null, 'selected' => null, '_csrf' => null]),
            (array) ($body['args'] ?? []),
        );

        try {
            $files = $hub->dryRun($generator, $args);
        } catch (\Oikaze\Base\InvalidConfigException $e) {
            throw $this->preflight($e);
        }

        $entries = [];
        foreach (FileDiff::summarize($files) as $summary) {
            $path = (string) $summary['path'];
            $file = null;
            foreach ($files as $candidate) {
                if ($candidate->path === $path) {
                    $file = $candidate;
                    break;
                }
            }
            \assert($file instanceof GeneratedFile);
            $existing = $file->existsOnDisk() ? (string) file_get_contents($file->path) : '';
            $entries[] = [
                'path' => $file->path,
                'status' => $file->existsOnDisk() ? ($existing === $file->content ? 'unchanged' : 'overwrite') : 'new',
                'diff' => self::diffSummary($existing, $file->content),
                // M47: full unified diff for the preview UI (unchanged files get '')
                'hunks' => (string) ($summary['hunks'] ?? ''),
            ];
        }

        // accept: html → preview 画面、json → API 応答
        $accept = $request !== null ? $request->getHeaderLine('Accept') : '';

        if (str_contains($accept, 'text/html')) {
            $html = $this->app->view->renderFile(
                TemplateLoader::default()->path('ui', 'preview'),
                [
                    'generator' => $generator,
                    'entries' => $entries,
                    'args' => $args,
                    'csrf' => (string) ($request?->getAttribute('csrf_token') ?? ''),
                ],
            );

            return $this->asText($html, 'text/html; charset=UTF-8');
        }

        return $this->asJson([
            'generator' => $generator,
            'files' => $entries,
            '_meta' => [
                'note' => 'POST /soyokaze/apply/{generator}（同じ args + 選択 path 一覧）で適用します。適用後 composer dump-autoload を実行してください。',
            ],
        ]);
    }

    /** POST /soyokaze/apply/{generator} — 選択されたファイルのみ書き込み */
    public function actionApply(string $generator, ?ServerRequestInterface $request = null): ResponseInterface
    {
        $body = (array) ($request?->getParsedBody() ?? []);
        $args = (array) ($body['args'] ?? []);
        $selected = (array) ($body['selected'] ?? []);

        $hub = $this->hub();
        try {
            $files = $hub->dryRun($generator, $args);
        } catch (\Oikaze\Base\InvalidConfigException $e) {
            throw $this->preflight($e);
        }
        $written = $hub->apply($files, $selected, force: true);
        $writtenPaths = [];
        foreach ($files as $file) {
            if (in_array($file->path, $selected, true) || count($selected) === 0) {
                $writtenPaths[] = $file->path;
            }
        }

        // M92: HTML UI からは結果ページ(JSON API は従来どおり JSON)
        $accept = (string) ($request?->getHeaderLine('Accept') ?? '');
        if (str_contains($accept, 'text/html')) {
            $html = $this->app->view->renderFile(
                $this->tpl('applied'),
                [
                    'generator' => $generator,
                    'written' => $written,
                    'writtenPaths' => array_slice($writtenPaths, 0, 50),
                ],
            );

            return $this->asText($html, 'text/html; charset=UTF-8');
        }

        return $this->asJson([
            'written' => $written,
            '_meta' => [
                'note' => 'composer dump-autoload を実行してください。',
            ],
        ]);
    }

    private function hub(): GeneratorHub
    {
        /** @var GeneratorHub|null $hub */
        $hub = $this->app->container->has(GeneratorHub::class)
            ? $this->app->container->get(GeneratorHub::class)
            : null;
        if ($hub instanceof GeneratorHub && $hub->config === null) {
            $hub = null; // M99: 構成なし autowire・アプリ構成を下で渡す
        }

        if ($hub === null) {
            $db = $this->app->container->has(\Oikaze\Db\Connection::class)
                ? $this->app->container->get(\Oikaze\Db\Connection::class)
                : throw new HttpException(500, 'Soyokaze UI requires a Db Connection component.');

            // M98: アプリの controllerNamespace/viewPath から生成コンテキストを渡す
            // (out が '.' のときも namespace を正しく解決するため)。
            $nsRoot = preg_replace('/\\\\?controllers$/i', '', $this->app->controllerNamespace) ?? $this->app->controllerNamespace;
            $hub = new GeneratorHub($db, null, [
                'out' => $this->defaultOut(),
                'namespace' => $nsRoot,
                'model-namespace' => $nsRoot . '\\models',
                'controller-namespace' => $this->app->controllerNamespace,
            ]);
        }
        \assert($hub instanceof GeneratorHub);

        return $hub;
    }

    /**
     * diff -u 相当の概要（外部ライブラリ不使用）。
     * @return array{addedCount: int, changed: list<array{line: int, old: string, new: string}>}
     */
    public static function diffSummary(string $existing, string $new): array
    {
        $oldLines = explode("\n", $existing);
        $newLines = explode("\n", $new);

        return [
            'addedCount' => \count($newLines) - \count($oldLines),
            'changed' => $existing !== $new ? array_filter(array_map(
                static fn (int $i): ?array => ($oldLines[$i] ?? '') !== ($newLines[$i] ?? null)
                    ? ['line' => $i + 1, 'old' => $oldLines[$i] ?? '', 'new' => $newLines[$i] ?? ''] : null,
                range(0, max(\count($oldLines), \count($newLines)) - 1),
            )) : [],
        ];
    }
}
