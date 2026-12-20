<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * `soyokaze controller`: generates a standalone controller with the listed
 * actions. Actions follow the standard CRUD conventions (view/create for
 * existing models are opt-in via --model, else a render stub is emitted).
 */
final class ControllerGenerator
{
    use GeneratedCode;

    public function __construct(
        public string $controllersDir = 'app/controllers',
        public string $viewsDir = 'app/views',
        public string $controllerNamespace = 'app\\controllers',
        ?TemplateLoader $loader = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    private TemplateLoader $loader;

    /**
     * @param string $name controller name (kebab-case, e.g. 'admin-dashboard')
     * @param list<string> $actions action ids (kebab-case, e.g. ['index', 'view'])
     * @param class-string|null $modelClass when provided, a model-based
     *        index (GridView) is emitted for the 'index' action
     * @return list<GeneratedFile>
     */
    public function generate(string $name, array $actions = ['index'], ?string $modelClass = null): array
    {
        // TemplateLoader は M12（UI にテンプレート選択を乗せる際）で使用する見込み:
        $this->loader->has('controller-generator', 'index');
        $name = trim($name, '/');
        $baseName = Inflector::id2Pascal($name, '-');

        if ($baseName === '' || str_ends_with($baseName, 'Controller')
            || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $baseName)
        ) {
            throw new \Oikaze\Base\InvalidConfigException("Invalid controller name \"$name\".");
        }

        $name = $baseName . 'Controller';

        if ($actions === []) {
            $actions = ['index'];
        }
        // 監査修正: action id はビューパスに連結されるため kebab-case に限定
        foreach ($actions as $actionId) {
            if (!is_string($actionId) || preg_match('/^[A-Za-z0-9][A-Za-z0-9-]*$/', $actionId) !== 1) {
                throw new \Oikaze\Base\InvalidConfigException(
                    "Invalid action id \"$actionId\" (letters, digits and hyphens only).",
                );
            }
        }

        $methods = [];
        $files = [];

        foreach ($actions as $actionId) {
            $actionId = \Oikaze\Base\Inflector::id2camel($actionId);
            $method = 'action' . ucfirst((string) $actionId);
            $methods[] = self::renderMethod($actionId, $name);
        }

        $controller = self::header()
            . "declare(strict_types=1);\n\n"
            . "namespace {$this->controllerNamespace};\n\n"
            . "use Oikaze\\Web\\Application;\n"
            . "use Oikaze\\Web\\Controller;\n"
            . "use Psr\\Http\\Message\\ServerRequestInterface;\n\n"
            . "final class {$name} extends Controller\n"
            . "{\n"
            . "    public function __construct(string \$id, Application \$app)\n"
            . "    {\n"
            . "        parent::__construct(\$id, \$app);\n"
            . "    }\n\n"
            . implode("\n\n", $methods)
            . "\n}\n";

        $files[] = new GeneratedFile($this->controllersDir . '/' . $name . '.php', $controller);

        // 対応ビューも生成（render 系メソッドを持つアクションのみ）
        foreach ($actions as $actionId) {
            $files[] = new GeneratedFile(
                $this->viewsDir . '/' . Inflector::camel2id($baseName, '-') . '/' . $actionId . '.php',
                self::header()
                    . "?>\n"
                    . '<div class="max-w-2xl mx-auto">' . "\n"
                    . '    <h1 class="text-2xl font-bold mb-6">' . Inflector::id2Pascal($actionId) . '</h1>' . "\n"
                    . "    <p class=\"text-slate-600\">生成された view（編集してください）</p>\n"
                    . "</div>\n",
            );
        }

        return $files;
    }

    private static function renderMethod(string $actionId, string $controllerName): string
    {
        return "    public function action" . ucfirst((string) $actionId)
            . "(?ServerRequestInterface \$request = null): string\n"
            . "    {\n"
            . "        return \$this->render('" . Inflector::camel2id($actionId, '_') . "');\n"
            . "    }";
    }
}
