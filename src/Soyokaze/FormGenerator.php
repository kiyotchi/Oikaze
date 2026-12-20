<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Db\SchemaNotFoundException;

/**
 * `soyokaze form`: generates a standalone FormModel `views/{plural}/form.php`
 * for an existing ActiveRecord model (mirrors the model's rules()).
 */
final class FormGenerator
{
    use GeneratedCode;

    public function __construct(
        private readonly Connection $connection,
        public string $modelsDir = 'app/models',
        public string $viewsDir = 'app/views',
        public string $modelNamespace = 'app\\models',
        ?TemplateLoader $loader = null,
        public bool $i18n = false,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    private TemplateLoader $loader;

    /**
     * @param class-string<ActiveRecord> $modelClass
     * @return list<GeneratedFile>
     */
    public function generate(string $modelClass): array
    {
        if (!class_exists($modelClass) || !is_subclass_of($modelClass, ActiveRecord::class)) {
            throw new \Oikaze\Base\InvalidConfigException("\"$modelClass\" must be a loadable ActiveRecord subclass.");
        }

        $reflection = new \ReflectionClass($modelClass);
        $file = $reflection->getFileName();
        \assert(is_string($file));
        $modelDir = dirname($file);

        $singular = Inflector::modelClass($modelClass::tableName());
        $routeBase = Inflector::camel2id(Inflector::pluralize($singular));
        $modelFq = '\\' . ltrim($modelClass, '\\');
        $modelUse = ltrim($modelClass, '\\');

        $schema = $this->connection->getSchema()->getTableSchema($modelClass::tableName());

        // ルールを流用（pk は対象外）+ 対応属性を public typed prop として宣言
        $filterable = [];
        $propLines = [];
        if ($schema !== null) {
            $pk = (string) ($schema->primaryKey[0] ?? 'id');
            $filterable = array_values(array_filter(
                $schema->getColumnNames(),
                static fn (string $name): bool => $name !== $pk
                    && !in_array($name, ['password_hash', 'auth_key', 'created_at', 'updated_at', 'deleted_at'], true),
            ));
            foreach ($filterable as $attribute) {
                $propLines[] = '    public string ' . '$' . $attribute . ' = \'\';';
            }
        }
        $filterBlock = implode(PHP_EOL, $propLines);

        $form = self::header()
            . "declare(strict_types=1);\n\n"
            . "namespace {$this->modelNamespace};\n\n"
            . "use {$modelFq};\n\n"
            . "/**\n"
            . " * Standalone form for {$singular}.\n"
            . " * @generated Oikaze — safe to regenerate\n"
            . " */\n"
            . "final class {$singular}Form extends \Oikaze\Base\FormModel\n"
            . "{\n";

        if ($filterBlock !== '') {
            $form .= $filterBlock . "\n\n";
        }

        $form .= "    /**\n"
            . "     * Model rules() を流用（必要に応じて上書き）。\n"
            . "     * @return list<list<int|string, mixed>>\n"
            . "     */\n"
            . "    public function rules(): array\n"
            . "    {\n"
            . "        try {\n"
            . "            return (array) (new {$modelFq}())->rules();\n"
            . "        } catch (\Throwable) {\n"
            . "            return [];\n"
            . "        }\n"
            . "    }\n"
            . "\n";

        if ($filterBlock !== '') {
            $form .= "    /**\n"
            . "     * モデルの attributeLabels() を流用。\n"
            . "     * @return array<string, string>\n"
            . "     */\n"
            . "    public function attributeLabels(): array\n"
            . "    {\n"
            . "        try {\n"
            . "            return (array) (new {$modelFq}())->attributeLabels();\n"
            . "        } catch (\Throwable) {\n"
            . "            return [];\n"
            . "        }\n"
            . "    }\n"
            . "\n";
        }

        $form .= "    /**\n"
            . "     * 送信元 FormModel を検証する共通ヘルパ。\n"
            . "     * @return array<string, list<string>> attribute => errors\n"
            . "     */\n"
            . "    public function toArrayErrors(): array\n"
            . "    {\n"
            . "        return \$this->getErrors();\n"
            . "    }\n"
            . "}\n";

        // M31: --i18n wires the view labels through the `app` catalog
        $title = $this->i18n
            ? "<?= Html::encode(\\Oikaze\\Base\\t('app', 'form.title', ['name' => '" . $singular . "'])) ?>"
            : $singular . ' フォーム';
        $submit = $this->i18n
            ? "\\Oikaze\\Base\\t('app', 'form.submit')"
            : "'送信'";

        $formView = $this->loader->render('form', 'view', [
            '%FORM_CLASS%' => "{$this->modelNamespace}\\{$singular}Form",
            '%SINGULAR%' => $singular,
            '%ROUTE%' => '/' . $routeBase,
            '%TITLE%' => $title,
            '%SUBMIT%' => $submit,
        ]);

        return [
            new GeneratedFile($modelDir . '/' . $singular . 'Form.php', $form),
            new GeneratedFile($this->viewsDir . '/' . $routeBase . '/form.php', $formView),
        ];
    }
}
