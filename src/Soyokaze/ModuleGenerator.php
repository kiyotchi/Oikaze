<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Base\InvalidConfigException;

/**
 * `soyokaze module` / `new --module`: generates a Module skeleton
 * (Module class, DefaultController, view, layout) for M25 modules.
 *
 *   modules/admin/AdminModule.php
 *   modules/admin/controllers/DefaultController.php
 *   modules/admin/views/default/index.php
 *   modules/admin/views/layouts/main.php
 *
 * Nested ids (`admin/shop`) generate the leaf skeleton plus missing ancestor
 * Module classes.
 */
final class ModuleGenerator
{
    private TemplateLoader $loader;

    public function __construct(?TemplateLoader $loader = null)
    {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * @param array{namespace?: string, out?: string, layout?: string|null} $options
     * @return list<GeneratedFile>
     *
     * @throws InvalidConfigException when the module id or layout is invalid
     */
    public function generate(string $id, array $options = []): array
    {
        $namespace = $this->optionNamespace($options);
        $out = rtrim($this->optionString($options, 'out', 'app'), '/');
        $layout = $this->optionLayout($options);

        $info = $this->describeModule($id, $namespace);
        $files = [];

        // Nested ids: generate missing ancestor Module classes only.
        $segmentCount = \count($info['segments']);
        for ($i = 1; $i < $segmentCount; $i++) {
            $ancestorPath = \array_slice($info['path'], 0, $i);
            $ancestorId = \array_slice($info['segments'], 0, $i);
            $last = $ancestorId[$i - 1];
            $ancestorClass = Inflector::id2Pascal($last) . 'Module';
            $ancestorNs = $namespace . '\\modules\\' . implode('\\', $ancestorPath);
            $ancestorDir = $out . '/modules/' . implode('/', $ancestorPath);
            $ancestorFile = $ancestorDir . '/' . $ancestorClass . '.php';
            if (is_file($ancestorFile)) {
                continue;
            }
            $files[] = new GeneratedFile(
                $ancestorFile,
                $this->loader->render('module', 'module', [
                    '%MODULE_NS%' => $ancestorNs,
                    '%CONTROLLER_NS%' => $ancestorNs . '\\controllers',
                    '%MODULE_CLASS%' => $ancestorClass,
                    '%LAYOUT_LITERAL%' => 'null',
                ]),
            );
        }

        $moduleDir = $out . '/' . $info['relDir'];
        $layoutLiteral = $layout === null ? 'null' : var_export($layout, true);
        $layoutFile = ($layout ?? 'main') . '.php';

        $files[] = new GeneratedFile(
            $moduleDir . '/' . $info['class'] . '.php',
            $this->loader->render('module', 'module', [
                '%MODULE_NS%' => $info['moduleNs'],
                '%CONTROLLER_NS%' => $info['controllerNs'],
                '%MODULE_CLASS%' => $info['class'],
                '%LAYOUT_LITERAL%' => $layoutLiteral,
            ]),
        );
        $files[] = new GeneratedFile(
            $moduleDir . '/controllers/DefaultController.php',
            $this->loader->render('module', 'default-controller', [
                '%CONTROLLER_NS%' => $info['controllerNs'],
                '%MODULE_ID%' => $info['moduleId'],
            ]),
        );
        $files[] = new GeneratedFile(
            $moduleDir . '/views/default/index.php',
            $this->loader->render('module', 'index', [
                '%TITLE%' => $info['title'],
                '%MODULE_ID%' => $info['moduleId'],
            ]),
        );
        $files[] = new GeneratedFile(
            $moduleDir . '/views/layouts/' . $layoutFile,
            $this->loader->render('module', 'layout', [
                '%TITLE%' => $info['title'],
                '%MODULE_ID%' => $info['moduleId'],
            ]),
        );

        return $files;
    }

    /**
     * Builds the `'modules' => [...]` config snippet for one or more module ids
     * (comma-separated string or list). Nested ids produce nested `modules`.
     *
     * @param string|list<string> $ids
     * @param array{namespace?: string} $options
     */
    public function configSnippet(string|array $ids, array $options = [], int $indent = 8): string
    {
        $idList = is_string($ids)
            ? array_map('trim', explode(',', $ids))
            : $ids;
        $namespace = $this->optionNamespace($options);

        /** @var array<string, array{path: list<string>, children: array<string, mixed>}> $tree */
        $tree = [];
        foreach ($idList as $id) {
            if ($id === '') {
                continue;
            }
            $segments = $this->parseId($id);
            $ref =& $tree;
            $prefix = [];
            foreach ($segments as $segment) {
                $prefix[] = $segment;
                if (!isset($ref[$segment])) {
                    $ref[$segment] = ['path' => $prefix, 'children' => []];
                }
                $ref =& $ref[$segment]['children'];
            }
            unset($ref);
        }

        if ($tree === []) {
            return '';
        }

        $renderNodes = function (array $nodes, int $entryIndent, int $keyIndent) use (&$renderNodes, $namespace): array {
            $lines = [];
            foreach ($nodes as $nodeId => $node) {
                $path = $node['path'];
                $pathNs = array_map(static fn (string $s): string => str_replace('-', '_', $s), $path);
                $moduleNs = $namespace . '\\modules\\' . implode('\\', $pathNs);
                $class = Inflector::id2Pascal($path[\count($path) - 1]) . 'Module';
                $relDir = 'modules/' . implode('/', $pathNs);

                $lines[] = str_repeat(' ', $entryIndent) . "'" . $nodeId . "' => [";
                $lines[] = str_repeat(' ', $keyIndent) . "'class' => \\" . $moduleNs . '\\' . $class . '::class,';
                $lines[] = str_repeat(' ', $keyIndent) . "'basePath' => __DIR__ . '/" . $relDir . "',";
                if ($node['children'] !== []) {
                    $lines[] = str_repeat(' ', $keyIndent) . "'modules' => [";
                    foreach ($renderNodes($node['children'], $keyIndent + 4, $keyIndent + 8) as $line) {
                        $lines[] = $line;
                    }
                    $lines[] = str_repeat(' ', $keyIndent) . '],';
                }
                $lines[] = str_repeat(' ', $entryIndent) . '],';
            }

            return $lines;
        };

        $lines = [str_repeat(' ', $indent) . "'modules' => ["];
        foreach ($renderNodes($tree, $indent + 4, $indent + 8) as $line) {
            $lines[] = $line;
        }
        $lines[] = str_repeat(' ', $indent) . '],';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function optionNamespace(array $options): string
    {
        $namespace = $options['namespace'] ?? 'App';
        if (!is_string($namespace)) {
            throw new InvalidConfigException('Module option "namespace" must be a string.');
        }
        $namespace = trim($namespace, '\\');

        return $namespace === '' ? 'App' : $namespace;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function optionString(array $options, string $key, string $default): string
    {
        $value = $options[$key] ?? $default;
        if (!is_string($value)) {
            throw new InvalidConfigException("Module option \"$key\" must be a string.");
        }

        return $value === '' ? $default : $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function optionLayout(array $options): ?string
    {
        if (!array_key_exists('layout', $options)) {
            return 'main';
        }
        $layout = $options['layout'];
        if ($layout === null || $layout === '') {
            return null;
        }
        if (!is_string($layout) || preg_match('/^[A-Za-z0-9_-]+$/', $layout) !== 1) {
            throw new InvalidConfigException('Module option "layout" must be a simple name or null.');
        }

        return $layout;
    }

    /**
     * Validates a module id (lowercase segments, optionally nested with `/`).
     *
     * @return list<string>
     */
    private function parseId(string $id): array
    {
        if ($id === '' || trim($id, '/') !== $id) {
            throw new InvalidConfigException('Module id must not be empty or have leading/trailing slashes.');
        }
        $segments = explode('/', $id);
        foreach ($segments as $segment) {
            if (preg_match('/^[a-z][a-z0-9-]*$/', $segment) !== 1) {
                throw new InvalidConfigException(
                    "Invalid module id \"$id\" (use lowercase letters, digits, hyphen; nested as admin/shop).",
                );
            }
        }

        return array_values($segments);
    }

    /**
     * @return array{
     *   segments: list<string>,
     *   path: list<string>,
     *   moduleId: string,
     *   title: string,
     *   class: string,
     *   moduleNs: string,
     *   controllerNs: string,
     *   relDir: string
     * }
     */
    private function describeModule(string $id, string $namespace): array
    {
        $segments = $this->parseId($id);
        $path = array_map(static fn (string $s): string => str_replace('-', '_', $s), $segments);
        $last = $segments[\count($segments) - 1];
        $title = Inflector::id2Pascal($last);
        $moduleNs = $namespace . '\\modules\\' . implode('\\', $path);

        return [
            'segments' => $segments,
            'path' => $path,
            'moduleId' => implode('/', $segments),
            'title' => $title,
            'class' => $title . 'Module',
            'moduleNs' => $moduleNs,
            'controllerNs' => $moduleNs . '\\controllers',
            'relDir' => 'modules/' . implode('/', $path),
        ];
    }
}
