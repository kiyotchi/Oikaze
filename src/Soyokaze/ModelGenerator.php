<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\TableSchema;

/**
 * Generates an ActiveRecord model class from a database table, including
 * rules() derived from the schema.
 *
 * M14 options:
 * - $i18n: emit attributeLabels() through \Oikaze\Base\t('app', ...)
 * - $baseClass: parent class (default Oikaze\Db\ActiveRecord; short names resolve to the model namespace)
 * - $labelsFromComments: use column comments as labels (false = column name)
 * - $withRelations: generate FK-based relation methods
 */
final class ModelGenerator
{
    use GeneratedCode;

    private TemplateLoader $loader;

    public function __construct(
        private readonly Connection $connection,
        public string $modelNamespace = 'app\\models',
        public string $outputDir = 'app/models',
        ?TemplateLoader $loader = null,
        public bool $i18n = false,
        public string $baseClass = ActiveRecord::class,
        public bool $labelsFromComments = true,
        public bool $withRelations = true,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * @param string $table table name
     */
    /**
     * @param string|null $classOverride M93: 命名規約ではなく任意のクラス名を指定
     *        (同じテーブルで複数モデルの運用向け。短いクラス名のみ・PHP 識別子)。
     */
    public function generate(string $table, ?string $classOverride = null): GeneratedFile
    {
        $schema = $this->connection->getSchema()->getTableSchema($table)
            ?? throw new \Oikaze\Base\NotFoundException("Table \"$table\" does not exist.");

        $class = self::resolveClassName($table, $classOverride);
        [$baseFqcn, $baseShort] = $this->baseClassInfo();
        $content = $this->loader->render('model', 'model', [
            '%MODEL_NAMESPACE%' => $this->modelNamespace,
            '%CLASS%' => $class,
            '%TABLE%' => $table,
            '%BASE_CLASS_FQCN%' => $baseFqcn,
            '%BASE_CLASS_SHORT%' => $baseShort,
            '%RULES%' => $this->rulesCode($schema),
            '%LABELS%' => $this->labelsCode($schema),
            '%RELATIONS%' => $this->withRelations ? $this->relationsCode($table) : '',
        ]);

        return new GeneratedFile(
            rtrim($this->outputDir, '/') . '/' . $class . '.php',
            $content,
        );
    }

    public static function className(string $table): string
    {
        return Inflector::modelClass($table);
    }

    /**
     * M93: クラス名の解決。classOverride は短い PHP 識別子のみ
     * (namespace はモデル生成の model-namespace に従う)。
     */
    public static function resolveClassName(string $table, ?string $classOverride): string
    {
        if ($classOverride === null || $classOverride === '') {
            return self::className($table);
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $classOverride) !== 1) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Model class name \"$classOverride\" is invalid.\n"
                . '短いクラス名(PHP 識別子)を指定してください。namespace は model-namespace に従います',
            );
        }

        return $classOverride;
    }

    /** Columns generated code must never expose as safe/visible output. */
    public const SENSITIVE_COLUMNS = [
        'password_hash', 'password', 'auth_key', 'remember_token',
        'two_factor_secret', 'token_hash', 'api_key', 'secret',
    ];

    private function rulesCode(TableSchema $schema): string
    {
        $required = [];
        $rules = [];

        foreach ($schema->columns as $column) {
            if ($column->isPrimaryKey() || $column->isAutoIncrement) {
                continue;
            }
            // security-sensitive columns stay out of validation rules entirely:
            // anything in rules() becomes safeAttributes() = mass-assignable,
            // which would let a client POST a password_hash they chose
            if (in_array(strtolower($column->name), self::SENSITIVE_COLUMNS, true)) {
                continue;
            }

            $name = $column->name;
            $lower = strtolower($name);
            $type = $column->phpType;
            // 監査修正: 列名は var_export 済みの文字列リテラルとして補間する
            // (単一引用符を含む列名で生成 PHP が壊れる/注入できるのを防ぐ)
            $col = var_export($name, true);
            $requiredName = var_export($name, true);

            if (str_contains($lower, 'email')) {
                $rules[] = "[ {$col}, 'email' ],";
            } elseif ($type === 'boolean') {
                $rules[] = "[ {$col}, 'boolean' ],";
            } elseif ($type === 'integer') {
                $rules[] = "[ {$col}, 'integer' ],";
            } elseif ($type === 'float') {
                $rules[] = "[ {$col}, 'number' ],";
            } elseif (in_array($lower, ['created_at', 'updated_at', 'deleted_at'], true)) {
                $rules[] = "[ {$col}, 'safe' ],";
            } else {
                $length = preg_match('/(\d+)/', $column->dbType, $matches) === 1
                    ? (int) $matches[1]
                    : null;
                $rules[] = $length !== null
                    ? "[ {$col}, 'string', 'max' => {$length} ],"
                    : "[ {$col}, 'string' ],";
            }

            if (!$column->isNullable && ($column->defaultValue === null || $column->defaultValue === '')) {
                $required[] = $requiredName;
            }
        }

        $lines = [];
        if ($required !== []) {
            // $required 各要素は var_export 済みリテラル(監査修正)
            $lines[] = '        [[' . implode(', ', $required) . "], 'required'],";
        }
        foreach ($rules as $rule) {
            $lines[] = '        ' . $rule;
        }

        return "    public function rules(): array\n    {\n        return [\n"
            . implode("\n", $lines) . "\n"
            . "        ];\n"
            . "    }";
    }

    /**
     * Builds attributeLabels() source. Public so the label policy
     * (comments / i18n) can be unit-tested without a MySQL schema.
     */
    public function labelsCode(TableSchema $schema): string
    {
        $lines = [];
        foreach (array_keys($schema->columns) as $name) {
            $comment = $schema->getColumn($name)?->comment;
            $useComment = $this->labelsFromComments && is_string($comment) && $comment !== '';
            $label = $useComment ? $comment : $name;
            if ($this->i18n) {
                $value = "\\Oikaze\\Base\\t('app', " . var_export($label, true) . ')';
            } else {
                $value = var_export($label, true);
            }
            $lines[] = '            ' . var_export($name, true) . " => {$value},";
        }

        return "    public function attributeLabels(): array\n    {\n        return [\n"
            . implode("\n", $lines) . "\n"
            . "        ];\n"
            . "    }";
    }

    /**
     * Resolves `$baseClass` into [fully-qualified name without leading "\", short name].
     * A short name (no backslash) is placed in the model namespace.
     *
     * @return array{0: string, 1: string}
     */
    private function baseClassInfo(): array
    {
        $base = ltrim(trim($this->baseClass), '\\');
        if ($base === '' || $base === 'ActiveRecord' || $base === ActiveRecord::class) {
            return [ActiveRecord::class, 'ActiveRecord'];
        }

        if (!str_contains($base, '\\')) {
            $base = trim($this->modelNamespace, '\\') . '\\' . $base;
        }

        $pattern = '/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/';
        if (preg_match($pattern, $base) !== 1) {
            throw new \InvalidArgumentException("Invalid --base-class value: \"{$this->baseClass}\".");
        }

        $pos = strrpos($base, '\\');
        $short = $pos === false ? $base : substr($base, $pos + 1);

        return [$base, $short];
    }

    /**
     * Fills defaults (e.g. when a model requires created_at at save time).
     *
     * @return string extra beforeSave() code fragment, '' when none
     */
    public function timestampsCode(TableSchema $schema): string
    {
        foreach ($schema->columns as $column) {
            if (strtolower($column->name) === 'created_at') {
                return <<<'PHP'
    protected function beforeSave(bool $insert): bool
    {
        if (in_array('created_at', $this->safeAttributes(), true) && (bool) $this->getAttributeValue('created_at') === false) {
            $this->setAttribute('created_at', date('Y-m-d H:i:s'));
        }

        return true;
    }
PHP;
            }
        }

        return '';
    }

    /**
     * FK から relation メソッドを生成（M10）。
     * 生成済み/手書きの同名メソッドが既存出力にあれば SKIP（衝突保護）。
     */
    private function relationsCode(string $table): string
    {
        $schema = $this->connection->getSchema()->getTableSchema($table);
        if ($schema === null) {
            return '';
        }

        $existingPath = rtrim($this->outputDir, '/') . '/' . self::className($table) . '.php';
        $existing = is_file($existingPath) ? (string) file_get_contents($existingPath) : '';

        $blocks = [];
        $skipped = [];

        // belongsTo（このテーブルの FK → 親モデル）
        foreach (Relations::foreignKeyPairs($schema) as [$column, $referencedTable]) {
            $related = Relations::findRelatedModelClass($this->connection, $referencedTable, $this->modelNamespace, $this->outputDir);
            if ($related === null) {
                $skipped[] = sprintf('belongs to "%s" (no model yet)', $referencedTable);
                continue;
            }

            $method = $this->freeMethodName(
                Relations::belongsToMethod($column, $referencedTable),
                $existing,
                [$column, $referencedTable],
            );
            if ($method === null) {
                continue; // 手書き既存 → SKIP
            }

            $blocks[] = sprintf(
                "    public function %s(): \\Oikaze\\Db\\ActiveQuery\n    {\n        return \$this->hasOne(\\%s::class, ['%s' => '%s']);\n    }",
                $method,
                ltrim($related, '\\'),
                $this->refColumnOf($schema, $column),
                $column,
            );
        }

        // hasMany（他テーブルの FK → 子モデル群）
        foreach (Relations::childForeignKeys($this->connection, $table) as [$childTable, $childColumn]) {
            $related = Relations::findRelatedModelClass($this->connection, $childTable, $this->modelNamespace, $this->outputDir);
            if ($related === null) {
                $skipped[] = sprintf('has many "%s" (no model yet)', $childTable);
                continue;
            }

            $method = $this->freeMethodName(
                Relations::hasManyMethod($childTable),
                $existing,
                [$childTable, $childColumn],
            );
            if ($method === null) {
                continue;
            }

            $blocks[] = sprintf(
                "    public function %s(): \\Oikaze\\Db\\ActiveQuery\n    {\n        return \$this->hasMany(\\%s::class, ['%s' => '%s']);\n    }",
                $method,
                ltrim($related, '\\'),
                $childColumn,
                'id',
            );
        }

        if ($blocks === [] && $skipped === []) {
            return '';
        }

        $out = "    // ---- relations (FK-based) ----\n\n";
        foreach ($skipped as $note) {
            $out .= '    // relation skipped: ' . $note . "\n";
        }

        return $out . "\n" . implode("\n\n", $blocks) . "\n";
    }

    /**
     * 名前衝突回避: 期待名が自由ならそのまま、既存にあればフォールバック、
     * フォールバックも既存にあれば null（生成を諦めて手書きを優先）。
     *
     * @param list{string, string} $identity [table, column] ユニーク判定のヒント
     * @return string|null
     */
    private function freeMethodName(string $preferred, string $existingContent, array $identity): ?string
    {
        $needle = 'function ' . $preferred . '(';
        $count = 0;
        $pos = 0;
        while (($pos = strpos($existingContent, $needle, $pos)) !== false) {
            $count++;
            $pos += strlen($needle);
        }
        if ($count === 0) {
            return $preferred;
        }

        // 既存ファイルが Oikaze 生成物なら同名は自分の前回出力 → 同名のまま再生成
        if (str_contains($existingContent, '@generated Oikaze')) {
            return $preferred;
        }

        if ($count > 1) {
            return null; // 手書き＋生成物の両方が既にある状況は触らない
        }
        // 手書きファイル → フォールバック名を試す
        [$table, $column] = $identity;
        $fallback = 'get' . ucfirst(Inflector::id2camel($table, '_')) . 'By' . ucfirst(Inflector::id2camel($column, '_'));
        if (str_contains($existingContent, 'function ' . $fallback . '(')) {
            return null;
        }

        return $fallback;
    }

    private function refColumnOf(TableSchema $schema, string $column): string
    {
        foreach (Relations::foreignKeyPairs($schema) as [$fkColumn, $referencedTable]) {
            if ($fkColumn === $column) {
                foreach ($schema->foreignKeys as $foreignKey) {
                    if (($foreignKey['refTable'] ?? '') === $referencedTable) {
                        $refColumns = (array) ($foreignKey['refColumns'] ?? []);

                        return (string) ($refColumns[0] ?? 'id');
                    }
                }
            }
        }

        return 'id';
    }
}
