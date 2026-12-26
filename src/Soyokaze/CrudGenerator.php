<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\TableSchema;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\Relations;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * Generates a CRUD controller + views for an existing ActiveRecord model:
 * index (list), view, create (form/POST), delete (POST with bound id).
 */

final class CrudGenerator
{
    use GeneratedCode;

    private TemplateLoader $loader;

    public function __construct(
        private readonly Connection $connection,
        public string $controllersDir = 'app/controllers',
        public string $viewsDir = 'app/views',
        public string $controllerNamespace = 'app\\controllers',
        /** false = --basic（v1 出力: 固定 50 件一覧） */
        public bool $withGrid = true,
        ?TemplateLoader $loader = null,
        /** false = --no-relations（FK 列を通常カラムとして出力） */
        public bool $withRelations = true,
        /** false = --no-date-filter（GridView の date-range フィルタ／SearchModel の *_from/_to を出さない） */
        public bool $dateFilter = true,
        /** true = --i18n（生成ビューのラベル・ボタン類を t('app', 'crud.*') 経由にする） */
        public bool $i18n = false,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * M96: コントローラーの出力パス(サブディレクトリ対応)。
     * dirs は kebab('admin')— ファイルパス・namespace セグメントは Pascal に揃える。
     *
     * @param list<string> $dirs
     */
    public function controllersOutputPath(array $dirs): string
    {
        if ($dirs === []) {
            return $this->controllersDir;
        }

        return $this->controllersDir . '/' . implode('/', array_map(
            static fn (string $dir): string => Inflector::id2Pascal($dir),
            $dirs,
        ));
    }

    /**
     * M96: サブディレクトリ対応時のコントローラー namespace。
     *
     * @param list<string> $dirs
     */
    public function controllerNamespaceFor(array $dirs): string
    {
        if ($dirs === []) {
            return $this->controllerNamespace;
        }

        return $this->controllerNamespace . '\\' . implode('\\', array_map(
            static fn (string $dir): string => Inflector::id2Pascal($dir),
            $dirs,
        ));
    }

    /** PHP 式としての翻訳ラベル（Html::button 引数・配列値など）。 */
    private function labelExpr(string $key, string $literal): string
    {
        return $this->i18n
            ? "\\Oikaze\\Base\\I18N::translate('app', '" . $key . "')"
            : var_export($literal, true);
    }

    /** HTML 本文用の翻訳ラベル（PHP タグ付き）。 */
    private function labelHtml(string $key, string $literal): string
    {
        return $this->i18n
            ? "<?= \\Oikaze\\Base\\I18N::translate('app', '" . $key . "') ?>"
            : $literal;
    }

    /**
     * @param class-string<ActiveRecord> $modelClass
     * @return list<GeneratedFile>
     */
    public function generate(string $modelClass, ?string $controllerName = null): array
    {
        if (!class_exists($modelClass) || !is_subclass_of($modelClass, ActiveRecord::class)) {
            throw new \Oikaze\Base\InvalidConfigException("\"$modelClass\" must be a loadable " . ActiveRecord::class . ' subclass.');
        }

        $table = $modelClass::tableName();
        $schema = $this->connection->getSchema()->getTableSchema($table)
            ?? throw new \Oikaze\Base\NotFoundException("Table \"$table\" does not exist.");

        $singular = Inflector::modelClass($table);
        // M95/M97: コントローラー名・サブディレクトリ(=URL)を明示指定できる。
        // **入力はそのまま**(明示指定の plural 化はしない。'post' → PostController + '/post'、
        // 'admin/posts' → admin/ 配下 PostsController + '/admin/posts')。
        // 空欄ならテーブル名由来の従来挙動(plural 化)を維持。
        // $singular は SearchModel/ラベル用なので常にテーブル由来のままで据え置き。
        $controllerDirs = [];
        $controllerBase = null;
        if ($controllerName !== null && $controllerName !== '') {
            if (preg_match('/^(?:[a-z0-9_-]+\/)*[A-Za-z0-9_-]+$/', $controllerName) !== 1) {
                throw new \Oikaze\Base\InvalidConfigException(
                    "Controller name \"$controllerName\" is invalid (e.g. post / admin/posts).",
                );
            }
            $segments = array_values(array_filter(explode('/', str_replace('-', '/', $controllerName))));
            $controllerBase = (string) array_pop($segments);
            $controllerDirs = $segments; // kebab dir 名
        }
        if ($controllerBase !== null) {
            $controllerClass = Inflector::id2Pascal($controllerBase);
            $routeBase = ($controllerDirs === [] ? '' : implode('/', $controllerDirs) . '/')
                . Inflector::camel2id($controllerBase);
        } else {
            $controllerClass = Inflector::id2Pascal(Inflector::pluralize($singular));
            $routeBase = Inflector::camel2id(Inflector::pluralize($singular));
        }
        $routeConst = '/' . $routeBase;
        $pk = (string) ($schema->primaryKey[0] ?? 'id');
        $modelFq = '\\' . ltrim($modelClass, '\\');
        $title = $singular;

        $controller = $this->loader->render('crud', 'controller', [
            '%CONTROLLER_NS%' => $this->controllerNamespaceFor($controllerDirs),
            '%SINGULAR%' => var_export($singular, true),
            '%LBL_LIST%' => $this->labelExpr('crud.index', '一覧'),
            '%MODEL%' => $modelFq,
            '%PK%' => $pk,
            '%ROUTE%' => $routeConst,
            '%NOT_FOUND%' => $this->labelExpr('crud.notFound', $singular . ' not found.'),
            '%EAGER_LOAD%' => '',
        ]);
        $firstAttr = $schema->getColumnNames()[1] ?? $pk; // first non-pk column, best effort
        if ($schema->primaryKey !== [] && $firstAttr === $schema->primaryKey[0]) {
            foreach ($schema->getColumnNames() as $candidate) {
                if (!in_array($candidate, $schema->primaryKey, true)) {
                    $firstAttr = $candidate;
                    break;
                }
            }
        }

        $index = strtr(self::header() . <<<'VIEW'
/**
 * CRUD index for %MODEL%
 * @var list<%MODEL%> $items
 * @var string $route
 * @var string $csrf
 */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<section class="reveal relative crop crop-tl crop-br border border-[var(--ink)]/20 bg-[var(--card)] px-7 py-6 mb-6" style="--i:0">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="mono text-[11px] tracking-[0.25em] uppercase text-[var(--ink-soft)] mb-1.5"><?= Html::encode($route) ?>>&nbsp;list</p>
            <h1 class="display italic text-3xl leading-tight">%LBL_LIST%</h1>
        </div>
        <a href="<?= Html::encode(Url::to($route . '/create')) ?>"
           class="go mono text-[12px] tracking-widest px-5 py-2.5 bg-[var(--ink)] text-[var(--paper)] transition-colors hover:bg-[var(--ver)]">+&nbsp;CREATE</a>
    </div>
</section>

<?php if ($items === []): ?>
    <div class="crop crop-tl crop-br relative border border-dashed border-[var(--ink)]/30 bg-[var(--card)] p-12 text-center text-[var(--ink-soft)]">
        <p class="mono text-[11px] tracking-[0.25em] uppercase mb-2">Empty</p>
        <p class="text-sm">%LBL_EMPTY%</p>
    </div>
<?php else: ?>
    <ul class="space-y-3">
    <?php $row = 1; foreach ($items as $item): ?>
        <li class="reveal relative bg-[var(--card)] border border-[var(--ink)]/15 px-5 py-4 flex items-center justify-between gap-4 hover:shadow-[0_6px_20px_rgba(35,41,70,.08)] transition-shadow" style="--i:<?= $row ?>">
            <div class="flex items-baseline gap-3 min-w-0">
                <?= Html::a(str_pad((string) (int) $item?->%PK%, 2, '0', STR_PAD_LEFT), Url::to($route . '/view/' . (int) $item?->%PK%), ['class' => 'mono text-[12px] text-[var(--ver)] font-semibold hover:underline']) ?>
                <span class="text-sm text-[var(--ink)] truncate"><?= Html::encode($item?->%FIRST_ATTR% ?? '') ?></span>
            </div>
            <?= Html::beginForm(Url::to($route . '/delete'), 'post', ['csrfToken' => $csrf]) ?>
                <input type="hidden" name="id" value="<?= (int) $item?->%PK% ?>">
                <?= Html::button(%LBL_DELETE%, ['class' => 'mono text-[11px] text-red-600 hover:text-red-800 border border-red-200 px-2.5 py-1 hover:bg-red-50 transition-colors']) ?>
            <?= Html::endForm() ?>
        </li>
    <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
VIEW, [
            '%MODEL%' => $modelFq,
            '%PK%' => $pk,
            '%FIRST_ATTR%' => $firstAttr,
            '%LBL_LIST%' => $this->labelHtml('crud.index', '一覧'),
            '%LBL_CREATE%' => $this->labelExpr('crud.create', '新規作成'),
            '%LBL_EMPTY%' => $this->labelHtml('crud.empty', 'まだありません。'),
            '%LBL_DELETE%' => $this->labelExpr('crud.delete', '削除'),
        ]);

        $attrRows = $this->detailRows($schema, $modelClass);
        $view = strtr(self::header() . <<<'VIEW'
/**
 * Detail view for %MODEL%
 * @var %MODEL% $item
 * @var string $route
 */
use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-2xl">
    <section class="reveal relative crop crop-tl crop-br border border-[var(--ink)]/20 bg-[var(--card)] px-7 py-6 mb-6" style="--i:0">
        <p class="mono text-[11px] tracking-[0.25em] uppercase text-[var(--ink-soft)] mb-1.5"><?= Html::encode($route) ?>&nbsp;/&nbsp;detail</p>
        <h1 class="display italic text-3xl leading-tight">#<?= (int) $item?->%PK% ?></h1>
    </section>
    <dl class="reveal relative bg-[var(--card)] border border-[var(--ink)]/15 p-6 mb-6 space-y-3" style="--i:1">
%ROWS%
    </dl>
    <?= Html::a(%LBL_BACK%, Url::to($route), ['class' => 'mono text-[12px] tracking-wider text-[var(--ink-soft)] hover:text-[var(--ver)] transition-colors']) ?>
VIEW, [
            '%MODEL%' => $modelFq,
            '%PK%' => $pk,
            '%ROWS%' => $attrRows,
            '%LBL_BACK%' => $this->labelExpr('crud.backToList', '← 一覧へ'),
        ]);

        $inputs = $this->formInputs($schema, $pk);
        $create = strtr(self::header() . <<<'VIEW'
/**
 * Create form for %MODEL%
 * @var %MODEL% $item
 * @var string $route
 * @var string $csrf
 */

use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-xl">
    <section class="reveal relative crop crop-tl crop-br border border-[var(--ink)]/20 bg-[var(--card)] px-7 py-6 mb-6" style="--i:0">
        <p class="mono text-[11px] tracking-[0.25em] uppercase text-[var(--ink-soft)] mb-1.5"><?= Html::encode($route) ?>&nbsp;/&nbsp;new</p>
        <h1 class="display italic text-3xl leading-tight">%LBL_CREATE%</h1>
    </section>

    <?php $form = \Oikaze\View\ActiveForm::begin(Url::to($route . '/create'), ['csrf' => $csrf, 'class' => 'bg-white rounded-xl border border-slate-200 p-6 space-y-5']); ?>
%INPUTS%
        <div>
            <?= Html::submitButton(%LBL_SAVE%, ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
        </div>
    <?= \Oikaze\View\ActiveForm::end() ?>
</div>
VIEW, [
            '%MODEL%' => $modelFq,
            '%INPUTS%' => $inputs,
            '%LBL_CREATE%' => $this->labelHtml('crud.create', '新規作成'),
            '%LBL_SAVE%' => $this->labelExpr('crud.save', '保存'),
        ]);

        if (!$this->withGrid) {
            // basic controllers use the dedicated controller-basic template — the
            // grid template's search/sort placeholders are not substituted here
            [$basicSortable, $columnsBlock, $basicSort, $basicEager] = $this->gridMetadata($schema, $pk, $modelClass);
            $basicController = $this->loader->render('crud', 'controller-basic', [
                '%CONTROLLER_NS%' => $this->controllerNamespaceFor($controllerDirs),
                '%CONTROLLER_CLASS%' => $controllerClass,
                '%MODEL%' => $modelFq,
                '%PK%' => $pk,
                '%ROUTE%' => $routeConst,
                '%NOT_FOUND%' => $this->labelExpr('crud.notFound', $singular . ' not found.'),
                '%COLUMNS%' => $columnsBlock,
            ]);

            return [
                new GeneratedFile($this->controllersOutputPath($controllerDirs) . '/' . $controllerClass . 'Controller.php', $basicController),
                new GeneratedFile($this->viewsDir . '/' . $routeBase . '/index.php', $index),
                new GeneratedFile($this->viewsDir . '/' . $routeBase . '/view.php', $view),
                new GeneratedFile($this->viewsDir . '/' . $routeBase . '/create.php', $create),
            ];
        }

        // ---- v2 (GridView + SearchModel + edit): document/17-crud-gridview.md ----
        [$gridController, $gridIndex] = $this->gridParts($schema, $modelClass, $singular, $controllerClass, $pk, $modelFq, $routeBase, $routeConst, $controllerDirs);
        $searchModelFile = $this->searchModel($schema, $modelClass, $singular);
        $edit = strtr(self::header() . <<<'VIEW'
/**
 * Edit form for %MODEL%
 * @var %MODEL% $item
 * @var string $route
 * @var string $csrf
 */

use Oikaze\Helpers\Html;
use Oikaze\Helpers\Url;

?>
<div class="max-w-xl mx-auto">
    <h1 class="text-xl font-bold mb-6">%LBL_EDIT% #<?= (int) $item?->%PK% ?></h1>

    <?php $form = \Oikaze\View\ActiveForm::begin(Url::to($route . '/edit/' . (int) $item?->%PK%), ['csrf' => $csrf, 'class' => 'bg-white rounded-xl border border-slate-200 p-6 space-y-5']); ?>
%INPUTS%
        <div>
            <?= Html::submitButton(%LBL_SAVE%, ['class' => 'rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500']) ?>
        </div>
    <?= \Oikaze\View\ActiveForm::end() ?>
</div>
VIEW, [
            '%MODEL%' => $modelFq,
            '%PK%' => $pk,
            '%INPUTS%' => $inputs,
            '%LBL_EDIT%' => $this->labelHtml('crud.edit', '編集'),
            '%LBL_SAVE%' => $this->labelExpr('crud.save', '保存'),
        ]);

        return [
            new GeneratedFile($this->controllersOutputPath($controllerDirs) . '/' . $controllerClass . 'Controller.php', $gridController),
            new GeneratedFile($this->viewsDir . '/' . $routeBase . '/index.php', $gridIndex),
            new GeneratedFile($this->viewsDir . '/' . $routeBase . '/view.php', $view),
            new GeneratedFile($this->viewsDir . '/' . $routeBase . '/create.php', $create),
            new GeneratedFile($this->viewsDir . '/' . $routeBase . '/edit.php', $edit),
            $searchModelFile,
        ];
    }

    private function detailRows(TableSchema $schema, string $modelClass): string
    {
        $lines = [];
        foreach ($schema->columns as $column) {
            $label = htmlspecialchars(self::label($column), \ENT_QUOTES, 'UTF-8');
            $name = $column->name;

            // FK 列 → 親モデルの label へのリンク（親モデルが既にある場合のみ）
            if ($this->withRelations) {
                foreach (Relations::foreignKeyPairs($schema) as $pair) {
                    if ($pair[0] !== $name) {
                        continue;
                    }
                    $relatedClass = Relations::findRelatedModelClass($this->connection, $pair[1]);
                    if ($relatedClass === null) {
                        continue;
                    }
                    $relatedMethod = lcfirst(Inflector::modelClass($pair[1]));
                    $relatedLabel = Relations::labelAttribute($this->connection, $pair[1]);
                    $relatedRoute = Relations::routeForTable($pair[1]);
                    $lines[] = '        <div class="py-2 border-b border-slate-100 last:border-0">'
                        . '<dt class="text-xs text-slate-400">' . $label . '</dt>'
                        . '<dd class="text-sm text-slate-800"><?php $related = $item?->' . $relatedMethod . ' ?? null; '
                        . 'echo $related !== null ? Html::a(Html::encode((string) $related->getAttributeValue(\'' . $relatedLabel . '\')), '
                        . '\'/' . $relatedRoute . '/view/\' . (int) $related->getAttributeValue(\'id\')) : Html::encode((string) $item?->' . $name . ') ?></dd></div>';

                    continue 2;
                }
            }

            $lines[] = "        <div class=\"py-2 border-b border-slate-100 last:border-0\">"
                . "<dt class=\"text-xs text-slate-400\">{$label}</dt>"
                . "<dd class=\"text-sm text-slate-800\"><?= Html::encode((string) \$item?->{$name}) ?></dd></div>";
        }

        return implode("\n", $lines);
    }

    private function formInputs(TableSchema $schema, string $pk): string
    {
        $lines = [];
        foreach ($schema->columns as $column) {
            $name = $column->name;
            if ($name === $pk || in_array($name, ['created_at', 'updated_at', 'deleted_at', 'password_hash', 'auth_key'], true)) {
                continue;
            }

            $lower = strtolower($name);
            if (str_contains($lower, 'email')) {
                $method = "textInput(['type' => 'email'])";
            } elseif ($column->phpType === 'boolean') {
                $method = 'checkbox()';
            } elseif (str_contains(strtolower($column->dbType), 'text')) {
                $method = 'textarea()';
            } elseif ($column->phpType === 'integer') {
                $method = "textInput(['type' => 'number'])";
            } else {
                $method = 'textInput()';
            }

            $lines[] = "        <?= \$form->field(\$item, '{$name}')->{$method} ?>";
        }

        return implode("\n", $lines);
    }

    private static function label(\Oikaze\Db\ColumnSchema $column): string
    {
        $comment = $column->comment;

        return is_string($comment) && $comment !== '' ? $comment : $column->name;
    }

    // ---- v2 (GridView + SearchModel + edit): document/17-crud-gridview.md ----

    /**
     * @param list<string> $controllerDirs
     * @return list{string, string} [controller source, index view source]
     */
    private function gridParts(
        TableSchema $schema,
        string $modelClass,
        string $singular,
        string $controllerClass,
        string $pk,
        string $modelFq,
        string $routeBase,
        string $routeConst,
        /** @var list<string> */
        array $controllerDirs,
    ): array {
        [$sortable, $columnsBlock, $defaultSort, $eagerRelations] = $this->gridMetadata($schema, $pk, $modelClass);
        $searchClass = $singular . 'Search';
        $searchFull = '\\' . ltrim($this->searchModelNamespace($modelClass), '\\') . '\\' . $searchClass;

$controller = $this->loader->render('crud', 'controller', [
            '%CONTROLLER_NS%' => $this->controllerNamespaceFor($controllerDirs),
            '%CONTROLLER_CLASS%' => $controllerClass,
            '%MODEL%' => $modelFq,
            '%PK%' => $pk,
            '%ROUTE%' => $routeConst,
            '%SINGULAR%' => var_export($singular, true),
            '%LBL_LIST%' => $this->labelExpr('crud.list', '一覧'),
            '%SEARCH_CLASS_FULL%' => $searchFull,
            '%SORTABLE%' => var_export($sortable, true),
            '%DEFAULT_SORT%' => var_export($defaultSort, true),
            '%COLUMNS%' => $columnsBlock,
            '%NOT_FOUND%' => $this->labelExpr('crud.notFound', $singular . ' not found.'),
            '%EAGER_LOAD%' => $eagerRelations === [] ? '' : "\n            ->with(["
                . implode(', ', array_map(static fn (string $relation): string => var_export($relation, true), $eagerRelations))
                . '])',
        ]);

$index = $this->loader->render('crud', 'index', [
            '%MODEL%' => $modelFq,
            '%LBL_LIST%' => $this->labelHtml('crud.index', '一覧'),
            '%LBL_CREATE%' => $this->labelExpr('crud.create', '新規作成'),
        ]);

        return [$controller, $index];
    }

    /** @return list{list<string>, string, string, list<string>} [sortable whitelist, columns() block, default sort, eager relations] */
    private function gridMetadata(TableSchema $schema, string $pk, string $modelClass): array
    {
        $hidden = ['password_hash', 'auth_key', 'remember_token', 'rememberToken'];
        $sortable = [$pk];
        $lines = [];
        $eagerRelations = [];

        foreach ($schema->columns as $column) {
            $name = $column->name;
            if ($name === $pk || in_array($name, $hidden, true)) {
                continue;
            }

            $dbType = strtolower($column->dbType);
            $isDate = str_contains($dbType, 'datetime') || str_contains($dbType, 'timestamp')
                || preg_match('/\bdate\b/', $dbType) === 1;
            $isText = str_contains($dbType, 'text') && !$isDate;

            if (!$isText) {
                $sortable[] = $name;
            }

            // FK 列 → relation column（親モデルが既に存在する場合のみ）
            $fkPair = null;
            if ($this->withRelations) {
                foreach (Relations::foreignKeyPairs($schema) as $pair) {
                    if ($pair[0] === $name) {
                        $fkPair = $pair;
                        break;
                    }
                }
            }
            if ($fkPair !== null) {
                $relationMethod = lcfirst(Inflector::modelClass($fkPair[1]));
                $relatedClass = Relations::findRelatedModelClass($this->connection, $fkPair[1]);
                if ($relatedClass !== null) {
                    $labelAttribute = Relations::labelAttribute($this->connection, $fkPair[1]);
                    // M71: リレーション列はドットパス('category.name')で表示 Yii2 流
                    $lines[] = sprintf(
                        "        ['attribute' => '%s', 'value' => '%s.%s', 'filter' => 'select', 'filterItems' => \%s::dropdown()],",
                        $name,
                        $relationMethod,
                        $labelAttribute,
                        ltrim($relatedClass, '\\'),
                    );
                    $eagerRelations[$relationMethod] = $relationMethod;

                    continue;
                }
            }

            if ($column->enumValues !== null && $column->enumValues !== []) {
                $lines[] = "        ['attribute' => '{$name}', 'filter' => 'select', 'filterItems' => "
                    . var_export($column->enumValues, true) . "],";

                continue;
            }

            if ($column->phpType === 'boolean') {
                $lines[] = "        ['attribute' => '{$name}', 'format' => 'boolean', 'filter' => 'select', "
                    . "'filterItems' => ['1' => " . $this->labelExpr('crud.yes', 'はい')
                    . ", '0' => " . $this->labelExpr('crud.no', 'いいえ') . "]],";

                continue;
            }

            $suffix = [];
            if ($isDate) {
                if ($this->dateFilter) {
                    $suffix[] = "'filter' => 'date-range'";
                }
            } elseif ($column->phpType === 'integer' || $column->phpType === 'float') {
                $suffix[] = "'filter' => 'number'";
            }
            if ($isDate) {
                $suffix[] = "'format' => 'datetime'";
            }
            $suffixStr = $suffix === [] ? '' : ', ' . implode(', ', $suffix);
            $lines[] = "        ['attribute' => '{$name}'" . $suffixStr . "],";
        }

        $lines[] = "        ['class' => 'actions'],";

        return [$sortable, "\n" . implode("\n", $lines) . "\n", '-' . $pk, array_values($eagerRelations)];
    }

    private function searchModelNamespace(string $modelClass): string
    {
        \assert($modelClass !== '' && class_exists($modelClass));
        $reflection = new \ReflectionClass($modelClass);
        if (!is_string($reflection->getFileName())) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Cannot locate the file of \"$modelClass\" (needed to place the SearchModel).",
            );
        }

        return $reflection->getNamespaceName();
    }

    private function searchModel(TableSchema $schema, string $modelClass, string $singular): GeneratedFile
    {
        \assert($modelClass !== '' && class_exists($modelClass));
        $reflection = new \ReflectionClass($modelClass);
        $file = $reflection->getFileName();
        \assert(is_string($file));
        $modelDir = dirname($file);
        $modelNs = $reflection->getNamespaceName();

        $searchable = [];
        $range = [];

        foreach ($schema->columns as $column) {
            if (in_array($column->name, ['password_hash', 'auth_key'], true)) {
                continue;
            }
            $searchable[] = "'" . $column->name . "'";

            $dbType = strtolower($column->dbType);
            $isDate = str_contains($dbType, 'datetime') || str_contains($dbType, 'timestamp')
                || preg_match('/\bdate\b/', $dbType) === 1;
            if ($isDate && $this->dateFilter) {
                $range[] = '    public ?string $' . $column->name . '_from = null;';
                $range[] = '    public ?string $' . $column->name . '_to = null;';
                $searchable[] = "'" . $column->name . "_from'";
                $searchable[] = "'" . $column->name . "_to'";
            }
        }

        $template = <<<'PHP'
<?php
// @generated Oikaze — safe to regenerate
// SearchModel for %MODEL_FQ% — 検索条件の追加・変更はここを編集する（拡張ポイント）。
declare(strict_types=1);

namespace %NS%;


final class %SEARCH_CLASS% extends \%MODEL_USE%
{
%RANGE_PROPS%
    public function rules(): array
    {
        return [
            [[%ATTR_LIST%], 'safe'],
        ];
    }

    /**
     * 空文字は「条件なし」として読み込まない。ActiveRecord::setAttribute は列の
     * phpType に合わせてキャストするため、数値列へ '' を読まされると 0 になり、
     * 「--(全件)」を選択したのに 0 条件(=真偽選択肢の いいえ 等)が適用されてしまう。
     * ModelSearchFilter は ''/null をスキップするので、読み込み段階で空を捨てる。
     */
    public function setAttribute(string $attribute, mixed $value): void
    {
        if (\is_string($value) && trim($value) === '') {
            return;
        }

        parent::setAttribute($attribute, $value);
    }

    /**
     * @param array<string, mixed> $params raw query params (flat or ['%SEARCH_CLASS%' => [...]])
     */
    public function search(array $params = []): \Oikaze\Db\ActiveQuery
    {
        $short = substr(static::class, (int) strrpos(static::class, '\\') + 1);
        $data = (isset($params[$short]) && is_array($params[$short])) ? $params[$short] : $params;
        $this->load($data);

        $query = static::find();

        return (new \Oikaze\Data\ModelSearchFilter())->apply($query, $this);
    }
}
PHP;

        $content = strtr($template, [
            '%MODEL_FQ%' => '\\' . ltrim($modelClass, '\\'),
            '%NS%' => $modelNs,
            '%MODEL_USE%' => ltrim($modelClass, '\\'),
            '%SEARCH_CLASS%' => $singular . 'Search',
            '%RANGE_PROPS%' => $range === [] ? '' : implode("\n", $range) . "\n",
            '%ATTR_LIST%' => implode(', ', $searchable),
        ]);

        return new GeneratedFile($modelDir . '/' . $singular . 'Search.php', $content);
    }
}
