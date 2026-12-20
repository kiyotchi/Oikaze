<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * `soyokaze view`: generates a template file for an existing
 * controller+action. The action need not exist — the view is placed at
 * {viewsDir}/{controllerId}/{viewName}.php so a future action renders it.
 */
final class ViewGenerator
{
    use GeneratedCode;

    public function __construct(
        public string $viewsDir = 'app/views',
        ?TemplateLoader $loader = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    private TemplateLoader $loader;

    /**
     * @param string $controllerId controller id in kebab-case (e.g. 'site')
     * @param string $actionId    action id in kebab-case (e.g. 'index')
     * @param list<string> $params optional @var annotations
     * @return list<GeneratedFile>
     */
    public function generate(string $controllerId, string $actionId, array $params = []): array
    {
        $controllerId = trim($controllerId, '/');
        $actionId = trim($actionId, '/');

        if ($controllerId === '' || $actionId === '') {
            throw new \Oikaze\Base\InvalidConfigException('controllerId/actionId must be non-empty.');
        }

        // 監査修正: id はビューパスに連結されるため kebab-case に限定(traversal 防止)
        foreach (['controllerId' => $controllerId, 'actionId' => $actionId] as $name => $value) {
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9-]*$/', $value) !== 1) {
                throw new \Oikaze\Base\InvalidConfigException(
                    "Invalid $name \"$value\" (letters, digits and hyphens only).",
                );
            }
        }

        // TemplateLoader は M12（UI 提供時）で使用する見込み:
        $this->loader->has('view-generator', 'index');
        $viewPath = $this->viewsDir . '/' . $controllerId . '/' . $actionId . '.php'; // loader 参照は将来拡張用

        $paramLines = implode("\n", array_map(
            static fn (string $param): string => ' * @var mixed $' . $param,
            $params,
        ));

        $content = self::header()
            . "/**\n"
            . ' * ' . $controllerId . '/' . $actionId . "\n"
            . (trim($paramLines) === '' ? '' : $paramLines . "\n")
            . " */\n"
            . "use Oikaze\\Web\\Html;\n"
            . "\n"
            . "?>\n"
            . '<div class="max-w-2xl mx-auto">' . "\n"
            . '    <h1 class="text-2xl font-bold mb-6">' . Inflector::id2Pascal($actionId) . '</h1>' . "\n"
            . "    <p class=\"text-slate-600\">" . Inflector::id2Pascal($actionId) . ' の内容（生成テンプレートから編集してください）</p>' . "\n"
            . "</div>\n";

        return [
            new GeneratedFile($viewPath, $content),
        ];
    }
}
