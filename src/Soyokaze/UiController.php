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

    /** GET /soyokaze/form/{generator} — オプション入力フォーム */
    public function actionForm(string $generator): ResponseInterface
    {
        throw new HttpException(404, "Generator " . $generator . " not found.");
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
        $args = (array) ($request?->getParsedBody() ?? []);

        $files = $hub->dryRun($generator, $args);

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
                ['generator' => $generator, 'entries' => $entries, 'args' => $args],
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
        $files = $hub->dryRun($generator, $args);
        $written = $hub->apply($files, $selected, force: true);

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

        if ($hub === null) {
            $db = $this->app->container->has(\Oikaze\Db\Connection::class)
                ? $this->app->container->get(\Oikaze\Db\Connection::class)
                : throw new HttpException(500, 'Soyokaze UI requires a Db Connection component.');

            $hub = new GeneratorHub($db);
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
